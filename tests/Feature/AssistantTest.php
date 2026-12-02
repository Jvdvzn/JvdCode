<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AssistantSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_cannot_open_the_assistant(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.assistant.index'))
            ->assertForbidden();
    }

    public function test_an_administrator_can_save_settings_with_an_encrypted_key(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->put(route('admin.assistant.update'), [
                'enabled' => '1',
                'base_url' => 'https://ai.test/v1/',
                'model' => 'test-model',
                'api_key' => 'super-secret-key',
                'system_prompt' => 'کوتاه پاسخ بده',
                'extra_facts' => 'ارسال ۲ روزه',
            ])
            ->assertRedirect();

        $this->assertTrue(AssistantSetting::get('enabled'));
        $this->assertSame('https://ai.test/v1', AssistantSetting::get('base_url'));
        $this->assertSame('test-model', AssistantSetting::get('model'));
        $this->assertSame('super-secret-key', AssistantSetting::get('api_key'));

        $stored = DB::table('assistant_settings')->where('key', 'api_key')->first();

        $this->assertSame('encrypted', $stored->type);
        $this->assertNotSame('super-secret-key', $stored->value);
    }

    public function test_an_invalid_service_url_is_rejected(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->put(route('admin.assistant.update'), [
                'base_url' => 'not-a-url',
                'model' => 'test-model',
            ])
            ->assertSessionHasErrors('base_url');
    }

    public function test_the_test_console_returns_the_model_reply(): void
    {
        $this->configureAssistant();

        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'قیمت این عینک ۲٬۴۰۰٬۰۰۰ تومان است.']]],
            ]),
        ]);

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->postJson(route('admin.assistant.test'), ['message' => 'قیمت عینک چنده؟'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'reply' => 'قیمت این عینک ۲٬۴۰۰٬۰۰۰ تومان است.',
            ]);
    }

    public function test_the_assistant_reports_when_it_is_disabled(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->postJson(route('admin.assistant.test'), ['message' => 'سلام'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_a_handoff_answer_is_not_returned_as_a_reply(): void
    {
        $this->configureAssistant();

        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => '[[HANDOFF]]']]],
            ]),
        ]);

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->postJson(route('admin.assistant.test'), ['message' => 'سوال نامشخص'])
            ->assertStatus(200)
            ->assertJson(['ok' => false, 'reply' => null]);
    }

    public function test_the_console_command_prints_an_answer(): void
    {
        $this->configureAssistant();

        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'پاسخ آزمایشی']]],
            ]),
        ]);

        $this->artisan('assistant:ask', ['message' => 'سلام'])
            ->expectsOutput('پاسخ آزمایشی')
            ->assertSuccessful();
    }

    private function configureAssistant(): void
    {
        AssistantSetting::setMany([
            'enabled' => true,
            'base_url' => 'https://ai.test/v1',
            'model' => 'test-model',
            'api_key' => 'test-key',
        ]);
    }
}

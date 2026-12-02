<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use App\Models\AssistantSetting;
use App\Models\User;
use App\Services\Assistant\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // JSON test requests only carry the default cookies when credentials
        // are enabled; the visitor identity depends on that cookie.
        $this->withCredentials();
    }

    public function test_the_homepage_widget_is_hidden_until_the_admin_enables_it(): void
    {
        $this->configure(['public_enabled' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="ak-assistant"', false);
    }

    public function test_the_homepage_widget_appears_when_the_admin_enables_it(): void
    {
        $this->configure();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="ak-assistant"', false)
            ->assertSee('دستیار آزمایشی')
            ->assertSee('خوش آمدید')
            ->assertSee('assistant-widget');
    }

    public function test_the_widget_disappears_again_when_the_admin_disables_it(): void
    {
        $this->configure();
        $this->get(route('home'))->assertSee('id="ak-assistant"', false);

        AssistantSetting::set('public_enabled', false);

        $this->get(route('home'))->assertDontSee('id="ak-assistant"', false);
    }

    public function test_a_visitor_message_receives_an_answer_and_is_stored_for_that_visitor(): void
    {
        $this->configure();
        $this->fakeReply('قیمت این فریم دو میلیون تومان است.');

        $response = $this->postJson(route('assistant.chat.store'), ['message' => 'قیمت این فریم چقدر است؟'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'reply' => 'قیمت این فریم دو میلیون تومان است.',
            ]);

        $response->assertCookie(ConversationService::COOKIE);

        $this->assertSame(1, AssistantConversation::query()->count());
        $this->assertSame(2, AssistantMessage::query()->count());

        $conversation = AssistantConversation::query()->firstOrFail();
        $this->assertSame(2, $conversation->message_count);
        $this->assertNotNull($conversation->last_message_at);
    }

    public function test_conversation_context_is_sent_back_to_the_provider(): void
    {
        $this->configure();
        $this->withCookie(ConversationService::COOKIE, $this->visitorToken());

        Http::fake([
            'ai.test/*' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'پاسخ اول']]]])
                ->push(['choices' => [['message' => ['content' => 'پاسخ دوم']]]]),
        ]);

        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام اول'])->assertOk();

        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام دوم'])->assertOk();

        Http::assertSent(function ($request) {
            $contents = collect($request['messages'] ?? [])->pluck('content')->all();

            return in_array('پیام اول', $contents, true)
                && in_array('پاسخ اول', $contents, true);
        });
    }

    public function test_history_is_restored_for_the_same_visitor_only(): void
    {
        $this->configure();
        $this->fakeReply('پاسخ ذخیره‌شده');

        $token = $this->visitorToken();
        $this->withCookie(ConversationService::COOKIE, $token);

        $this->postJson(route('assistant.chat.store'), ['message' => 'سلام، سوال دارم'])->assertOk();

        $this->getJson(route('assistant.chat.show'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'messages');

        // A different visitor token cannot read that conversation.
        $this->withCookie(ConversationService::COOKIE, $this->visitorToken());

        $this->getJson(route('assistant.chat.show'))
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        // The original visitor still can.
        $this->withCookie(ConversationService::COOKIE, $token)
            ->getJson(route('assistant.chat.show'))
            ->assertJsonCount(2, 'messages');
    }

    public function test_a_visitor_can_clear_only_their_own_conversation(): void
    {
        $this->configure();
        $this->fakeReply('پاسخ');

        $token = $this->visitorToken();
        $this->withCookie(ConversationService::COOKIE, $token);

        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام قابل پاک شدن'])->assertOk();

        $this->deleteJson(route('assistant.chat.destroy'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, AssistantMessage::query()->count());

        $this->getJson(route('assistant.chat.show'))
            ->assertJsonCount(0, 'messages');
    }

    public function test_a_provider_failure_returns_a_friendly_error_and_stores_no_turn(): void
    {
        $this->configure();

        Http::fake(['ai.test/*' => Http::response(['error' => 'boom'], 500)]);

        $response = $this->postJson(route('assistant.chat.store'), ['message' => 'یک سوال']);

        $response->assertStatus(502)
            ->assertJson(['ok' => false, 'retry' => true]);

        $this->assertStringNotContainsString('Exception', $response->getContent());
        $this->assertStringNotContainsString('ai.test', $response->getContent());
        $this->assertSame(0, AssistantMessage::query()->count());
    }

    public function test_an_unconfigured_assistant_returns_a_friendly_error(): void
    {
        $this->configure(['enabled' => false]);

        $this->postJson(route('assistant.chat.store'), ['message' => 'سلام'])
            ->assertStatus(503)
            ->assertJson(['ok' => false]);
    }

    public function test_the_public_endpoint_is_not_reachable_while_the_widget_is_disabled(): void
    {
        $this->configure(['public_enabled' => false]);

        $this->postJson(route('assistant.chat.store'), ['message' => 'سلام'])->assertNotFound();
        $this->getJson(route('assistant.chat.show'))->assertNotFound();
    }

    public function test_messages_are_validated(): void
    {
        $this->configure();

        $this->postJson(route('assistant.chat.store'), ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->postJson(route('assistant.chat.store'), ['message' => str_repeat('x', 1200)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->assertSame(0, AssistantMessage::query()->count());
    }

    public function test_the_public_endpoint_is_rate_limited(): void
    {
        $this->configure();
        config(['assistant.public.rate_per_minute' => 2]);
        $this->fakeReply('پاسخ');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.77']);

        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام یک'])->assertOk();
        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام دو'])->assertOk();
        $this->postJson(route('assistant.chat.store'), ['message' => 'پیام سه'])->assertStatus(429);
    }

    public function test_an_administrator_can_configure_the_widget(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)
            ->put(route('admin.assistant.update'), [
                'enabled' => '1',
                'base_url' => 'https://ai.test/v1',
                'model' => 'test-model',
                'public_enabled' => '1',
                'widget_title' => 'دستیار AK_optic',
                'welcome_message' => 'سلام! چطور کمک کنم؟',
                'widget_color' => '#8c6b41',
                'widget_position' => 'left',
                'widget_avatar' => '',
            ])
            ->assertRedirect();

        $this->assertTrue(AssistantSetting::get('public_enabled'));
        $this->assertSame('دستیار AK_optic', AssistantSetting::get('widget_title'));
        $this->assertSame('سلام! چطور کمک کنم؟', AssistantSetting::get('welcome_message'));
        $this->assertSame('#8c6b41', AssistantSetting::get('widget_color'));
        $this->assertSame('left', AssistantSetting::get('widget_position'));
    }

    public function test_an_invalid_widget_colour_is_rejected(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->put(route('admin.assistant.update'), [
                'base_url' => 'https://ai.test/v1',
                'model' => 'test-model',
                'widget_color' => 'red',
            ])
            ->assertSessionHasErrors('widget_color');
    }

    public function test_stale_conversations_are_pruned_with_their_messages(): void
    {
        $conversation = AssistantConversation::create([
            'visitor_hash' => hash('sha256', 'old-visitor'),
            'message_count' => 2,
            'last_message_at' => now()->subDays(40),
        ]);

        $conversation->messages()->create(['role' => AssistantMessage::ROLE_USER, 'body' => 'قدیمی']);
        $conversation->messages()->create(['role' => AssistantMessage::ROLE_ASSISTANT, 'body' => 'پاسخ قدیمی']);

        $fresh = AssistantConversation::create([
            'visitor_hash' => hash('sha256', 'fresh-visitor'),
            'last_message_at' => now(),
        ]);
        $fresh->messages()->create(['role' => AssistantMessage::ROLE_USER, 'body' => 'تازه']);

        $this->artisan('assistant:prune-conversations')->assertSuccessful();

        $this->assertDatabaseMissing('assistant_conversations', ['id' => $conversation->id]);
        $this->assertDatabaseMissing('assistant_messages', ['conversation_id' => $conversation->id]);
        $this->assertDatabaseHas('assistant_conversations', ['id' => $fresh->id]);
        $this->assertDatabaseHas('assistant_messages', ['conversation_id' => $fresh->id]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function configure(array $overrides = []): void
    {
        AssistantSetting::setMany(array_merge([
            'enabled' => true,
            'base_url' => 'https://ai.test/v1',
            'model' => 'test-model',
            'api_key' => 'test-secret-key',
            'public_enabled' => true,
            'widget_title' => 'دستیار آزمایشی',
            'welcome_message' => 'خوش آمدید',
            'widget_color' => '#101010',
            'widget_position' => 'right',
            'widget_avatar' => '',
        ], $overrides));
    }

    private function fakeReply(string $text): void
    {
        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => $text]]],
            ]),
        ]);
    }

    private function visitorToken(): string
    {
        return 'test-visitor-'.bin2hex(random_bytes(24));
    }
}

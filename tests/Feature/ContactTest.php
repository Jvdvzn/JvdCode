<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_contact_page_shows_real_store_details(): void
    {
        StoreSetting::set('store_phone', '02122334455');
        StoreSetting::set('store_address', 'خیابان ولیعصر، پلاک ۱۲');
        StoreSetting::set('store_email', 'hello@akoptic.test');

        $response = $this->get(route('contact'));

        $response->assertOk()
            ->assertSee('02122334455')
            ->assertSee('خیابان ولیعصر، پلاک ۱۲')
            ->assertSee('hello@akoptic.test');

        $this->assertStringContainsString('"@type":"Store"', str_replace(' ', '', $response->getContent()));
        $this->assertStringContainsString('BreadcrumbList', $response->getContent());
    }

    public function test_a_valid_message_is_stored_and_confirmed(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'سارا محمدی',
            'email' => 'sara@example.test',
            'phone' => '09121234567',
            'subject' => 'مشاوره فریم',
            'message' => 'برای انتخاب فریم طبی راهنمایی می‌خواهم.',
        ]);

        $response->assertRedirect(route('contact'))->assertSessionHas('status');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'سارا محمدی',
            'phone' => '09121234567',
            'subject' => 'مشاوره فریم',
        ]);
    }

    public function test_a_message_requires_a_name_and_body(): void
    {
        $this->post(route('contact.store'), [])
            ->assertSessionHasErrors(['name', 'message']);
    }

    public function test_a_message_requires_an_email_or_a_phone_number(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'کاربر',
            'message' => 'یک پیام کوتاه برای بررسی.',
        ])->assertSessionHasErrors('email');
    }

    public function test_the_honeypot_silently_discards_bot_submissions(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'ربات',
            'email' => 'bot@example.test',
            'message' => 'این پیام نباید ذخیره شود.',
            'website' => 'https://spam.example',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_a_customer_cannot_read_the_inbox(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.messages.index'))
            ->assertForbidden();
    }

    public function test_staff_can_read_mark_and_delete_messages(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $message = ContactMessage::create([
            'name' => 'مشتری',
            'email' => 'customer@example.test',
            'message' => 'سلام، درباره سفارش سوال دارم.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSee('مشتری');

        $this->actingAs($admin)
            ->patch(route('admin.messages.read', $message))
            ->assertRedirect();

        $this->assertNotNull($message->refresh()->read_at);

        $this->actingAs($admin)
            ->delete(route('admin.messages.destroy', $message))
            ->assertRedirect();

        $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]);
    }
}

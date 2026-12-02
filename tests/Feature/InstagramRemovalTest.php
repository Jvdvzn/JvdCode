<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Controllers\Admin\Instagram\DashboardController;
use App\Http\Controllers\Webhooks\InstagramWebhookController;
use App\Models\InstagramAccount;
use App\Models\InstagramConversation;
use App\Models\InstagramFlow;
use App\Models\InstagramRule;
use App\Models\InstagramSetting;
use App\Models\User;
use App\Services\Instagram\AiAssistant;
use App\Services\Instagram\InstagramWebhookHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstagramRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_instagram_routes_no_longer_exist(): void
    {
        $admin = User::factory()->role(UserRole::SuperAdmin)->create();

        $this->actingAs($admin)->get('/admin/instagram')->assertNotFound();
        $this->actingAs($admin)->get('/admin/instagram/ai')->assertNotFound();
        $this->actingAs($admin)->get('/admin/instagram/account/callback')->assertNotFound();
        $this->post('/webhooks/instagram')->assertNotFound();
        $this->get('/webhooks/instagram')->assertNotFound();
    }

    public function test_the_bot_tables_are_dropped_but_the_storefront_gallery_remains(): void
    {
        foreach ([
            'instagram_accounts', 'instagram_contacts', 'instagram_conversations',
            'instagram_messages', 'instagram_comments', 'instagram_automation_events',
            'instagram_flows', 'instagram_flow_runs', 'instagram_rules', 'instagram_settings',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table {$table} should be dropped.");
        }

        // The homepage Instagram gallery is content, not part of the bot.
        $this->assertTrue(Schema::hasTable('instagram_posts'));
    }

    public function test_the_instagram_configuration_is_gone(): void
    {
        $this->assertNull(config('instagram'));
        $this->assertNull(config('services.instagram'));

        $this->assertStringNotContainsString('INSTAGRAM_', file_get_contents(base_path('.env.example')));
    }

    public function test_the_instagram_php_classes_are_gone(): void
    {
        foreach ([
            InstagramAccount::class,
            InstagramConversation::class,
            InstagramSetting::class,
            InstagramRule::class,
            InstagramFlow::class,
            AiAssistant::class,
            InstagramWebhookHandler::class,
            DashboardController::class,
            InstagramWebhookController::class,
        ] as $class) {
            // No autoload on purpose: the files are deleted, and asking the
            // autoloader for them would raise an include warning.
            $this->assertFalse(class_exists($class, false), "{$class} should not exist.");
        }
    }

    public function test_the_smart_assistant_survives_and_is_reachable(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SuperAdmin)->create())
            ->get(route('admin.assistant.index'))
            ->assertOk()
            ->assertSee('دستیار هوشمند');
    }

    public function test_the_admin_navigation_no_longer_mentions_the_bot(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SuperAdmin)->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('ربات اینستاگرام')
            ->assertSee('نوشته‌ها')
            ->assertSee('مدیریت سئو');
    }
}

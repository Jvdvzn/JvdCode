<?php

namespace Tests\Feature\Monitoring;

use App\Enums\UserRole;
use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use App\Models\User;
use App\Notifications\CriticalErrorNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(UserRole $role = UserRole::Admin): User
    {
        return User::factory()->role($role)->create(['is_active' => true]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.monitoring.index'))->assertRedirect(route('login'));
    }

    public function test_only_full_administrators_may_open_monitoring(): void
    {
        $this->actingAs($this->admin(UserRole::ContentEditor))
            ->get(route('admin.monitoring.index'))
            ->assertForbidden();

        $this->actingAs($this->admin(UserRole::OrderManager))
            ->get(route('admin.monitoring.errors.index'))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.monitoring.index'))
            ->assertOk();
    }

    public function test_dashboard_totals_are_computed_from_stored_events(): void
    {
        ErrorEvent::factory()->critical()->count(2)->create();
        ErrorEvent::factory()->warning()->resolved()->create();
        ErrorEvent::factory()->create(['created_at' => now()->subDays(3)]);

        $this->actingAs($this->admin())
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertViewHas('totals', function (array $totals): bool {
                return $totals['total'] === 4
                    && $totals['critical'] === 2
                    && $totals['warning'] === 1
                    && $totals['open'] === 3;
            })
            ->assertViewHas('trend', fn (array $trend) => count($trend['labels']) === 14)
            ->assertSee('فراوانی خطاها');
    }

    public function test_search_and_filters_narrow_the_list(): void
    {
        $admin = $this->admin();

        ErrorEvent::factory()->create([
            'message' => 'UniqueAlpha defect in orders',
            'module' => 'orders',
            'severity' => 'critical',
        ]);
        ErrorEvent::factory()->create([
            'message' => 'UniqueBeta defect in catalog',
            'module' => 'catalog',
            'severity' => 'warning',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring.errors.index', ['q' => 'UniqueAlpha']))
            ->assertOk()
            ->assertSee('UniqueAlpha')
            ->assertDontSee('UniqueBeta');

        $this->actingAs($admin)
            ->get(route('admin.monitoring.errors.index', ['module' => 'catalog']))
            ->assertOk()
            ->assertSee('UniqueBeta')
            ->assertDontSee('UniqueAlpha');

        $this->actingAs($admin)
            ->get(route('admin.monitoring.errors.index', ['severity' => 'critical']))
            ->assertOk()
            ->assertSee('UniqueAlpha')
            ->assertDontSee('UniqueBeta');
    }

    public function test_resolving_an_error_closes_every_open_occurrence_of_the_fingerprint(): void
    {
        $admin = $this->admin();

        $first = ErrorEvent::factory()->fingerprint('same-defect')->critical()->create();
        $second = ErrorEvent::factory()->fingerprint('same-defect')->critical()->create();
        $other = ErrorEvent::factory()->fingerprint('other-defect')->create();

        $this->actingAs($admin)
            ->post(route('admin.monitoring.errors.status', $first), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame('resolved', $first->fresh()->status->value);
        $this->assertSame('resolved', $second->fresh()->status->value);
        $this->assertSame('open', $other->fresh()->status->value);
        $this->assertSame($admin->getKey(), $first->fresh()->resolved_by);
        $this->assertNotNull($first->fresh()->resolved_at);
    }

    public function test_an_administrator_can_add_an_internal_note(): void
    {
        $admin = $this->admin();
        $event = ErrorEvent::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.monitoring.errors.note', $event), ['body' => 'Fixed by the cache patch.'])
            ->assertRedirect();

        $note = $event->notes()->sole();

        $this->assertSame('Fixed by the cache patch.', $note->body);
        $this->assertSame($admin->getKey(), $note->user_id);
    }

    public function test_csv_export_contains_the_real_rows(): void
    {
        $event = ErrorEvent::factory()->create(['message' => 'Export me please']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.monitoring.errors.export'))
            ->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('severity', $content);
        $this->assertStringContainsString('Export me please', $content);
        $this->assertStringContainsString($event->public_id, $content);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
    }

    public function test_monitoring_settings_are_persisted(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.monitoring.settings.update'), [
                'enabled' => '1',
                'capture_http' => '0',
                'frontend' => '1',
                'notify_critical' => '1',
                'telegram_enabled' => '0',
                'mask_ips' => '1',
                'retention_days' => 45,
                'throttle_minutes' => 30,
            ])
            ->assertRedirect();

        $this->assertTrue(StoreSetting::get('error_monitor.enabled'));
        $this->assertFalse(StoreSetting::get('error_monitor.capture_http'));
        $this->assertTrue(StoreSetting::get('error_monitor.frontend'));
        $this->assertTrue(StoreSetting::get('error_monitor.mask_ips'));
        $this->assertSame(45, StoreSetting::get('error_monitor.retention_days'));
        $this->assertSame(30, StoreSetting::get('error_monitor.throttle_minutes'));
    }

    public function test_unread_alerts_are_marked_as_read(): void
    {
        $admin = $this->admin();
        $event = ErrorEvent::factory()->critical()->create();

        $admin->notify(new CriticalErrorNotification($event));

        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)
            ->post(route('admin.monitoring.notifications.read'))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_the_sidebar_entry_is_visible_to_administrators_only(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertSee('پایش خطا');
    }
}

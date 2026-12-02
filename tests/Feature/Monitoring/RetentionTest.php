<?php

namespace Tests\Feature\Monitoring;

use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_older_than_the_window_are_deleted_with_their_notes(): void
    {
        $old = ErrorEvent::factory()->create(['created_at' => now()->subDays(40)]);
        $old->notes()->create(['body' => 'old note']);
        $fresh = ErrorEvent::factory()->create(['created_at' => now()->subDays(2)]);

        $this->artisan('errors:prune', ['--days' => 30])->assertSuccessful();

        $this->assertNull(ErrorEvent::query()->find($old->getKey()));
        $this->assertSame(0, \DB::table('error_event_notes')->count());
        $this->assertNotNull(ErrorEvent::query()->find($fresh->getKey()));
    }

    public function test_the_window_comes_from_the_panel_setting_by_default(): void
    {
        StoreSetting::set('error_monitor.retention_days', 7, 'integer');

        $old = ErrorEvent::factory()->create(['created_at' => now()->subDays(10)]);
        $fresh = ErrorEvent::factory()->create(['created_at' => now()->subDays(3)]);

        $this->artisan('errors:prune')->assertSuccessful();

        $this->assertNull(ErrorEvent::query()->find($old->getKey()));
        $this->assertNotNull(ErrorEvent::query()->find($fresh->getKey()));
    }

    public function test_a_dry_run_reports_without_deleting(): void
    {
        ErrorEvent::factory()->create(['created_at' => now()->subDays(40)]);

        $this->artisan('errors:prune', ['--days' => 30, '--dry-run' => true])->assertSuccessful();

        $this->assertSame(1, ErrorEvent::query()->count());
    }

    public function test_the_scheduler_registers_the_prune_command(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('errors:prune')
            ->assertSuccessful();
    }
}

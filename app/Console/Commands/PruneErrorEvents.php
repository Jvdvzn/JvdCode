<?php

namespace App\Console\Commands;

use App\Models\ErrorEvent;
use App\Models\ErrorEventNote;
use App\Services\Monitoring\MonitorSettings;
use Illuminate\Console\Command;

/**
 * Retention enforcer. Runs daily from the scheduler; --days overrides the
 * panel setting so an operator can shrink history by hand.
 */
class PruneErrorEvents extends Command
{
    protected $signature = 'errors:prune {--days= : Retention window in days} {--dry-run : Report what would be deleted}';

    protected $description = 'Delete error events older than the retention window';

    public function handle(MonitorSettings $settings): int
    {
        $days = (int) ($this->option('days') ?: $settings->retentionDays());
        $days = max(1, min(365, $days));
        $cutoff = now()->subDays($days);

        $query = ErrorEvent::query()->where('created_at', '<', $cutoff);
        $count = (clone $query)->count();

        if ($this->option('dry-run')) {
            $this->info("Would delete {$count} event(s) older than {$cutoff->toDateTimeString()}.");

            return self::SUCCESS;
        }

        // Delete notes explicitly: portable across engines and independent of
        // whether PRAGMA foreign_keys is enabled on the SQLite connection.
        ErrorEventNote::query()
            ->whereIn('error_event_id', (clone $query)->select('id'))
            ->delete();

        $query->delete();

        $this->info("Deleted {$count} error event(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}

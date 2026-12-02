<?php

namespace App\Http\Controllers\Admin\Monitoring;

use App\Enums\ErrorSeverity;
use App\Enums\ErrorStatus;
use App\Http\Controllers\Controller;
use App\Models\ErrorEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on this screen is a SQL aggregate over error_events. There is
 * no sample data anywhere: an empty installation shows zeros.
 */
class ErrorDashboardController extends Controller
{
    private const TREND_DAYS = 14;

    public function __invoke(): View
    {
        $this->authorize('viewAny', ErrorEvent::class);

        $since = now()->subDays(self::TREND_DAYS - 1)->startOfDay();

        $totals = ErrorEvent::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) AS critical")
            ->selectRaw("SUM(CASE WHEN severity = 'warning' THEN 1 ELSE 0 END) AS warning")
            ->selectRaw("SUM(CASE WHEN severity = 'error' THEN 1 ELSE 0 END) AS error")
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open")
            ->selectRaw("SUM(CASE WHEN status = 'open' AND severity = 'critical' THEN 1 ELSE 0 END) AS open_critical")
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS last_24h', [now()->subDay()])
            ->first();

        return view('admin.monitoring.index', [
            'totals' => [
                'total' => (int) ($totals->total ?? 0),
                'critical' => (int) ($totals->critical ?? 0),
                'warning' => (int) ($totals->warning ?? 0),
                'error' => (int) ($totals->error ?? 0),
                'open' => (int) ($totals->open ?? 0),
                'openCritical' => (int) ($totals->open_critical ?? 0),
                'last24h' => (int) ($totals->last_24h ?? 0),
            ],
            'trend' => $this->trend($since),
            'topErrors' => $this->topErrors(),
            'modules' => $this->modules(),
            'recent' => ErrorEvent::query()
                ->with('user')
                ->latest('id')
                ->limit(8)
                ->get(),
            'severities' => ErrorSeverity::options(),
            'statuses' => ErrorStatus::options(),
        ]);
    }

    /**
     * Daily counts per severity for the chart. SQLite and MySQL both support
     * DATE() on the created_at column, so no PHP-side bucketing is needed.
     *
     * @return array{labels: array<int, string>, critical: array<int, int>, error: array<int, int>, warning: array<int, int>}
     */
    private function trend(Carbon $since): array
    {
        $rows = ErrorEvent::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) AS day')
            ->selectRaw('severity, COUNT(*) AS total')
            ->groupBy(DB::raw('DATE(created_at)'), 'severity')
            ->get();

        $labels = [];
        $series = [
            ErrorSeverity::Critical->value => [],
            ErrorSeverity::Error->value => [],
            ErrorSeverity::Warning->value => [],
        ];

        for ($day = 0; $day < self::TREND_DAYS; $day++) {
            $date = $since->copy()->addDays($day);
            $key = $date->toDateString();
            $labels[] = $date->format('m/d');

            foreach ($series as $severity => $values) {
                $match = $rows->first(fn ($row) => $row->day === $key && $row->severity === $severity);
                $series[$severity][] = (int) ($match->total ?? 0);
            }
        }

        return [
            'labels' => $labels,
            'critical' => $series[ErrorSeverity::Critical->value],
            'error' => $series[ErrorSeverity::Error->value],
            'warning' => $series[ErrorSeverity::Warning->value],
        ];
    }

    /**
     * Most frequent fingerprints, regardless of status, so an administrator
     * can see the current noisiest defect at a glance.
     *
     * @return Collection<int, object>
     */
    private function topErrors()
    {
        $groups = ErrorEvent::query()
            ->selectRaw('fingerprint, COUNT(*) AS total')
            ->selectRaw('MAX(created_at) AS last_seen')
            ->groupBy('fingerprint')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $latest = ErrorEvent::query()
            ->whereIn('fingerprint', $groups->pluck('fingerprint'))
            ->latest('id')
            ->get()
            ->keyBy('fingerprint');

        return $groups->map(fn (object $group) => (object) [
            'fingerprint' => $group->fingerprint,
            'total' => (int) $group->total,
            'last_seen' => $group->last_seen,
            'event' => $latest->get($group->fingerprint),
        ])->filter(fn (object $row) => $row->event !== null)->values();
    }

    /** @return Collection<int, object> */
    private function modules()
    {
        return ErrorEvent::query()
            ->selectRaw('module, COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open")
            ->selectRaw("SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) AS critical")
            ->groupBy('module')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }
}

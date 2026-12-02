<?php

namespace App\Http\Controllers\Admin\Monitoring;

use App\Enums\ErrorSeverity;
use App\Enums\ErrorStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\ErrorEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ErrorEventController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ErrorEvent::class);

        return view('admin.monitoring.errors.index', [
            'events' => $this->filtered($request)
                ->with('user')
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'filters' => $request->only(['q', 'severity', 'status', 'module', 'source', 'from', 'to']),
            'severities' => ErrorSeverity::options(),
            'statuses' => ErrorStatus::options(),
            'modules' => $this->moduleOptions(),
            'sources' => ErrorEvent::query()->distinct()->orderBy('source')->pluck('source'),
        ]);
    }

    public function show(ErrorEvent $errorEvent): View
    {
        $this->authorize('view', $errorEvent);

        return view('admin.monitoring.errors.show', [
            'event' => $errorEvent->load(['user', 'resolver', 'notes.user']),
            'similarCount' => $errorEvent->similarCount(),
            'similar' => ErrorEvent::query()
                ->where('fingerprint', $errorEvent->fingerprint)
                ->whereKeyNot($errorEvent->getKey())
                ->latest('id')
                ->limit(5)
                ->get(),
            'statuses' => ErrorStatus::options(),
        ]);
    }

    /**
     * Resolve or ignore every open occurrence of the same fingerprint: a bug
     * fixed once should not leave a hundred identical open rows behind.
     */
    public function status(Request $request, ErrorEvent $errorEvent): RedirectResponse
    {
        $this->authorize('update', $errorEvent);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,resolved,ignored'],
        ]);

        $status = ErrorStatus::from($validated['status']);

        if ($status === ErrorStatus::Open) {
            $errorEvent->update(['status' => 'open', 'resolved_at' => null, 'resolved_by' => null]);
        } else {
            ErrorEvent::query()
                ->where('fingerprint', $errorEvent->fingerprint)
                ->where('status', ErrorStatus::Open->value)
                ->update([
                    'status' => $status->value,
                    'resolved_at' => $status === ErrorStatus::Resolved ? now() : null,
                    'resolved_by' => $request->user()->getKey(),
                ]);
        }

        AdminActivityLog::record('monitoring.error.'.$status->value, $errorEvent);

        return back()->with('status', 'وضعیت خطا به «'.$status->label().'» تغییر کرد.');
    }

    public function note(Request $request, ErrorEvent $errorEvent): RedirectResponse
    {
        $this->authorize('update', $errorEvent);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $errorEvent->notes()->create([
            'user_id' => $request->user()->getKey(),
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'یادداشت ثبت شد.');
    }

    /** CSV with a UTF-8 BOM so Excel opens Persian text correctly. */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', ErrorEvent::class);

        $filename = 'errors-'.now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($request): void {
            $handle = fopen('php://output', 'wb');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'id', 'time', 'severity', 'status', 'source', 'module',
                'message', 'exception', 'file', 'line', 'method', 'url',
                'route', 'http_status', 'user_id', 'ip', 'browser', 'platform',
            ], ',', '"', '\\');

            $this->filtered($request)
                ->latest('id')
                ->limit(5000)
                ->cursor()
                ->each(function (ErrorEvent $event) use ($handle): void {
                    $row = [
                        $event->public_id,
                        $event->created_at?->toDateTimeString(),
                        $event->severity->value,
                        $event->status->value,
                        $event->source,
                        $event->module,
                        $event->message,
                        $event->exception_class,
                        $event->file,
                        $event->line,
                        $event->method,
                        $event->url,
                        $event->route,
                        $event->http_status,
                        $event->user_id,
                        $event->ip,
                        $event->browser,
                        $event->platform,
                    ];

                    fputcsv($handle, array_map(
                        fn (mixed $value) => $value === null ? '' : (string) $value,
                        $row,
                    ), ',', '"', '\\');
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function readNotifications(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'اعلان‌های خطا خوانده شد.');
    }

    /** @return Builder<ErrorEvent> */
    private function filtered(Request $request): Builder
    {
        $query = ErrorEvent::query();

        if ($request->filled('q')) {
            $query->search((string) $request->string('q'));
        }

        if ($request->filled('severity') && ErrorSeverity::tryFrom((string) $request->string('severity')) !== null) {
            $query->severity((string) $request->string('severity'));
        }

        if ($request->filled('status') && ErrorStatus::tryFrom((string) $request->string('status')) !== null) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('module')) {
            $query->where('module', (string) $request->string('module'));
        }

        if ($request->filled('source')) {
            $query->where('source', (string) $request->string('source'));
        }

        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            if (! $request->filled($field)) {
                continue;
            }

            try {
                $date = Carbon::parse((string) $request->string($field));
            } catch (\Throwable) {
                continue;
            }

            $operator === '>='
                ? $query->where('created_at', '>=', $date->copy()->startOfDay())
                : $query->where('created_at', '<=', $date->copy()->endOfDay());
        }

        return $query;
    }

    /** @return Collection<int, object> */
    private function moduleOptions()
    {
        return ErrorEvent::query()
            ->select('module', DB::raw('COUNT(*) AS total'))
            ->groupBy('module')
            ->orderByDesc('total')
            ->get();
    }
}

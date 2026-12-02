<?php

namespace App\Services\Monitoring;

use App\Enums\ErrorSeverity;
use App\Jobs\NotifyCriticalError;
use App\Models\ErrorEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The single entry point for every captured problem.
 *
 * Design rule: monitoring may never break the application. Every public
 * method is wrapped so that a database outage, a schema problem during a
 * deploy, or a malformed payload is swallowed silently.
 */
class ErrorMonitor
{
    /** Re-entrancy guard: recording must not record its own failures. */
    private bool $recording = false;

    /** Set once an exception was stored for the current request. */
    private bool $exceptionRecorded = false;

    /** Called by the HTTP middleware at the start of every request. */
    public function startRequest(): void
    {
        $this->exceptionRecorded = false;
    }

    private ?bool $available = null;

    public function __construct(
        private readonly ErrorSanitizer $sanitizer,
        private readonly MonitorSettings $settings,
    ) {}

    /** @param  array<string, mixed>  $options */
    public function recordException(
        Throwable $exception,
        ?Request $request = null,
        ?string $module = null,
        ?ErrorSeverity $severity = null,
        string $source = ErrorEvent::SOURCE_SERVER,
    ): ?ErrorEvent {
        if ($this->isIgnoredException($exception)) {
            return null;
        }

        $request = $this->resolveRequest($request);
        $request?->attributes->set('error_monitor.exception_recorded', true);

        $status = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : null;

        $event = $this->persist([
            'source' => $source,
            'severity' => ($severity ?? ErrorSeverity::Critical)->value,
            'exception_class' => $exception::class,
            'message' => $this->sanitizer->message($exception->getMessage(), $exception::class),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $this->sanitizer->trace($exception->getTraceAsString()),
            'http_status' => $status,
            'module' => $module,
            'fingerprint' => $this->fingerprint(
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                (string) $exception->getLine(),
            ),
        ], $request);

        if ($event !== null) {
            $this->exceptionRecorded = true;
        }

        return $event;
    }

    /**
     * Record an error the application caught and handled itself (a failed
     * gateway, a rejected checkout, a refused Instagram call).
     */
    public function recordHandled(
        Throwable $exception,
        string $module,
        ErrorSeverity $severity = ErrorSeverity::Warning,
        string $source = ErrorEvent::SOURCE_SERVER,
    ): ?ErrorEvent {
        return $this->recordException($exception, severity: $severity, module: $module, source: $source);
    }

    /** @param  array<string, mixed>  $context */
    public function recordMessage(
        string $message,
        ErrorSeverity $severity = ErrorSeverity::Warning,
        string $module = 'application',
        array $context = [],
        ?Request $request = null,
        string $source = ErrorEvent::SOURCE_SERVER,
        ?string $exceptionClass = null,
    ): ?ErrorEvent {
        $request = $this->resolveRequest($request);

        return $this->persist([
            'source' => $source,
            'severity' => $severity->value,
            'exception_class' => $exceptionClass,
            'message' => $this->sanitizer->message($message),
            'module' => $module,
            'request_context' => $context === [] ? null : $this->sanitizer->context($context),
            'fingerprint' => $this->fingerprint($exceptionClass ?? $source, $message, $module),
        ], $request);
    }

    /**
     * HTTP failures that never produced an exception we reported: 404s,
     * rejected guests, throttled requests, abort() responses.
     */
    public function recordHttp(int $status, Request $request): ?ErrorEvent
    {
        if (! $this->settings->captureHttp() || $this->isIgnoredStatus($status) || $this->isIgnoredPath($request)) {
            return null;
        }

        // A reported exception already covers this response: the router's
        // pipeline renders the error response after the handler reported it.
        if (
            $this->exceptionRecorded
            || $request->attributes->get('error_monitor.exception_recorded') === true
        ) {
            return null;
        }

        // 404 scanners are the noisiest traffic on the open internet. One row
        // per IP + path + status per ten minutes keeps the signal usable.
        $dedupe = 'error-monitor:http:'.sha1($request->ip().'|'.$request->path().'|'.$status);
        if (! Cache::add($dedupe, true, now()->addMinutes(10))) {
            return null;
        }

        $message = sprintf('HTTP %d on %s %s', $status, $request->method(), '/'.$request->path());

        return $this->persist([
            'source' => ErrorEvent::SOURCE_HTTP,
            'severity' => ErrorSeverity::fromHttpStatus($status)->value,
            'message' => $message,
            'module' => $this->moduleFor($request),
            'http_status' => $status,
            'fingerprint' => $this->fingerprint('http', (string) $status, $request->path()),
        ], $request);
    }

    /**
     * Browser-reported events. The payload is untrusted: every field is
     * validated and sanitised here, never trusted from the client.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordFrontend(array $payload, Request $request): ?ErrorEvent
    {
        $message = $this->sanitizer->message((string) ($payload['message'] ?? ''));
        $type = (string) ($payload['type'] ?? 'error');
        $severity = match ((string) ($payload['severity'] ?? 'error')) {
            'critical' => ErrorSeverity::Critical,
            'warning' => ErrorSeverity::Warning,
            default => ErrorSeverity::Error,
        };

        $context = [
            'type' => $type,
            'page' => $this->sanitizer->url((string) ($payload['page'] ?? $request->headers->get('referer', ''))),
            'http_status' => isset($payload['http_status']) ? (int) $payload['http_status'] : null,
            'request_url' => $this->sanitizer->url((string) ($payload['request_url'] ?? '')),
            'method' => isset($payload['method']) ? Str::upper(Str::limit((string) $payload['method'], 10, '')) : null,
        ];

        return $this->persist([
            'source' => ErrorEvent::SOURCE_JAVASCRIPT,
            'severity' => $severity->value,
            'exception_class' => isset($payload['name']) ? Str::limit((string) $payload['name'], 120, '') : null,
            'message' => $message,
            'file' => $this->sanitizer->url((string) ($payload['file'] ?? '')) ?? null,
            'line' => isset($payload['line']) ? max(0, (int) $payload['line']) : null,
            'trace' => $this->sanitizer->trace(isset($payload['stack']) ? (string) $payload['stack'] : null),
            'module' => $this->moduleForPage((string) ($payload['page'] ?? '')),
            'request_context' => $this->sanitizer->context($context),
            'fingerprint' => $this->fingerprint('javascript', $type, $message, (string) ($payload['file'] ?? '')),
        ], $request);
    }

    /**
     * Bridge for Monolog: warnings and worse written through the normal
     * Laravel log are also visible in the dashboard.
     *
     * @param  array<string, mixed>  $context
     */
    public function recordLog(string $level, string $message, array $context = []): ?ErrorEvent
    {
        $severity = ErrorSeverity::fromLogLevel($level);

        if ($severity->rank() < ErrorSeverity::Warning->rank()) {
            return null;
        }

        // Payment failures are business-critical even though they are logged
        // at "error" level; the module context decides.
        if (($context['module'] ?? null) === 'payments') {
            $severity = ErrorSeverity::Critical;
        }

        unset($context['exception']);

        return $this->persist([
            'source' => (string) ($context['module'] ?? '') === 'payments'
                ? ErrorEvent::SOURCE_PAYMENT
                : ErrorEvent::SOURCE_SERVER,
            'severity' => $severity->value,
            'message' => $this->sanitizer->message($message),
            'module' => is_string($context['module'] ?? null) ? $context['module'] : null,
            'request_context' => $context === [] ? null : $this->sanitizer->context($context),
            'fingerprint' => $this->fingerprint('log', $message),
        ], null);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persist(array $attributes, ?Request $request): ?ErrorEvent
    {
        if ($this->recording || ! $this->settings->enabled()) {
            return null;
        }

        $this->recording = true;

        try {
            if (! $this->tableExists()) {
                return null;
            }

            $attributes = $this->enrich($attributes, $request);
            $event = ErrorEvent::query()->create($attributes);

            $this->notifyIfCritical($event);

            return $event;
        } catch (Throwable) {
            // Never surface monitoring failures to the visitor or the log.
            return null;
        } finally {
            $this->recording = false;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function enrich(array $attributes, ?Request $request): array
    {
        $attributes += [
            'status' => 'open',
            'module' => 'application',
            'severity' => ErrorSeverity::Error->value,
            'source' => ErrorEvent::SOURCE_SERVER,
        ];

        if ($attributes['module'] === null || $attributes['module'] === '') {
            $attributes['module'] = $request !== null ? $this->moduleFor($request) : 'application';
        }

        if ($request === null) {
            return $attributes;
        }

        $agent = $request->userAgent();
        $client = $this->sanitizer->client($agent);

        $attributes += [
            'url' => $this->sanitizer->url($request->fullUrl()),
            'method' => Str::upper($request->method()),
            'route' => $request->route()?->getName(),
            'user_id' => $request->user()?->getAuthIdentifier(),
            'ip' => $this->sanitizer->ip($request->ip(), $this->settings->maskIps()),
            'user_agent' => $this->sanitizer->userAgent($agent),
            'browser' => $client['browser'],
            'platform' => $client['platform'],
            'request_context' => $attributes['request_context'] ?? $this->sanitizer->requestContext($request),
        ];

        return $attributes;
    }

    private function notifyIfCritical(ErrorEvent $event): void
    {
        if (! $event->severity->notifies() || ! $this->settings->notifyCritical()) {
            return;
        }

        $key = 'error-monitor:notify:'.$event->fingerprint;

        if (! Cache::add($key, true, now()->addMinutes($this->settings->throttleMinutes()))) {
            return;
        }

        NotifyCriticalError::dispatch($event->getKey());
    }

    private function resolveRequest(?Request $request): ?Request
    {
        if ($request !== null) {
            return $request;
        }

        // The HTTP kernel binds the current request in the container; console
        // commands and queue workers do not, and must not fabricate one.
        if (app()->bound('request')) {
            return app('request');
        }

        return null;
    }

    private function isIgnoredException(Throwable $exception): bool
    {
        /** @var array<int, class-string> $ignored */
        $ignored = config('error-monitor.ignored_exceptions', []);

        foreach ($ignored as $class) {
            if ($exception instanceof $class) {
                return true;
            }
        }

        return false;
    }

    private function isIgnoredStatus(int $status): bool
    {
        return in_array($status, (array) config('error-monitor.http.ignore_statuses', []), true);
    }

    /** Public so the exception renderer can skip the monitor's own routes. */
    public function ignores(Request $request): bool
    {
        /** @var array<int, string> $patterns */
        $patterns = config('error-monitor.http.ignore_paths', []);

        foreach ($patterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    private function isIgnoredPath(Request $request): bool
    {
        return $this->ignores($request);
    }

    /** Coarse module attribution used by the dashboard's grouping. */
    public function moduleFor(?Request $request): string
    {
        if ($request === null) {
            return 'application';
        }

        $route = $request->route()?->getName();

        if (is_string($route) && $route !== '') {
            $parts = explode('.', $route);

            if ($parts[0] === 'admin') {
                return match ($parts[1] ?? '') {
                    'products', 'categories', 'brands', 'collections', 'inventory' => 'catalog',
                    default => $parts[1] !== '' ? $parts[1] : 'admin',
                };
            }

            return match ($parts[0]) {
                'checkout' => 'checkout',
                'payment', 'payments' => 'payments',
                'cart' => 'cart',
                'instagram' => 'instagram',
                'account', 'login', 'register', 'password' => 'auth',
                default => 'storefront',
            };
        }

        return $this->moduleForPage($request->path());
    }

    public function moduleForPage(string $path): string
    {
        $path = trim(parse_url($path, PHP_URL_PATH) ?: '', '/');
        $segment = Str::lower(explode('/', $path)[0] ?? '');

        return match (true) {
            $segment === '' => 'storefront',
            str_starts_with($segment, 'admin') => $this->adminModuleFromPath($path),
            in_array($segment, ['checkout', 'cart', 'payment', 'payments'], true) => $segment === 'payment' ? 'payments' : $segment,
            $segment === 'account' || $segment === 'login' || $segment === 'register' => 'auth',
            default => 'storefront',
        };
    }

    private function adminModuleFromPath(string $path): string
    {
        $segments = explode('/', $path);
        $module = $segments[1] ?? 'admin';

        return match ($module) {
            'products', 'categories', 'brands', 'collections', 'inventory' => 'catalog',
            '' => 'admin',
            default => Str::limit($module, 40, ''),
        };
    }

    private function fingerprint(string ...$parts): string
    {
        $joined = implode('|', $parts);
        $normalized = (string) preg_replace(
            [
                '/\b[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b/i',
                '/-[a-f0-9]{8,12}\.(js|css|mjs)/i',
                '/\b\d+\b/',
            ],
            ['{uuid}', '.$1', '{n}'],
            $joined,
        );

        return hash('sha256', $normalized);
    }

    private function tableExists(): bool
    {
        if ($this->available !== null) {
            return $this->available;
        }

        try {
            $this->available = Schema::hasTable('error_events');
        } catch (Throwable) {
            $this->available = false;
        }

        return $this->available;
    }
}

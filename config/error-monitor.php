<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/*
|--------------------------------------------------------------------------
| Error Monitoring
|--------------------------------------------------------------------------
|
| Every value has an environment fallback so a fresh install works without
| touching the admin panel. The panel stores its overrides in store_settings
| (see App\Services\Monitoring\MonitorSettings) and takes precedence.
|
*/

return [

    'enabled' => env('ERROR_MONITOR_ENABLED', true),

    // Rows older than this are deleted by errors:prune. The same window is
    // applied to resolved and open rows — old noise never grows forever.
    'retention_days' => (int) env('ERROR_MONITOR_RETENTION_DAYS', 30),

    // Privacy control: when true the last IPv4 octet / IPv6 group is masked
    // before the address is stored.
    'mask_ips' => (bool) env('ERROR_MONITOR_MASK_IPS', false),

    'http' => [
        'capture' => (bool) env('ERROR_MONITOR_HTTP', true),

        // 404s are captured but de-duplicated per IP + path for 10 minutes
        // inside ErrorMonitor::recordHttp(), so bot scans cannot flood the
        // table. Add a status here only if it is noise for this store.
        'ignore_statuses' => [],

        // Never record probes or the monitor's own ingestion endpoints.
        'ignore_paths' => [
            'up',
            'monitoring/frontend',
            'admin/monitoring*',
            'webhooks/*',
            'favicon.ico',
            'robots.txt',
            'sitemap*.xml',
            '*.map',
            'build/*',
            'storage/*',
            'livewire/*',
            '_ignition/*',
            'telescope*',
            'horizon*',
            'pulse*',
        ],
    ],

    'frontend' => [
        'enabled' => (bool) env('ERROR_MONITOR_FRONTEND', true),
        'max_per_minute' => 30,
        'max_payload_bytes' => 16_384,
        // A single browser session will not post the same message more than
        // this many times; the server keeps a second guard by fingerprint.
        'dedupe_seconds' => 60,
    ],

    'notifications' => [
        // Only critical events notify; warnings stay in the dashboard.
        'critical' => (bool) env('ERROR_MONITOR_NOTIFY_CRITICAL', true),
        'throttle_minutes' => (int) env('ERROR_MONITOR_THROTTLE_MINUTES', 15),
    ],

    'telegram' => [
        'enabled' => (bool) env('ERROR_TELEGRAM_ENABLED', false),
        'token' => env('ERROR_TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('ERROR_TELEGRAM_CHAT_ID'),
        'timeout' => 6,
    ],

    // Hard limits applied after sanitisation, so a runaway payload can never
    // bloat the database or the notification message.
    'limits' => [
        'message' => 2000,
        'trace' => 12_000,
        'context' => 10_000,
        'user_agent' => 500,
        'url' => 2000,
    ],

    // Exceptions that are part of normal request flow. Their HTTP status is
    // recorded by the middleware instead of producing a duplicate row.
    'ignored_exceptions' => [
        ValidationException::class,
        AuthenticationException::class,
        AuthorizationException::class,
        HttpResponseException::class,
        ThrottleRequestsException::class,
        TokenMismatchException::class,
        HttpException::class,
        NotFoundHttpException::class,
        MethodNotAllowedHttpException::class,
        AccessDeniedHttpException::class,
        TooManyRequestsHttpException::class,
    ],

    // Keys whose values are replaced with [redacted] anywhere in a payload.
    'sensitive_keys' => [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'token', 'access_token', 'refresh_token', 'api_token', 'remember_token',
        'secret', 'app_secret', 'client_secret', 'authorization', 'cookie',
        'card', 'card_number', 'cvv', 'cvc', 'pan', 'iban', 'sheba',
        'otp', 'code', 'private_key', 'signature', 'session',
    ],
];

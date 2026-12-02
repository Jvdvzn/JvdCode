<?php

namespace App\Services\Monitoring;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Everything that reaches the database passes through here first.
 *
 * Two independent protections:
 *  - key-based redaction for structured data (passwords, tokens, cards);
 *  - pattern-based redaction for free text, because exception messages often
 *    embed a URL or a JSON body that carries a credential.
 */
class ErrorSanitizer
{
    public const REDACTED = '[redacted]';

    /** @var array<int, string> */
    private array $sensitiveKeys;

    /** @var array<string, string> */
    private array $limits;

    public function __construct()
    {
        /** @var array<int, string> $keys */
        $keys = config('error-monitor.sensitive_keys', []);
        $this->sensitiveKeys = array_map('strtolower', $keys);

        /** @var array<string, int> $limits */
        $limits = config('error-monitor.limits', []);
        $this->limits = $limits + [
            'message' => 2000,
            'trace' => 12_000,
            'context' => 10_000,
            'user_agent' => 500,
            'url' => 2000,
        ];
    }

    public function message(?string $message, ?string $fallback = null): string
    {
        $message = $this->scrubText((string) ($message ?? $fallback ?? 'Unknown error'));

        return Str::limit($message, $this->limits['message'], '…');
    }

    public function trace(?string $trace): ?string
    {
        if ($trace === null || $trace === '') {
            return null;
        }

        return Str::limit($this->scrubText($trace), $this->limits['trace'], "\n… (trace truncated)");
    }

    /**
     * Recursively redact and trim request data. Depth, breadth and string
     * length are all bounded so a hostile payload cannot exhaust memory.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function context(array $data, int $depth = 0): array
    {
        if ($depth >= 4) {
            return ['…' => 'max depth reached'];
        }

        $result = [];
        $count = 0;

        foreach ($data as $key => $value) {
            if ($count >= 60) {
                $result['…'] = 'truncated';
                break;
            }
            $count++;

            if (is_string($key) && $this->isSensitiveKey($key)) {
                $result[$key] = self::REDACTED;

                continue;
            }

            $result[$key] = match (true) {
                is_array($value) => $this->context($value, $depth + 1),
                is_string($value) => Str::limit($this->scrubText($value), 500, '…'),
                is_bool($value), is_int($value), is_float($value), $value === null => $value,
                default => '['.get_debug_type($value).']',
            };
        }

        return $result;
    }

    /** Redact credentials embedded in free text such as an exception message. */
    public function scrubText(string $text): string
    {
        $patterns = [
            // JSON members first, so the structure stays valid JSON.
            '/"(password|passwd|token|secret|api[_-]?key|access[_-]?token|authorization|cookie|session|card_number|cvv|cvc)"\s*:\s*"[^"]*"/iu',
            // JWT
            '/\beyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{5,}\b/',
            // Authorization: Bearer <token>, Basic <base64>
            '/\b(bearer|basic)\s+[A-Za-z0-9\-._~+\/]{8,}=*/i',
            // key=value pairs in query strings / form bodies
            '/\b(password|passwd|pwd|token|secret|api[_-]?key|access[_-]?token|authorization|cookie|session|otp|card[_-]?number|cvv|cvc)\b(\s*[:=]\s*)("[^"]*"|\'[^\']*\'|[^\s&;,}]+)/iu',
        ];

        $replacements = [
            '"$1":"'.self::REDACTED.'"',
            self::REDACTED,
            '$1 '.self::REDACTED,
            '$1$2'.self::REDACTED,
        ];

        return preg_replace($patterns, $replacements, $text) ?? $text;
    }

    /** Strip credentials from the query string and cap the URL length. */
    public function url(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return Str::limit($url, $this->limits['url']);
        }

        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
            $parts['query'] = http_build_query($this->context($query));

            if ($parts['query'] === '') {
                unset($parts['query']);
            }
        }

        $rebuilt = ($parts['scheme'] ?? 'http').'://'
            .($parts['host'] ?? '')
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '/')
            .(isset($parts['query']) ? '?'.$parts['query'] : '');

        return Str::limit($rebuilt, $this->limits['url']);
    }

    public function userAgent(?string $agent): ?string
    {
        return $agent === null || $agent === ''
            ? null
            : Str::limit($agent, $this->limits['user_agent']);
    }

    /**
     * Coarse browser / operating system, derived without an extra package.
     *
     * @return array{browser: ?string, platform: ?string}
     */
    public function client(?string $agent): array
    {
        if ($agent === null || $agent === '') {
            return ['browser' => null, 'platform' => null];
        }

        $browser = match (true) {
            (bool) preg_match('/Edg\/([\d.]+)/', $agent) => 'Edge',
            (bool) preg_match('/OPR\/([\d.]+)/', $agent) => 'Opera',
            (bool) preg_match('/Firefox\/([\d.]+)/', $agent) => 'Firefox',
            (bool) preg_match('/Chrome\/([\d.]+)/', $agent) => 'Chrome',
            (bool) preg_match('/Version\/([\d.]+).*Safari/', $agent) => 'Safari',
            (bool) preg_match('/curl\/[\d.]+/i', $agent) => 'curl',
            default => null,
        };

        $platform = match (true) {
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Mac OS X'), str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return [
            'browser' => $browser !== null
                ? trim($browser.' '.$this->version($agent, $browser))
                : null,
            'platform' => $platform,
        ];
    }

    /**
     * Request metadata worth keeping. Cookies, authorization headers and the
     * raw body are deliberately never copied wholesale.
     *
     * @return array<string, mixed>
     */
    public function requestContext(Request $request): array
    {
        $context = [
            'query' => $this->context($request->query()),
            'body' => $this->context($request->isJson()
                ? (array) $request->json()->all()
                : $request->post()),
            'headers' => $this->context($request->only([
                'accept', 'accept-language', 'content-type', 'referer',
                'x-requested-with', 'user-agent',
            ])),
            'route' => $request->route()?->getName(),
            'ajax' => $request->ajax(),
        ];

        $encoded = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        if ($encoded === false || strlen($encoded) > $this->limits['context']) {
            return ['note' => 'context truncated', 'route' => $context['route'], 'ajax' => $context['ajax']];
        }

        return $context;
    }

    /** Privacy control used by MonitorSettings::maskIps(). */
    public function ip(?string $ip, bool $mask): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        if (! $mask) {
            return $ip;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0';

            return implode('.', $parts);
        }

        return implode(':', array_slice(explode(':', $ip), 0, 3)).'::';
    }

    public function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        foreach ($this->sensitiveKeys as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }

    private function version(string $agent, string $browser): string
    {
        $pattern = match ($browser) {
            'Edge' => '/Edg\/([\d.]+)/',
            'Opera' => '/OPR\/([\d.]+)/',
            'Firefox' => '/Firefox\/([\d.]+)/',
            'Chrome' => '/Chrome\/([\d.]+)/',
            'Safari' => '/Version\/([\d.]+)/',
            default => null,
        };

        if ($pattern !== null && preg_match($pattern, $agent, $matches) === 1) {
            return Str::before($matches[1], '.');
        }

        return '';
    }
}

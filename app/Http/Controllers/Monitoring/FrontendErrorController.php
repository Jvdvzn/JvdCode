<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\ErrorMonitor;
use App\Services\Monitoring\MonitorSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Receives browser-side failures. Public by necessity (visitors are not
 * authenticated), so the endpoint is deliberately defensive:
 *  - hard payload cap before validation;
 *  - a required field length check without a 422 response body;
 *  - the per-IP rate limit lives on the route;
 *  - all values are sanitised server-side before storage.
 */
class FrontendErrorController extends Controller
{
    public function __invoke(Request $request, ErrorMonitor $monitor, MonitorSettings $settings): JsonResponse
    {
        if (! $settings->frontendEnabled()) {
            return response()->json(['ok' => true]);
        }

        $limit = (int) config('error-monitor.frontend.max_payload_bytes', 16_384);

        if (strlen((string) $request->getContent()) > $limit) {
            return response()->json(['ok' => false], 413);
        }

        $payload = $request->json()->all();

        $message = trim((string) ($payload['message'] ?? ''));
        $type = (string) ($payload['type'] ?? 'error');

        if ($message === '' || mb_strlen($message) > 2000) {
            return response()->json(['ok' => false], 422);
        }

        if (! in_array($type, ['error', 'unhandledrejection', 'http', 'resource', 'console'], true)) {
            return response()->json(['ok' => false], 422);
        }

        $payload['message'] = Str::limit($message, 2000, '…');

        $monitor->recordFrontend($payload, $request);

        return response()->json(['ok' => true]);
    }
}

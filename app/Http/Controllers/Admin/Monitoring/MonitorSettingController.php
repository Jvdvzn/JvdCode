<?php

namespace App\Http\Controllers\Admin\Monitoring;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use App\Services\Monitoring\MonitorSettings;
use App\Services\Monitoring\TelegramErrorNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MonitorSettingController extends Controller
{
    public function index(MonitorSettings $settings, TelegramErrorNotifier $telegram): View
    {
        $this->authorize('viewAny', ErrorEvent::class);

        return view('admin.monitoring.settings', [
            'settings' => $settings->all(),
            'telegramReady' => $telegram->ready(),
            'telegramConfigured' => filled(config('error-monitor.telegram.token'))
                && filled(config('error-monitor.telegram.chat_id')),
            'telegramLastTestedAt' => StoreSetting::get('error_monitor.telegram_last_tested_at'),
            'telegramLastResult' => StoreSetting::get('error_monitor.telegram_last_result'),
            'oldestEvent' => ErrorEvent::query()->min('created_at'),
            'eventCount' => ErrorEvent::query()->count(),
        ]);
    }

    public function update(Request $request, MonitorSettings $settings): RedirectResponse
    {
        $this->authorize('update', ErrorEvent::class);

        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'capture_http' => ['nullable', 'boolean'],
            'frontend' => ['nullable', 'boolean'],
            'notify_critical' => ['nullable', 'boolean'],
            'telegram_enabled' => ['nullable', 'boolean'],
            'mask_ips' => ['nullable', 'boolean'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'throttle_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $settings->update([
            'enabled' => $request->boolean('enabled'),
            'capture_http' => $request->boolean('capture_http'),
            'frontend' => $request->boolean('frontend'),
            'notify_critical' => $request->boolean('notify_critical'),
            'telegram_enabled' => $request->boolean('telegram_enabled'),
            'mask_ips' => $request->boolean('mask_ips'),
            'retention_days' => (int) $validated['retention_days'],
            'throttle_minutes' => (int) $validated['throttle_minutes'],
        ]);

        AdminActivityLog::record('monitoring.settings.updated');

        return back()->with('status', 'تنظیمات پایش خطا ذخیره شد.');
    }

    /** Performs a real Telegram API call so the button proves the setup. */
    public function testTelegram(TelegramErrorNotifier $telegram): RedirectResponse
    {
        $this->authorize('update', ErrorEvent::class);

        if (! $telegram->ready()) {
            return back()->with('error', 'تلگرام آماده نیست: توکن، شناسه گفتگو و کلید فعال‌سازی را بررسی کنید.');
        }

        $sent = $telegram->sendTest();

        StoreSetting::set('error_monitor.telegram_last_tested_at', now()->toDateTimeString());
        StoreSetting::set('error_monitor.telegram_last_result', $sent ? 'sent' : 'failed');

        return $sent
            ? back()->with('status', 'پیام آزمایشی تلگرام ارسال شد.')
            : back()->with('error', 'ارسال به تلگرام ناموفق بود. توکن و شناسه گفتگو را بررسی کنید.');
    }
}

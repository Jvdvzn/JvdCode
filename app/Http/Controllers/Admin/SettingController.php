<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\StoreSetting;
use App\Services\ShippingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    /** Keys the owner may edit. Secrets are deliberately absent. */
    private const TEXT_KEYS = [
        'store_name',
        'store_tagline',
        'store_phone',
        'store_email',
        'store_address',
        'store_instagram',
        'store_whatsapp',
        'footer_note',
        'meta_description',
    ];

    public function index(): View
    {
        $this->authorize('view', StoreSetting::class);

        return view('admin.settings.index', [
            'settings' => collect(self::TEXT_KEYS)
                ->mapWithKeys(fn (string $key) => [$key => StoreSetting::get($key)])
                ->all(),
            'shippingMethods' => app(ShippingService::class)->methods(),
            'freeThreshold' => app(ShippingService::class)->freeThreshold(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('update', StoreSetting::class);

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_tagline' => ['nullable', 'string', 'max:190'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_email' => ['nullable', 'email', 'max:190'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_instagram' => ['nullable', 'url', 'max:255'],
            'store_whatsapp' => ['nullable', 'string', 'max:30'],
            'footer_note' => ['nullable', 'string', 'max:500'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'shipping_free_threshold' => ['nullable', 'integer', 'min:0'],
            'shipping_methods' => ['nullable', 'array'],
            'shipping_methods.*.label' => ['nullable', 'string', 'max:60'],
            'shipping_methods.*.fee' => ['nullable', 'integer', 'min:0'],
            'shipping_methods.*.eta' => ['nullable', 'string', 'max:60'],
            'shipping_methods.*.enabled' => ['nullable', 'boolean'],
        ]);

        foreach (self::TEXT_KEYS as $key) {
            if (array_key_exists($key, $validated)) {
                StoreSetting::set($key, $validated[$key]);
            }
        }

        StoreSetting::set(
            ShippingService::SETTING_FREE_THRESHOLD,
            (int) ($validated['shipping_free_threshold'] ?? 0),
        );

        if (isset($validated['shipping_methods']) && is_array($validated['shipping_methods'])) {
            $methods = [];

            foreach ($validated['shipping_methods'] as $key => $row) {
                $methods[$key] = [
                    'label' => (string) ($row['label'] ?? $key),
                    'fee' => (int) ($row['fee'] ?? 0),
                    'eta' => $row['eta'] ?? null,
                    'enabled' => (bool) ($row['enabled'] ?? true),
                ];
            }

            // Stored as JSON; the service reads it back with a typed cast.
            StoreSetting::set(ShippingService::SETTING_METHODS, json_encode($methods, JSON_UNESCAPED_UNICODE), 'json');
        }

        Cache::forget('store_settings.all');

        AdminActivityLog::record('settings.updated');

        return back()->with('status', 'تنظیمات ذخیره شد.');
    }
}

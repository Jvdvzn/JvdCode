<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\AssistantSetting;
use App\Models\StoreSetting;
use App\Services\Assistant\SmartAssistant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Administration of the Smart AI Assistant.
 *
 * The assistant is a standalone module: it is not tied to any messaging
 * channel and keeps its own settings table and answer engine.
 */
class AssistantController extends Controller
{
    public function index(SmartAssistant $assistant): View
    {
        $this->authorize('viewAny', AssistantSetting::class);

        return view('admin.assistant.index', [
            'enabled' => (bool) AssistantSetting::get('enabled', false),
            'baseUrl' => (string) AssistantSetting::get('base_url', ''),
            'model' => (string) AssistantSetting::get('model', ''),
            'systemPrompt' => (string) AssistantSetting::get('system_prompt', ''),
            'extraFacts' => (string) AssistantSetting::get('extra_facts', ''),
            'handoffToken' => $assistant->handoffToken(),
            'hasKey' => filled(AssistantSetting::get('api_key')),
            'promptPreview' => $assistant->systemPrompt(),
            'publicEnabled' => (bool) AssistantSetting::get('public_enabled', false),
            'widgetTitle' => (string) AssistantSetting::get('widget_title', ''),
            'welcomeMessage' => (string) AssistantSetting::get('welcome_message', ''),
            'widgetColor' => (string) AssistantSetting::get('widget_color', '#101010'),
            'widgetPosition' => (string) AssistantSetting::get('widget_position', 'right'),
            'widgetAvatar' => (string) AssistantSetting::get('widget_avatar', ''),
            'shopFacts' => [
                'store_name' => (string) StoreSetting::get('store_name', config('app.name')),
                'address' => (string) StoreSetting::get('address', ''),
                'phone' => (string) StoreSetting::get('phone', ''),
                'tagline' => (string) StoreSetting::get('tagline', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('update', AssistantSetting::class);

        $validated = $request->validate([
            'base_url' => ['required', 'url', 'max:200'],
            'model' => ['required', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:300'],
            'system_prompt' => ['nullable', 'string', 'max:2000'],
            'extra_facts' => ['nullable', 'string', 'max:2000'],
            'handoff_token' => ['nullable', 'string', 'max:50'],
            'public_enabled' => ['nullable', 'boolean'],
            'widget_title' => ['nullable', 'string', 'max:80'],
            'welcome_message' => ['nullable', 'string', 'max:500'],
            'widget_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'widget_position' => ['nullable', 'in:right,left'],
            'widget_avatar' => ['nullable', 'url', 'max:500'],
        ], [], [
            'base_url' => 'آدرس سرویس',
            'model' => 'مدل',
            'api_key' => 'کلید API',
            'system_prompt' => 'دستور سیستمی',
            'extra_facts' => 'اطلاعات تکمیلی',
            'handoff_token' => 'نشانه ارجاع',
            'widget_title' => 'عنوان ویجت',
            'welcome_message' => 'پیام خوش‌آمد',
            'widget_color' => 'رنگ ویجت',
            'widget_position' => 'جای ویجت',
            'widget_avatar' => 'تصویر دستیار',
        ]);

        AssistantSetting::setMany([
            'enabled' => $request->boolean('enabled'),
            'base_url' => rtrim($validated['base_url'], '/'),
            'model' => $validated['model'],
            'system_prompt' => (string) ($validated['system_prompt'] ?? ''),
            'extra_facts' => (string) ($validated['extra_facts'] ?? ''),
            'handoff_token' => (string) ($validated['handoff_token'] ?? ''),
            'public_enabled' => $request->boolean('public_enabled'),
            'widget_title' => (string) ($validated['widget_title'] ?? ''),
            'welcome_message' => (string) ($validated['welcome_message'] ?? ''),
            'widget_color' => (string) ($validated['widget_color'] ?? '#101010'),
            'widget_position' => (string) ($validated['widget_position'] ?? 'right'),
            'widget_avatar' => (string) ($validated['widget_avatar'] ?? ''),
        ]);

        // An empty field means "keep the stored key"; the checkbox clears it.
        if ($request->boolean('clear_api_key')) {
            AssistantSetting::set('api_key', null);
        } elseif (filled($validated['api_key'] ?? null)) {
            AssistantSetting::set('api_key', $validated['api_key']);
        }

        AdminActivityLog::record('assistant.settings_updated', null, [
            'enabled' => $request->boolean('enabled'),
            'public_enabled' => $request->boolean('public_enabled'),
            'model' => $validated['model'],
        ]);

        return back()->with('status', 'تنظیمات دستیار هوشمند ذخیره شد.');
    }

    /** Send a sample message so the administrator hears the assistant first. */
    public function test(Request $request, SmartAssistant $assistant): JsonResponse
    {
        $this->authorize('viewAny', AssistantSetting::class);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ], [], ['message' => 'متن آزمایشی']);

        if (! $assistant->isEnabled()) {
            return response()->json([
                'ok' => false,
                'reply' => null,
                'error' => 'دستیار هوشمند فعال نیست یا کلید API ثبت نشده است.',
            ], 422);
        }

        $reply = $assistant->reply($validated['message'], [], $validated['message']);

        return response()->json([
            'ok' => $reply !== null,
            'reply' => $reply,
            'error' => $reply === null ? 'پاسخی دریافت نشد یا مدل درخواست ارجاع به کارشناس داد.' : null,
        ]);
    }
}

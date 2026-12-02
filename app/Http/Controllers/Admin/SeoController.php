<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SeoEntryRequest;
use App\Models\AdminActivityLog;
use App\Models\SeoEntry;
use App\Models\StoreSetting;
use App\Seo\AiReadinessAudit;
use App\Seo\LinkReport;
use App\Seo\RobotsTxtBuilder;
use App\Seo\SeoAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * SEO dashboard: the effective metadata of every public page, plus an editor
 * for the override stored in `seo_entries`.
 */
class SeoController extends Controller
{
    public function index(Request $request, SeoAudit $audit): View
    {
        $this->authorize('viewAny', SeoEntry::class);

        $rows = $audit->rows();
        $status = (string) $request->string('status');

        $filtered = match ($status) {
            'error', 'warning', 'ok' => $rows->where('status', $status),
            'noindex' => $rows->where('robots_index', false),
            'overridden' => $rows->where('overridden', true),
            default => $rows,
        };

        $search = trim((string) $request->string('q'));

        if ($search !== '') {
            $filtered = $filtered->filter(
                fn (array $row) => str_contains($row['label'], $search) || str_contains($row['title'], $search) || str_contains($row['key'], $search),
            );
        }

        return view('admin.seo.index', [
            'rows' => $filtered->values(),
            'summary' => $audit->summary(),
            'status' => $status,
            'search' => $search,
            'brandDescription' => (string) StoreSetting::get('brand_description', ''),
            'storeLogo' => (string) StoreSetting::get('store_logo', ''),
            'crawlerPolicy' => app(RobotsTxtBuilder::class)->policy(),
            'llmsEnabled' => (bool) StoreSetting::get('llms_enabled', true),
            'aiScore' => app(AiReadinessAudit::class)->audit()['score'],
            'linkReport' => app(LinkReport::class)->get(),
        ]);
    }

    public function edit(string $key, SeoAudit $audit): View
    {
        $this->authorize('viewAny', SeoEntry::class);

        $row = $audit->row($key);

        return view('admin.seo.edit', [
            'row' => $row,
            'entry' => SeoEntry::query()->where('key', $key)->first(),
            'key' => $key,
        ]);
    }

    public function update(SeoEntryRequest $request, string $key, SeoAudit $audit): RedirectResponse
    {
        $row = $audit->row($key);

        $validated = $request->validated();

        SeoEntry::updateOrCreate(['key' => $key], [
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'canonical' => $validated['canonical'] ?? null,
            'robots_index' => $request->boolean('robots_index'),
            'robots_follow' => $request->boolean('robots_follow'),
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'twitter_card' => $validated['twitter_card'] ?? 'summary_large_image',
            'schema_type' => $validated['schema_type'] ?? null,
            'focus_keyword' => $validated['focus_keyword'] ?? null,
        ]);

        AdminActivityLog::record('seo.updated', null, ['key' => $key, 'title' => $validated['title'] ?? null]);

        return redirect()
            ->route('admin.seo.edit', $key)
            ->with('status', 'تنظیمات سئوی «'.$row['label'].'» ذخیره شد.');
    }

    /** Global AI-SEO settings stored alongside the store settings. */
    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorize('update', SeoEntry::class);

        $validated = $request->validate([
            'brand_description' => ['nullable', 'string', 'max:1000'],
            'store_logo' => ['nullable', 'url', 'max:500'],
            'ai_crawler_policy' => ['required', 'in:allow_all,search_only,block_ai'],
            'llms_enabled' => ['nullable', 'boolean'],
        ], [], [
            'brand_description' => 'توضیح برند',
            'store_logo' => 'نشانی لوگو',
            'ai_crawler_policy' => 'سیاست خزنده‌ها',
        ]);

        StoreSetting::set('brand_description', (string) ($validated['brand_description'] ?? ''));
        StoreSetting::set('store_logo', (string) ($validated['store_logo'] ?? ''));
        StoreSetting::set('ai_crawler_policy', $validated['ai_crawler_policy']);
        StoreSetting::set('llms_enabled', $request->boolean('llms_enabled'));

        AdminActivityLog::record('seo.ai_settings_updated', null, [
            'ai_crawler_policy' => $validated['ai_crawler_policy'],
            'llms_enabled' => $request->boolean('llms_enabled'),
        ]);

        return back()->with('status', 'تنظیمات هوش مصنوعی و خزنده‌ها ذخیره شد.');
    }

    public function readiness(AiReadinessAudit $audit): View
    {
        $this->authorize('viewAny', SeoEntry::class);

        return view('admin.seo.readiness', [
            'report' => $audit->audit(),
        ]);
    }

    public function exportReadiness(AiReadinessAudit $audit): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('viewAny', SeoEntry::class);

        return response()->json($audit->audit(), 200, [
            'Content-Disposition' => 'attachment; filename="ai-seo-readiness-'.now()->format('Ymd-His').'.json"',
        ]);
    }

    /** Run the internal-link crawl on demand and store its report. */
    public function checkLinks(): RedirectResponse
    {
        $this->authorize('viewAny', SeoEntry::class);

        try {
            $exitCode = Artisan::call('seo:check-links');
            $output = trim(Artisan::output());
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['links' => 'اجرای بررسی لینک‌ها ناموفق بود. دستور seo:check-links را دستی اجرا کنید.']);
        }

        if ($exitCode !== 0) {
            return back()->withErrors(['links' => $output !== '' ? $output : 'بررسی لینک‌ها ناموفق بود.']);
        }

        return back()->with('status', $output !== '' ? $output : 'بررسی لینک‌ها انجام شد.');
    }

    public function destroy(string $key, SeoAudit $audit): RedirectResponse
    {
        $this->authorize('delete', SeoEntry::class);

        $row = $audit->row($key);

        SeoEntry::query()->where('key', $key)->delete();

        AdminActivityLog::record('seo.reset', null, ['key' => $key]);

        return redirect()
            ->route('admin.seo.index')
            ->with('status', 'تنظیمات دستی «'.$row['label'].'» حذف شد و مقادیر خودکار بازگشت.');
    }
}

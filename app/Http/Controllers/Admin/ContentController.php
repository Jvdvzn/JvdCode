<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\AnnouncementMessage;
use App\Models\Banner;
use App\Models\HomepageSection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Homepage curation: banners, section order and the announcement bar.
 *
 * Sections are edited by key, so reordering the array in the form reorders
 * the storefront without the template needing to know the new order.
 */
class ContentController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', HomepageSection::class);

        return view('admin.content.index', [
            'banners' => Banner::query()->orderBy('position')->get(),
            'sections' => HomepageSection::query()->orderBy('position')->get(),
            'announcements' => AnnouncementMessage::query()->orderBy('position')->get(),
        ]);
    }

    public function saveBanners(Request $request): RedirectResponse
    {
        $this->authorize('update', Banner::class);

        $validated = $request->validate([
            'banners' => ['required', 'array'],
            'banners.*.id' => ['required', 'integer', 'exists:banners,id'],
            'banners.*.title' => ['nullable', 'string', 'max:190'],
            'banners.*.subtitle' => ['nullable', 'string', 'max:190'],
            'banners.*.cta_label' => ['nullable', 'string', 'max:60'],
            'banners.*.link' => ['nullable', 'string', 'max:255'],
            'banners.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['banners'] as $row) {
            Banner::query()->whereKey($row['id'])->update([
                'title' => $row['title'] ?? null,
                'subtitle' => $row['subtitle'] ?? null,
                'cta_label' => $row['cta_label'] ?? null,
                'link' => $row['link'] ?? null,
                'is_active' => (bool) ($row['is_active'] ?? false),
            ]);
        }

        AdminActivityLog::record('content.banners_updated');

        return back()->with('status', 'بنرها به‌روزرسانی شدند.');
    }

    public function saveSections(Request $request): RedirectResponse
    {
        $this->authorize('update', HomepageSection::class);

        $validated = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.id' => ['required', 'integer', 'exists:homepage_sections,id'],
            'sections.*.title' => ['nullable', 'string', 'max:190'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:190'],
            'sections.*.cta_label' => ['nullable', 'string', 'max:60'],
            'sections.*.position' => ['nullable', 'integer', 'min:0'],
            'sections.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['sections'] as $row) {
            HomepageSection::query()->whereKey($row['id'])->update([
                'title' => $row['title'] ?? null,
                'subtitle' => $row['subtitle'] ?? null,
                'cta_label' => $row['cta_label'] ?? null,
                'position' => (int) ($row['position'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? false),
            ]);
        }

        AdminActivityLog::record('content.sections_updated');

        return back()->with('status', 'بخش‌های صفحه اصلی به‌روزرسانی شدند.');
    }

    public function saveAnnouncements(Request $request): RedirectResponse
    {
        $this->authorize('update', AnnouncementMessage::class);

        $validated = $request->validate([
            'messages' => ['required', 'array'],
            'messages.*.id' => ['required', 'integer', 'exists:announcement_messages,id'],
            'messages.*.text' => ['required', 'string', 'max:190'],
            'messages.*.position' => ['nullable', 'integer', 'min:0'],
            'messages.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['messages'] as $row) {
            AnnouncementMessage::query()->whereKey($row['id'])->update([
                'text' => $row['text'],
                'position' => (int) ($row['position'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? false),
            ]);
        }

        AdminActivityLog::record('content.announcements_updated');

        return back()->with('status', 'نوار اعلان به‌روزرسانی شد.');
    }
}

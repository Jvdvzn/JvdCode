<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\AnnouncementMessage;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\InstagramPost;
use App\Models\Product;
use Illuminate\Contracts\View\View;

/**
 * The homepage is database-driven: every block below corresponds to a
 * `homepage_sections` row the owner can reorder or disable from the admin
 * panel, so no editorial content is hard-coded in the template.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $sections = HomepageSection::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->keyBy('key');

        return view('home', [
            'announcements' => AnnouncementMessage::query()
                ->where('is_active', true)
                ->orderBy('position')
                ->pluck('text'),

            'hero' => Banner::query()->where('key', 'hero')->where('is_active', true)->first(),

            'sections' => $sections,

            'featuredCategories' => Category::query()
                ->active()
                ->roots()
                ->where('is_featured', true)
                ->withCount('products')
                ->orderBy('position')
                ->limit((int) ($sections->get('featured_categories')?->config['limit'] ?? 6))
                ->get(),

            'featuredProducts' => Product::query()
                ->active()
                ->featured()
                ->with(['primaryImage', 'brand', 'category', 'activeVariants'])
                ->orderByDesc('published_at')
                ->limit((int) ($sections->get('featured_products')?->config['limit'] ?? 8))
                ->get(),

            'editorialBanners' => Banner::query()
                ->where('type', 'image')
                ->where('is_active', true)
                ->orderBy('position')
                ->get(),

            'instagramPosts' => InstagramPost::query()
                ->where('is_active', true)
                ->orderBy('position')
                ->limit((int) ($sections->get('instagram')?->config['limit'] ?? 6))
                ->get(),

            'faqs' => Faq::query()->where('is_active', true)->orderBy('position')->limit(6)->get(),

            'newArrivals' => Product::query()
                ->active()
                ->newArrivals()
                ->with(['primaryImage', 'brand'])
                ->limit(4)
                ->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Seo\SeoManager;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(Page $page, SeoManager $seo): View
    {
        abort_unless($page->is_published, 404);

        $faqs = $page->faqs()->where('is_active', true)->get();

        return view('page', [
            'page' => $page,
            'faqs' => $faqs,
            'seo' => $seo->page($page, $faqs),
        ]);
    }
}

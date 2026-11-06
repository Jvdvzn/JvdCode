<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        abort_unless($page->is_published, 404);

        return view('page', [
            'page' => $page,
            'faqs' => $page->faqs()->where('is_active', true)->get(),
        ]);
    }
}

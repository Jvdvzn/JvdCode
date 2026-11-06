<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.reviews', [
            'reviews' => $request->user()
                ->reviews()
                ->with('product.primaryImage')
                ->latest()
                ->paginate(10),
        ]);
    }
}

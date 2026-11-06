<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
        ]);

        // Re-subscribing after an unsubscribe simply reactivates the row.
        NewsletterSubscriber::updateOrCreate(
            ['email' => $validated['email']],
            [
                'status' => 'subscribed',
                'unsubscribed_at' => null,
                'subscribed_at' => now(),
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'عضویت شما در خبرنامه ثبت شد.',
            ]);
        }

        return back()->with('status', 'عضویت شما در خبرنامه ثبت شد.');
    }
}

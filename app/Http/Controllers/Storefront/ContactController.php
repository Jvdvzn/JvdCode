<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\AdminActivityLog;
use App\Models\ContactMessage;
use App\Seo\SeoManager;
use App\Support\StoreContact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

/**
 * Public contact page: real store details from settings plus a validated,
 * rate-limited message form. Messages are stored so nothing is lost when the
 * host has no mail transport configured.
 */
class ContactController extends Controller
{
    public function show(SeoManager $seo): View
    {
        return view('contact', [
            'storeName' => StoreContact::name(),
            'channels' => StoreContact::channels(),
            'seo' => $seo->contact(),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        // Honeypot: a filled hidden field is a bot. Accept silently so the
        // bot gets no signal, and store nothing.
        if (filled($request->input('website'))) {
            return $this->success();
        }

        $message = ContactMessage::create($request->safe()->except(['website']) + [
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        AdminActivityLog::record('contact.message_received', $message, [
            'name' => $message->name,
            'subject' => $message->subject,
        ]);

        return $this->success();
    }

    private function success(): RedirectResponse
    {
        return redirect()
            ->route('contact')
            ->with('status', 'پیام شما ثبت شد. در اولین فرصت پاسخ می‌دهیم.');
    }
}

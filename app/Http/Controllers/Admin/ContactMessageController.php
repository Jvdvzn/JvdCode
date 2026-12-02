<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Inbox for messages submitted through the public contact form.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ContactMessage::class);

        $status = (string) $request->string('status');
        $query = ContactMessage::query()->latest();

        if ($status === 'unread') {
            $query->unread();
        }

        return view('admin.contact-messages.index', [
            'messages' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => [
                'all' => ContactMessage::query()->count(),
                'unread' => ContactMessage::query()->unread()->count(),
            ],
        ]);
    }

    public function read(ContactMessage $message): RedirectResponse
    {
        $this->authorize('view', $message);

        $message->markAsRead();

        return back()->with('status', 'پیام به‌عنوان خوانده‌شده علامت‌گذاری شد.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $this->authorize('delete', $message);

        $message->delete();

        AdminActivityLog::record('contact.message_deleted', null, ['name' => $message->name]);

        return back()->with('status', 'پیام حذف شد.');
    }
}

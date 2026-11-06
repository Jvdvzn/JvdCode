<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->where('role', UserRole::Customer)
            ->withCount('orders')
            ->withSum(['orders as lifetime_value' => fn ($inner) => $inner->where('payment_status', 'paid')], 'grand_total');

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%')
                ->orWhere('phone', 'like', '%'.$term.'%'));
        }

        if ($request->filled('state')) {
            $query->where('is_active', $request->string('state') === 'active');
        }

        return view('admin.customers.index', [
            'customers' => $query->latest()->paginate(20)->withQueryString(),
            'filters' => $request->only(['q', 'state']),
        ]);
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        return view('admin.customers.show', [
            'customer' => $user->load(['addresses']),
            'orders' => $user->orders()->latest()->paginate(10),
            'stats' => [
                'orders' => $user->orders()->count(),
                'lifetime' => (int) $user->orders()->where('payment_status', 'paid')->sum('grand_total'),
                'last_order' => $user->orders()->latest()->value('created_at'),
                'reviews' => $user->reviews()->count(),
            ],
            'recentOrders' => Order::query()->where('user_id', $user->id)->latest()->limit(5)->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        // A staff account may never be deactivated from the customer screen.
        if ($user->isAdmin()) {
            return back()->withErrors(['customer' => 'حساب‌های کارکنان از این صفحه قابل تغییر نیستند.']);
        }

        $user->update(['is_active' => (bool) $validated['is_active']]);

        AdminActivityLog::record('customer.updated', $user, ['is_active' => $user->is_active]);

        return back()->with('status', 'وضعیت مشتری به‌روزرسانی شد.');
    }
}

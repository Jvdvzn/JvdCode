<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ErrorSeverity;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Services\Monitoring\ErrorMonitor;
use App\Services\OrderStateMachine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderStateMachine $stateMachine) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()->withCount('items');

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            $query->where(fn ($inner) => $inner
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('phone', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('payment')) {
            $query->where('payment_status', $request->string('payment'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(20)->withQueryString(),
            'statuses' => OrderStatus::options(),
            'filters' => $request->only(['q', 'status', 'payment', 'from', 'to']),
            'totals' => [
                'count' => (clone $query)->count(),
                'sum' => (int) (clone $query)->sum('grand_total'),
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        return view('admin.orders.show', [
            'order' => $order->load([
                'items', 'addresses', 'payments.transactions', 'statusHistory.user', 'user', 'coupon',
            ]),
            'targets' => $this->stateMachine->availableTargets($order),
        ]);
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $target = OrderStatus::tryFrom($validated['status']);

        if ($target === null) {
            return back()->withErrors(['status' => 'وضعیت انتخاب‌شده معتبر نیست.']);
        }

        try {
            $this->stateMachine->transition($order, $target, $validated['note'] ?? null);
        } catch (InvalidArgumentException $exception) {
            app(ErrorMonitor::class)->recordHandled(
                $exception,
                module: 'orders',
                severity: ErrorSeverity::Warning,
            );

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', 'وضعیت سفارش به «'.$target->label().'» تغییر کرد.');
    }

    public function notes(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'internal_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update(['internal_note' => $validated['internal_note'] ?? null]);

        AdminActivityLog::record('order.note_updated', $order);

        return back()->with('status', 'یادداشت داخلی ذخیره شد.');
    }

    /**
     * A print-friendly invoice. Uses the stored order snapshot, never live
     * catalogue prices, so a reprinted invoice always matches what was sold.
     */
    public function invoice(Order $order): View
    {
        $this->authorize('view', $order);

        AdminActivityLog::record('order.invoice_printed', $order);

        return view('admin.orders.invoice', [
            'order' => $order->load(['items', 'addresses', 'user']),
        ]);
    }
}

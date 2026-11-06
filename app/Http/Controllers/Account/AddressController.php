<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($request, $validated): void {
            if ($validated['is_default']) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            // The first address becomes the default regardless of the checkbox.
            $isFirst = ! $request->user()->addresses()->exists();

            $request->user()->addresses()->create(
                $validated + ['is_default' => $validated['is_default'] || $isFirst],
            );
        });

        return back()->with('status', 'آدرس جدید ثبت شد.');
    }

    public function update(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorise($request, $address);

        $validated = $this->validated($request);

        DB::transaction(function () use ($request, $address, $validated): void {
            if ($validated['is_default']) {
                $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update($validated);
        });

        return back()->with('status', 'آدرس به‌روزرسانی شد.');
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorise($request, $address);

        $wasDefault = $address->is_default;
        $address->delete();

        // Never leave a customer without a default when other addresses remain.
        if ($wasDefault) {
            $next = $request->user()->addresses()->latest()->first();

            if ($next !== null) {
                $next->update(['is_default' => true]);
            }
        }

        return back()->with('status', 'آدرس حذف شد.');
    }

    private function authorise(Request $request, CustomerAddress $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:12'],
            'address' => ['required', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $validated['phone'] = Persian::normalizePhone($validated['phone']);
        $validated['postal_code'] = filled($validated['postal_code'] ?? null)
            ? Persian::latinDigits($validated['postal_code'])
            : null;
        $validated['is_default'] = (bool) ($validated['is_default'] ?? false);

        return $validated;
    }
}

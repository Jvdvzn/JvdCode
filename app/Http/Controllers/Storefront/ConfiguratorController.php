<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\LensOptionCategory;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\LensOption;
use App\Models\Prescription;
use App\Models\Product;
use App\Services\CartService;
use App\Services\GlassesConfigurator;
use App\Services\InventoryService;
use App\Services\LensService;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Step-by-step wizard for buying a frame with prescription lenses.
 *
 * The frame itself is chosen on the product page, which offers two exits:
 * "purchase frame only" (the normal cart flow) and "continue with lenses",
 * which starts this draft. Each step persists into the session, so moving
 * backwards, refreshing, or visiting the cart never loses the configuration.
 */
class ConfiguratorController extends Controller
{
    public function __construct(
        private readonly GlassesConfigurator $configurator,
        private readonly LensService $lenses,
        private readonly CartService $cart,
        private readonly InventoryService $inventory,
    ) {}

    /* ------------------------------------------------------------
       Frame → lens type
       ------------------------------------------------------------ */

    public function start(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $variantId = isset($validated['variant_id']) ? (int) $validated['variant_id'] : null;
        $quantity = (int) ($validated['quantity'] ?? 1);

        $variant = null;

        if ($variantId !== null) {
            $variant = $product->activeVariants()->whereKey($variantId)->first();

            if ($variant === null) {
                return back()->withErrors(['variant_id' => 'رنگ انتخاب‌شده در دسترس نیست.']);
            }
        } elseif ($product->activeVariants()->exists()) {
            return back()->withErrors(['variant_id' => 'لطفاً ابتدا رنگ فریم را انتخاب کنید.']);
        }

        if ($this->lenses->types()->isEmpty()) {
            return back()->withErrors(['lens' => 'در حال حاضر عدسی قابل انتخاب نیست. می‌توانید فریم را به‌تنهایی خریداری کنید.']);
        }

        if ($this->inventory->availableFor($product, $variant) < $quantity) {
            return back()->withErrors(['quantity' => 'موجودی این فریم برای تعداد انتخابی کافی نیست.']);
        }

        $this->configurator->begin($product, $variant?->id, $quantity);

        return redirect()->route('configurator.lens', $product);
    }

    public function lens(Product $product): View|RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        return view('configurator.lens', [
            'product' => $product,
            'frame' => $this->frame($product, $draft),
            'types' => $this->lenses->types(),
            'selectedTypeId' => $draft['lens_type_id'],
            'step' => 1,
        ]);
    }

    public function storeLens(Request $request, Product $product): RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        $validated = $request->validate([
            'lens_type_id' => [
                'required',
                'integer',
                Rule::exists('lens_options', 'id')->where(
                    fn ($query) => $query
                        ->where('category', LensOptionCategory::Type->value)
                        ->where('is_active', true),
                ),
            ],
        ], [
            'lens_type_id.required' => 'لطفاً نوع عدسی را انتخاب کنید.',
            'lens_type_id.exists' => 'نوع عدسی انتخاب‌شده در دسترس نیست.',
        ]);

        $this->configurator->merge($product, [
            'lens_type_id' => (int) $validated['lens_type_id'],
        ]);

        return redirect()->route('configurator.options', $product);
    }

    /* ------------------------------------------------------------
       Lens material and coatings
       ------------------------------------------------------------ */

    public function options(Product $product): View|RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        if ($draft['lens_type_id'] === null) {
            return redirect()->route('configurator.lens', $product);
        }

        return view('configurator.options', [
            'product' => $product,
            'frame' => $this->frame($product, $draft),
            'type' => $this->lenses->type((int) $draft['lens_type_id']),
            'materials' => $this->lenses->materials(),
            'coatings' => $this->lenses->coatings(),
            'selectedMaterialId' => $draft['lens_material_id'],
            'selectedCoatingIds' => $draft['coating_ids'] ?? [],
            'step' => 2,
        ]);
    }

    public function storeOptions(Request $request, Product $product): RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        if ($draft['lens_type_id'] === null) {
            return redirect()->route('configurator.lens', $product);
        }

        $validated = $request->validate([
            'lens_material_id' => [
                'required',
                'integer',
                Rule::exists('lens_options', 'id')->where(
                    fn ($query) => $query
                        ->where('category', LensOptionCategory::Material->value)
                        ->where('is_active', true),
                ),
            ],
            'coating_ids' => ['nullable', 'array'],
            'coating_ids.*' => [
                'integer',
                Rule::exists('lens_options', 'id')->where(
                    fn ($query) => $query
                        ->where('category', LensOptionCategory::Coating->value)
                        ->where('is_active', true),
                ),
            ],
        ], [
            'lens_material_id.required' => 'لطفاً جنس عدسی را انتخاب کنید.',
            'lens_material_id.exists' => 'جنس عدسی انتخاب‌شده در دسترس نیست.',
            'coating_ids.*.exists' => 'پوشش انتخاب‌شده در دسترس نیست.',
        ]);

        $coatingIds = collect($validated['coating_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $this->configurator->merge($product, [
            'lens_material_id' => (int) $validated['lens_material_id'],
            'coating_ids' => $coatingIds,
        ]);

        return redirect()->route('configurator.prescription', $product);
    }

    /* ------------------------------------------------------------
       Prescription
       ------------------------------------------------------------ */

    public function prescription(Request $request, Product $product): View|RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        if ($draft['lens_type_id'] === null) {
            return redirect()->route('configurator.lens', $product);
        }

        if ($draft['lens_material_id'] === null) {
            return redirect()->route('configurator.options', $product);
        }

        $type = $this->lenses->type((int) $draft['lens_type_id']);

        if ($type === null) {
            return $this->restart($product);
        }

        $saved = $request->user()?->prescriptions()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get() ?? collect();

        return view('configurator.prescription', [
            'product' => $product,
            'frame' => $this->frame($product, $draft),
            'type' => $type,
            'draftPrescription' => $draft['prescription'],
            'savedPrescriptions' => $saved,
            'defaultPrescriptionId' => $saved->firstWhere('is_default', true)?->id,
            'step' => 3,
        ]);
    }

    public function storePrescription(Request $request, Product $product): RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        $type = $this->lenses->type((int) ($draft['lens_type_id'] ?? 0));

        if ($type === null) {
            return redirect()->route('configurator.lens', $product);
        }

        $request->merge($this->normalizePrescriptionInputs($request));

        // Reuse one of the customer's stored prescriptions as-is.
        if ($request->filled('prescription_id')) {
            $saved = $request->user()?->prescriptions()
                ->whereKey((int) $request->input('prescription_id'))
                ->first();

            if ($saved === null) {
                return back()->withInput()->withErrors([
                    'prescription_id' => 'نسخه ذخیره‌شده یافت نشد.',
                ]);
            }

            if ($saved->od_sph === null || $saved->os_sph === null || $saved->pd === null) {
                return back()->withInput()->withErrors([
                    'prescription_id' => 'این نسخه برای عدسی انتخابی کامل نیست. لطفاً نسخه جدید ثبت کنید.',
                ]);
            }

            if ($type->requires_add && $saved->addition === null) {
                return back()->withInput()->withErrors([
                    'prescription_id' => 'این نسخه مقدار ADD ندارد و برای عدسی انتخابی لازم است.',
                ]);
            }

            $request->session()->push('prescription_access', $saved->id);

            $this->configurator->merge($product, [
                'prescription' => $saved->toSnapshot(),
            ]);

            return redirect()->route('configurator.review', $product);
        }

        $withPrescription = $type->requires_prescription || $request->boolean('with_prescription');

        if (! $withPrescription) {
            $this->configurator->merge($product, [
                'prescription' => ['with_prescription' => false],
            ]);

            return redirect()->route('configurator.review', $product);
        }

        $validated = $request->validate(
            $this->prescriptionRules($type),
            $this->prescriptionMessages(),
        );

        $existing = is_array($draft['prescription'] ?? null) ? $draft['prescription'] : [];
        $upload = $request->file('prescription_file');

        $path = null;
        $fileName = $upload?->getClientOriginalName();
        $mime = $upload?->getClientMimeType();

        if ($upload !== null) {
            $path = $upload->store('prescriptions', 'local');
        }

        $shouldSave = $request->boolean('save_prescription') && $request->user() !== null;
        $prescription = null;

        if ($upload !== null || $shouldSave) {
            $isFirst = $request->user() !== null
                && ! $request->user()->prescriptions()->exists();
            $makeDefault = $request->user() !== null
                && ($request->boolean('make_default') || $isFirst);

            $prescription = Prescription::create([
                'user_id' => $request->user()?->id,
                'is_default' => $makeDefault,
                'od_sph' => $validated['od_sph'],
                'od_cyl' => $validated['od_cyl'] ?? null,
                'od_axis' => $validated['od_axis'] ?? null,
                'os_sph' => $validated['os_sph'],
                'os_cyl' => $validated['os_cyl'] ?? null,
                'os_axis' => $validated['os_axis'] ?? null,
                'addition' => $validated['addition'] ?? null,
                'pd' => $validated['pd'],
                'notes' => $validated['prescription_notes'] ?? null,
                'file_path' => $path,
                'file_name' => $fileName,
                'file_mime' => $mime,
                'source' => 'configurator',
            ]);

            if ($makeDefault && $request->user() !== null) {
                $request->user()->prescriptions()
                    ->whereKeyNot($prescription->id)
                    ->update(['is_default' => false]);
            }

            $request->session()->push('prescription_access', $prescription->id);
        } elseif (! empty($existing['prescription_id'])) {
            // Keep an already uploaded file when the customer only adjusts a value.
            $prescription = Prescription::find((int) $existing['prescription_id']);
        }

        $prescriptionData = [
            'with_prescription' => true,
            'od' => [
                'sph' => (float) $validated['od_sph'],
                'cyl' => is_numeric($validated['od_cyl'] ?? null) ? (float) $validated['od_cyl'] : null,
                'axis' => is_numeric($validated['od_axis'] ?? null) ? (int) $validated['od_axis'] : null,
            ],
            'os' => [
                'sph' => (float) $validated['os_sph'],
                'cyl' => is_numeric($validated['os_cyl'] ?? null) ? (float) $validated['os_cyl'] : null,
                'axis' => is_numeric($validated['os_axis'] ?? null) ? (int) $validated['os_axis'] : null,
            ],
            'addition' => is_numeric($validated['addition'] ?? null) ? (float) $validated['addition'] : null,
            'pd' => is_numeric($validated['pd'] ?? null) ? (float) $validated['pd'] : null,
            'notes' => $validated['prescription_notes'] ?? null,
            'file_name' => $fileName ?? $prescription?->file_name,
            'has_file' => $upload !== null || (bool) $prescription?->file_path,
            'prescription_id' => $prescription?->id,
            'saved' => $prescription?->user_id !== null,
        ];

        $this->configurator->merge($product, [
            'prescription' => $prescriptionData,
        ]);

        return redirect()->route('configurator.review', $product);
    }

    /* ------------------------------------------------------------
       Order review → cart
       ------------------------------------------------------------ */

    public function review(Product $product): View|RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        if ($draft['lens_type_id'] === null) {
            return redirect()->route('configurator.lens', $product);
        }

        if ($draft['lens_material_id'] === null) {
            return redirect()->route('configurator.options', $product);
        }

        if (! is_array($draft['prescription'] ?? null)) {
            return redirect()->route('configurator.prescription', $product);
        }

        $frame = $this->frame($product, $draft);
        $resolved = $this->lenses->resolveSelection($this->configurator->selection($draft));

        $configuration = $this->lenses->buildConfiguration(
            $product,
            $frame['variant'],
            $resolved,
            $draft['prescription'],
            $frame['quantity'],
        );

        return view('configurator.review', [
            'product' => $product,
            'frame' => $frame,
            'configuration' => $configuration,
            'type' => $resolved['type'],
            'material' => $resolved['material'],
            'coatings' => $resolved['coatings'],
            'editingCartItemId' => $draft['cart_item_id'] ?? null,
            'step' => 4,
        ]);
    }

    public function addToCart(Product $product): RedirectResponse
    {
        $draft = $this->configurator->draft($product);

        if ($draft === null) {
            return $this->restart($product);
        }

        $selection = $this->configurator->selection($draft);
        $prescription = is_array($draft['prescription'] ?? null) ? $draft['prescription'] : null;
        $quantity = (int) ($draft['quantity'] ?? 1);
        $editingId = isset($draft['cart_item_id']) ? (int) $draft['cart_item_id'] : null;

        $result = $editingId !== null
            ? $this->cart->reconfigure($editingId, $selection, $prescription, $quantity)
            : $this->cart->addConfigured(
                $product,
                $draft['variant_id'],
                $quantity,
                $selection,
                $prescription,
            );

        if (! $result['success']) {
            return redirect()
                ->route('configurator.review', $product)
                ->withErrors(['cart' => $result['message']]);
        }

        $this->configurator->forget($product);

        return redirect()
            ->route('cart.index')
            ->with('status', $editingId !== null
                ? 'پیکربندی عینک به‌روزرسانی شد.'
                : 'عینک طبی با موفقیت به سبد خرید اضافه شد.');
    }

    /** Abandon the draft and go back to the frame. */
    public function reset(Product $product): RedirectResponse
    {
        $this->configurator->forget($product);

        return redirect()->route('product.show', $product);
    }

    /** Reopen the wizard for a cart line so lenses or prescription can change. */
    public function edit(Product $product, CartItem $item): RedirectResponse
    {
        abort_unless($item->cart_id === $this->cart->cart()->id, 404);

        if (! $item->hasLenses() || $item->product_id !== $product->id) {
            return redirect()->route('cart.index');
        }

        $this->configurator->resumeFromCartItem($product, $item);

        return redirect()->route('configurator.lens', $product);
    }

    /* ------------------------------------------------------------
       Internals
       ------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private function frame(Product $product, array $draft): array
    {
        $variant = null;

        if ($draft['variant_id'] !== null) {
            $variant = $product->activeVariants()
                ->with('attributeValues.attribute')
                ->whereKey($draft['variant_id'])
                ->first();

            abort_if($variant === null, 404);
        }

        return [
            'product' => $product,
            'variant' => $variant,
            'quantity' => (int) $draft['quantity'],
            'unit_price' => $product->priceFor($variant),
            'available' => $this->inventory->availableFor($product, $variant),
        ];
    }

    private function restart(Product $product): RedirectResponse
    {
        return redirect()
            ->route('product.show', $product)
            ->withErrors(['configure' => 'جلسه پیکربندی منقضی شده است. لطفاً دوباره فریم را انتخاب کنید.']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function prescriptionRules(LensOption $type): array
    {
        return [
            'prescription_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'prescription_notes' => ['nullable', 'string', 'max:500'],

            'od_sph' => ['required', 'numeric', 'between:-30,30'],
            'od_cyl' => ['nullable', 'numeric', 'between:-15,15'],
            'od_axis' => ['nullable', 'integer', 'between:0,180', 'required_with:od_cyl'],

            'os_sph' => ['required', 'numeric', 'between:-30,30'],
            'os_cyl' => ['nullable', 'numeric', 'between:-15,15'],
            'os_axis' => ['nullable', 'integer', 'between:0,180', 'required_with:os_cyl'],

            'addition' => [
                $type->requires_add ? 'required' : 'nullable',
                'numeric',
                'between:0.5,4',
            ],
            'pd' => ['required', 'numeric', 'between:40,90'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function prescriptionMessages(): array
    {
        $labels = [
            'od_sph' => 'SPH چشم راست',
            'od_cyl' => 'CYL چشم راست',
            'od_axis' => 'AXIS چشم راست',
            'os_sph' => 'SPH چشم چپ',
            'os_cyl' => 'CYL چشم چپ',
            'os_axis' => 'AXIS چشم چپ',
            'addition' => 'ADD (افزودنی)',
            'pd' => 'PD (فاصله مردمک‌ها)',
        ];

        $messages = [];

        foreach ($labels as $field => $label) {
            $messages[$field.'.required'] = $label.' الزامی است.';
            $messages[$field.'.numeric'] = $label.' باید عدد باشد.';
            $messages[$field.'.integer'] = $label.' باید عدد صحیح باشد.';
            $messages[$field.'.between'] = $label.' خارج از محدوده مجاز است.';
            $messages[$field.'.required_with'] = 'برای ثبت CYL، مقدار AXIS لازم است.';
        }

        $messages['prescription_file.file'] = 'فایل نسخه معتبر نیست.';
        $messages['prescription_file.mimes'] = 'فایل نسخه باید تصویر (JPG/PNG/WebP) یا PDF باشد.';
        $messages['prescription_file.max'] = 'حجم فایل نسخه نباید بیشتر از ۵ مگابایت باشد.';

        return $messages;
    }

    /**
     * @return array<string, string|null>
     */
    private function normalizePrescriptionInputs(Request $request): array
    {
        $normalized = [];

        foreach (['od_sph', 'od_cyl', 'od_axis', 'os_sph', 'os_cyl', 'os_axis', 'addition', 'pd'] as $field) {
            $value = $request->input($field);

            if (! is_string($value) || trim($value) === '') {
                $normalized[$field] = null;

                continue;
            }

            $value = Persian::latinDigits(trim($value));
            $value = str_replace(['٫', '،', ','], '.', $value);
            $value = str_replace('−', '-', $value);

            $normalized[$field] = $value;
        }

        return $normalized;
    }
}

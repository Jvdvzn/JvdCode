<?php

namespace App\Services;

use App\Enums\LensOptionCategory;
use App\Models\LensOption;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Prescription lens catalogue and pricing.
 *
 * Lens prices are per pair. Every figure the customer sees is produced here so
 * the configurator, the cart and checkout agree; checkout rebuilds the
 * snapshot from the database rather than trusting the cart's stored copy.
 */
class LensService
{
    /** Request-scoped cache of the (small) active catalogue. */
    private array $cache = [];

    /** @return Collection<int, LensOption> */
    public function types(): Collection
    {
        return $this->cache['type'] ??= LensOption::activeOfCategory(LensOptionCategory::Type);
    }

    /** @return Collection<int, LensOption> */
    public function materials(): Collection
    {
        return $this->cache['material'] ??= LensOption::activeOfCategory(LensOptionCategory::Material);
    }

    /** @return Collection<int, LensOption> */
    public function coatings(): Collection
    {
        return $this->cache['coating'] ??= LensOption::activeOfCategory(LensOptionCategory::Coating);
    }

    public function type(?int $id): ?LensOption
    {
        return $id === null ? null : $this->types()->firstWhere('id', $id);
    }

    public function material(?int $id): ?LensOption
    {
        return $id === null ? null : $this->materials()->firstWhere('id', $id);
    }

    /**
     * Resolve submitted ids to active catalogue rows.
     *
     * @param  array{type_id?: int|string|null, material_id?: int|string|null, coating_ids?: array<int, int|string>}  $selection
     * @return array{type: LensOption, material: ?LensOption, coatings: Collection<int, LensOption>}
     *
     * @throws InvalidArgumentException
     */
    public function resolveSelection(array $selection): array
    {
        $type = $this->type(isset($selection['type_id']) ? (int) $selection['type_id'] : null);

        if ($type === null) {
            throw new InvalidArgumentException('نوع عدسی انتخاب‌شده معتبر نیست.');
        }

        $materialId = isset($selection['material_id']) && $selection['material_id'] !== null
            ? (int) $selection['material_id']
            : null;
        $material = $this->material($materialId);

        if ($materialId !== null && $material === null) {
            throw new InvalidArgumentException('جنس عدسی انتخاب‌شده معتبر نیست.');
        }

        $coatingIds = collect($selection['coating_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $coatings = $this->coatings()->whereIn('id', $coatingIds)->values();

        if ($coatings->count() !== $coatingIds->count()) {
            throw new InvalidArgumentException('پوشش انتخاب‌شده معتبر نیست.');
        }

        return ['type' => $type, 'material' => $material, 'coatings' => $coatings];
    }

    /**
     * @param  array{type: LensOption, material: ?LensOption, coatings: Collection<int, LensOption>}  $resolved
     */
    public function total(array $resolved): int
    {
        $types = (int) $resolved['type']->price;
        $material = (int) ($resolved['material']?->price ?? 0);
        $coatings = (int) $resolved['coatings']->sum(fn (LensOption $option) => $option->price);

        return $types + $material + $coatings;
    }

    /** Current lens total for a stored selection; 0 for a frame-only line. */
    public function totalForIds(?int $typeId, ?int $materialId, array $coatingIds): int
    {
        $type = $this->type($typeId);

        if ($type === null) {
            return 0;
        }

        return $this->total($this->resolveSelection([
            'type_id' => $type->id,
            'material_id' => $materialId,
            'coating_ids' => $coatingIds,
        ]));
    }

    /**
     * Build the immutable snapshot shared by the cart, review and order.
     *
     * @param  array{type: LensOption, material: ?LensOption, coatings: Collection<int, LensOption>}  $resolved
     * @param  array<string, mixed>|null  $prescription
     * @return array<string, mixed>
     */
    public function buildConfiguration(
        Product $product,
        ?ProductVariant $variant,
        array $resolved,
        ?array $prescription,
        int $quantity = 1,
    ): array {
        $frameUnit = $product->priceFor($variant);
        $lensUnit = $this->total($resolved);
        $quantity = max(1, $quantity);

        return [
            'mode' => 'prescription',
            'frame' => $this->frameSnapshot($product, $variant),
            'lens' => [
                'type' => $this->optionSnapshot($resolved['type']),
                'material' => $resolved['material'] !== null
                    ? $this->optionSnapshot($resolved['material'])
                    : null,
                'coatings' => $resolved['coatings']
                    ->map(fn (LensOption $option) => $this->optionSnapshot($option))
                    ->values()
                    ->all(),
                'total' => $lensUnit,
            ],
            'prescription' => $this->normalizePrescription($prescription),
            'pricing' => [
                'frame_unit' => $frameUnit,
                'lens_unit' => $lensUnit,
                'unit_total' => $frameUnit + $lensUnit,
                'quantity' => $quantity,
                'line_total' => ($frameUnit + $lensUnit) * $quantity,
            ],
        ];
    }

    /**
     * Snapshot for a frame bought without lenses, used by order history so
     * every line carries the same shape.
     *
     * @return array<string, mixed>
     */
    public function frameOnlyConfiguration(Product $product, ?ProductVariant $variant, int $quantity = 1): array
    {
        $frameUnit = $product->priceFor($variant);
        $quantity = max(1, $quantity);

        return [
            'mode' => 'frame_only',
            'frame' => $this->frameSnapshot($product, $variant),
            'lens' => null,
            'prescription' => null,
            'pricing' => [
                'frame_unit' => $frameUnit,
                'lens_unit' => 0,
                'unit_total' => $frameUnit,
                'quantity' => $quantity,
                'line_total' => $frameUnit * $quantity,
            ],
        ];
    }

    /**
     * Stable identity of a lens selection, so two configurations of the same
     * frame never collapse into one cart line.
     *
     * @param  array{type: LensOption, material: ?LensOption, coatings: Collection<int, LensOption>}  $resolved
     * @param  array<string, mixed>|null  $prescription
     */
    public function configurationHash(array $resolved, ?array $prescription): string
    {
        $normalized = $this->normalizePrescription($prescription);

        return hash('sha256', (string) json_encode([
            'type' => $resolved['type']->id,
            'material' => $resolved['material']?->id,
            'coatings' => $resolved['coatings']->pluck('id')->sort()->values()->all(),
            'prescription' => $normalized,
        ]));
    }

    /**
     * @param  array<string, mixed>|null  $prescription
     * @return array<string, mixed>|null
     */
    public function normalizePrescription(?array $prescription): ?array
    {
        if (! is_array($prescription) || ! (bool) ($prescription['with_prescription'] ?? false)) {
            return null;
        }

        return [
            'with_prescription' => true,
            'od' => [
                'sph' => $this->floatOrNull(data_get($prescription, 'od.sph')),
                'cyl' => $this->floatOrNull(data_get($prescription, 'od.cyl')),
                'axis' => $this->intOrNull(data_get($prescription, 'od.axis')),
            ],
            'os' => [
                'sph' => $this->floatOrNull(data_get($prescription, 'os.sph')),
                'cyl' => $this->floatOrNull(data_get($prescription, 'os.cyl')),
                'axis' => $this->intOrNull(data_get($prescription, 'os.axis')),
            ],
            'addition' => $this->floatOrNull(data_get($prescription, 'addition')),
            'pd' => $this->floatOrNull(data_get($prescription, 'pd')),
            'notes' => filled(data_get($prescription, 'notes'))
                ? (string) data_get($prescription, 'notes')
                : null,
            'file_name' => filled(data_get($prescription, 'file_name'))
                ? (string) data_get($prescription, 'file_name')
                : null,
            'has_file' => (bool) data_get($prescription, 'has_file', false),
            'prescription_id' => $this->intOrNull(data_get($prescription, 'prescription_id')),
            'saved' => (bool) data_get($prescription, 'saved', false),
        ];
    }

    /* ------------------------------------------------------------
       Internals
       ------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private function frameSnapshot(Product $product, ?ProductVariant $variant): array
    {
        $colorHex = null;
        $size = null;

        if ($variant !== null) {
            if ($variant->relationLoaded('attributeValues')) {
                $colorHex = $variant->attributeValues
                    ->first(fn ($value) => filled($value->color_hex))
                    ?->color_hex;

                $size = $variant->attributeValues
                    ->first(fn ($value) => (bool) preg_match('/size|اندازه|سایز/ui', (string) $value->attribute?->name))
                    ?->value;
            } else {
                $colorHex = $variant->colorHex();
            }
        }

        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'sku' => $variant?->sku ?? $product->sku,
            'color' => $variant?->name,
            'color_hex' => $colorHex,
            'size' => $size,
            'image' => $product->thumbnailUrl(),
            'unit_price' => $product->priceFor($variant),
            'path' => $product->path(),
        ];
    }

    /** @return array{id: int, name: string, price: int, description: ?string} */
    private function optionSnapshot(LensOption $option): array
    {
        return [
            'id' => $option->id,
            'name' => $option->name,
            'price' => (int) $option->price,
            'description' => $option->description,
        ];
    }

    private function floatOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }
}

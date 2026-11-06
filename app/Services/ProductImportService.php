<?php

namespace App\Services;

use App\Enums\Gender;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Persian;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk product import from a CSV file.
 *
 * The format is deliberately narrow: one row per product, no variants or
 * images. Every row is validated on its own so a single bad line cannot abort
 * the file; the caller gets back the counts plus a per-row list of problems to
 * show the operator.
 */
class ProductImportService
{
    /** Header the template ships with, in this order. */
    public const COLUMNS = [
        'name',
        'sku',
        'price',
        'stock',
        'category',
        'brand',
        'gender',
        'short_description',
        'is_active',
    ];

    public const MAX_ROWS = 2000;

    /**
     * @return array{created: int, failed: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, ?User $user = null): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return ['created' => 0, 'failed' => 1, 'errors' => ['فایل قابل خواندن نیست.']];
        }

        $header = fgetcsv($handle);
        $header = $header === false ? [] : array_map(
            fn ($value) => Str::lower(trim((string) $value)),
            $header,
        );

        $missing = array_diff(self::COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);

            return [
                'created' => 0,
                'failed' => 1,
                'errors' => ['ستون‌های ضروری موجود نیست: '.implode('، ', $missing)],
            ];
        }

        $index = array_flip($header);
        $created = 0;
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($rowNumber > self::MAX_ROWS + 1) {
                $errors[] = 'سطر '.(self::MAX_ROWS + 2).' به بعد نادیده گرفته شد (حداکثر '.self::MAX_ROWS.' محصول در هر فایل).';

                break;
            }

            if ($this->isBlank($row)) {
                continue;
            }

            $data = [];

            foreach ($index as $column => $position) {
                $data[$column] = trim((string) ($row[$position] ?? ''));
            }

            $error = $this->createRow($data, $user);

            if ($error === null) {
                $created++;
            } else {
                $errors[] = 'سطر '.$rowNumber.': '.$error;
            }
        }

        fclose($handle);

        AdminActivityLog::record('product.imported', null, [
            'created' => $created,
            'failed' => count($errors),
        ], $user?->id);

        return ['created' => $created, 'failed' => count($errors), 'errors' => $errors];
    }

    /** @param array<string, string> $data */
    private function createRow(array $data, ?User $user): ?string
    {
        $name = $data['name'] ?? '';
        $sku = $data['sku'] ?? '';
        $price = $this->toInt($data['price'] ?? '');
        $stock = $this->toInt($data['stock'] ?? '');

        if ($name === '') {
            return 'نام محصول خالی است.';
        }

        if ($sku === '') {
            return 'کد کالا (sku) خالی است.';
        }

        if (Product::withTrashed()->where('sku', $sku)->exists()) {
            return 'کد کالای «'.$sku.'» تکراری است.';
        }

        if ($price === null || $price < 0) {
            return 'قیمت نامعتبر است.';
        }

        if ($stock === null || $stock < 0) {
            return 'موجودی نامعتبر است.';
        }

        $categoryName = $data['category'] ?? '';

        $category = Category::query()
            ->where('slug', Str::slug($categoryName))
            ->orWhere('name', $categoryName)
            ->first();

        if ($category === null) {
            return 'دسته‌بندی «'.$categoryName.'» یافت نشد.';
        }

        $gender = Gender::tryFrom($data['gender'] ?? '') ?? Gender::Unisex;

        DB::transaction(function () use ($name, $sku, $price, $stock, $category, $gender, $data) {
            $product = Product::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'sku' => $sku,
                'category_id' => $category->id,
                'price' => $price,
                'stock' => $stock,
                'low_stock_threshold' => 3,
                'gender' => $gender,
                'short_description' => $data['short_description'] ?: null,
                'is_active' => $this->toBool($data['is_active'] ?? ''),
                'published_at' => $this->toBool($data['is_active'] ?? '') ? now() : null,
            ]);

            AdminActivityLog::record('product.created', $product, ['via' => 'csv'], null);
        });

        return null;
    }

    private function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /** Accepts Persian digits and thousands separators. */
    private function toInt(string $value): ?int
    {
        $value = str_replace([',', '،', ' ', '٬'], '', Persian::latinDigits($value));

        if ($value === '') {
            return null;
        }

        return ctype_digit($value) ? (int) $value : null;
    }

    private function toBool(string $value): bool
    {
        return in_array(Str::lower(trim($value)), ['1', 'true', 'yes', 'بله', 'فعال'], true);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 1;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}

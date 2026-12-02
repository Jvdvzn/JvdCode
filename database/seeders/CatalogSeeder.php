<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

/**
 * Demo catalogue.
 *
 * ⚠ EVERYTHING HERE IS PLACEHOLDER DATA.
 *
 * Brand names are fictional and do not claim any relationship with AK_optic's
 * actual suppliers. Prices are illustrative. Real stock, real brands, real
 * photography and real prices must be entered by the owner through the admin
 * panel — none of it was available from public sources.
 *
 * Images are not invented: product_images rows point at a placeholder path
 * that the storefront renders as a neutral frame, so no fake photography is
 * presented as the shop's own.
 */
class CatalogSeeder extends Seeder
{
    /** Fictional brands — deliberately not real trademarks. */
    private const BRANDS = [
        ['name' => 'اپتیکا', 'slug' => 'optica'],
        ['name' => 'ویستا', 'slug' => 'vista'],
        ['name' => 'کلاریتی', 'slug' => 'clarity'],
        ['name' => 'اکلیپس', 'slug' => 'eclipse'],
        ['name' => 'مریدین', 'slug' => 'meridian'],
    ];

    private const CATEGORIES = [
        ['name' => 'عینک آفتابی', 'slug' => 'sunglasses', 'is_featured' => true],
        ['name' => 'عینک طبی', 'slug' => 'optical', 'is_featured' => true],
        ['name' => 'فریم طبی', 'slug' => 'frames', 'is_featured' => true],
        ['name' => 'لنز رنگی', 'slug' => 'contact-lenses', 'is_featured' => false],
        ['name' => 'اکسسوری', 'slug' => 'accessories', 'is_featured' => false],
        ['name' => 'کودک', 'slug' => 'kids', 'is_featured' => false],
    ];

    private const SUBCATEGORIES = [
        ['parent' => 'sunglasses', 'name' => 'خلبانی', 'slug' => 'aviator'],
        ['parent' => 'sunglasses', 'name' => 'گرد', 'slug' => 'round'],
        ['parent' => 'sunglasses', 'name' => 'مربعی', 'slug' => 'square'],
        ['parent' => 'optical', 'name' => 'مردانه', 'slug' => 'men'],
        ['parent' => 'optical', 'name' => 'زنانه', 'slug' => 'women'],
    ];

    /**
     * Illustrative price ladder in Toman. Not a price list — a demo range
     * wide enough to exercise discounts, sorting and formatting.
     */
    private const PRICE_LADDER = [
        1_850_000, 2_400_000, 3_200_000, 4_750_000,
        6_900_000, 9_500_000, 12_800_000, 18_500_000,
    ];

    private const PRODUCT_NAMES = [
        'عینک آفتابی کلاسیک خلبانی',
        'عینک طبی فریم فلزی سبک',
        'عینک آفتابی گرد وینتیج',
        'عینک طبی ری‌اکتیو مشکی',
        'عینک آفتابی پلاریزه کوهستانی',
        'فریم طبی استوانه‌ای',
        'عینک آفتابی مربعی چرمی',
        'عینک طبی بی‌فریم',
        'عینک آفتابی کلاسیک گرد',
        'فریم طبی کلاسیک استات',
        'عینک آفتابی ورزشی سبک',
        'عینک طبی ظریف زنانه',
    ];

    public function run(): void
    {
        $categories = $this->seedCategories();
        $brands = $this->seedBrands();
        $collection = $this->seedCollection();

        $this->seedProducts($categories, $brands, $collection);

        // Rebuild search haystacks now that the full graph exists.
        Product::query()->each(function (Product $product): void {
            $product->search_text = null;
            $product->save();
        });
    }

    /** @return array<string, Category> slug => model */
    private function seedCategories(): array
    {
        $map = [];

        foreach (self::CATEGORIES as $index => $definition) {
            $category = Category::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'parent_id' => null,
                    'position' => $index,
                    'is_active' => true,
                    'is_featured' => $definition['is_featured'],
                    'meta_title' => $definition['name'].' | '.config('app.name'),
                    'description' => null,
                ],
            );

            $map[$definition['slug']] = $category;
        }

        foreach (self::SUBCATEGORIES as $index => $definition) {
            $parent = $map[$definition['parent']] ?? null;

            if ($parent === null) {
                continue;
            }

            $map[$definition['slug']] = Category::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'parent_id' => $parent->id,
                    'position' => $index,
                    'is_active' => true,
                ],
            );
        }

        return $map;
    }

    /** @return array<int, Brand> */
    private function seedBrands(): array
    {
        $brands = [];

        foreach (self::BRANDS as $index => $definition) {
            $brands[] = Brand::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'position' => $index,
                    'is_active' => true,
                    'description' => null,
                ],
            );
        }

        return $brands;
    }

    private function seedCollection(): Collection
    {
        return Collection::updateOrCreate(
            ['slug' => 'new-arrivals'],
            ['name' => 'تازه‌ها', 'position' => 0, 'is_active' => true],
        );
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array<int, Brand>  $brands
     */
    private function seedProducts(array $categories, array $brands, Collection $collection): void
    {
        $sellable = array_values(array_filter(
            $categories,
            fn (Category $category) => $category->parent_id !== null
                || in_array($category->slug, ['sunglasses', 'optical', 'frames'], true),
        ));

        foreach (self::PRODUCT_NAMES as $index => $name) {
            $category = $sellable[$index % count($sellable)];
            $brand = $brands[$index % count($brands)];
            $price = self::PRICE_LADDER[$index % count(self::PRICE_LADDER)];

            // Persian titles do not transliterate to ASCII, so demo slugs are
            // generated from the row index rather than the (non-Latin) name.
            $product = Product::updateOrCreate(
                ['slug' => 'demo-product-'.($index + 1)],
                [
                    'name' => $name,
                    'sku' => sprintf('AK-DEMO-%04d', $index + 1),
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'collection_id' => $index % 3 === 0 ? $collection->id : null,
                    'short_description' => 'نمونه توضیحات محصول برای نمایش صفحه جزئیات.',
                    'description' => "این یک ردیف داده نمونه است.\n\n"
                        .'قیمت، موجودی و مشخصات واقعی از سوی مدیر فروشگاه وارد می‌شود.',
                    'price' => $price,
                    'compare_at_price' => $index % 3 === 0 ? (int) round($price * 1.25) : null,
                    'gender' => ['unisex', 'men', 'women'][$index % 3],
                    'frame_shape' => ['گرد', 'مربعی', 'خلبانی', 'مستطیلی'][$index % 4],
                    'frame_material' => ['استات', 'فلز', 'ترکیبی'][$index % 3],
                    'lens_type' => ['پلاریزه', 'UV400', 'آینه‌ای'][$index % 3],
                    'stock' => 0,
                    'low_stock_threshold' => 5,
                    'is_active' => true,
                    'is_featured' => $index % 4 === 0,
                    'is_new' => $index % 3 === 0,
                    'is_best_seller' => $index % 5 === 0,
                    'published_at' => now()->subDays(30 - $index),
                ],
            );

            $this->seedVariants($product, $index);
            $this->seedImages($product, $index);
        }
    }

    private function seedVariants(Product $product, int $index): void
    {
        if ($product->variants()->exists()) {
            return;
        }

        // Every third product is deliberately variant-less so the storefront's
        // simple add-to-cart path is exercised too.
        if ($index % 3 === 0) {
            $product->update(['stock' => 12]);

            return;
        }

        $colours = ['مشکی', 'قهوه‌ای', 'سرمه‌ای'];

        foreach ($colours as $position => $colour) {
            ProductVariant::create([
                'product_id' => $product->id,
                'sku' => sprintf('%s-%02d', $product->sku, $position + 1),
                'name' => $colour,
                'price' => null,
                'stock' => $position === 0 ? 8 : 5,
                'is_active' => true,
                'position' => $position,
            ]);
        }
    }

    private function seedImages(Product $product, int $index): void
    {
        if ($product->images()->exists()) {
            return;
        }

        ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/placeholder-'.$index.'.jpg',
            'alt' => $product->name,
            'position' => 0,
            'is_primary' => true,
        ]);
    }
}

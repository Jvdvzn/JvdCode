<?php

namespace App\Services\Assistant;

use App\Models\Product;
use App\Support\Money;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Grounds the assistant in the shop's own catalogue.
 *
 * Prices, stock and links always come from the database — the model never
 * invents them — and the same compact lines are handed to the AI as context.
 */
class ProductContext
{
    /**
     * @return Collection<int, Product>
     */
    public function search(?string $term, int $limit = 3): Collection
    {
        $tokens = $this->tokens($term);

        $query = Product::query()
            ->with(['category:id,name', 'brand:id,name', 'primaryImage', 'variants'])
            ->active();

        if ($tokens !== []) {
            $query->where(function (Builder $builder) use ($tokens) {
                foreach ($tokens as $token) {
                    $like = '%'.$token.'%';

                    $builder->orWhere('name', 'like', $like)
                        ->orWhere('search_text', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('frame_shape', 'like', $like)
                        ->orWhere('frame_material', 'like', $like)
                        ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like))
                        ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $like));
                }
            });
        }

        return $query
            ->orderByDesc('sales_count')
            ->orderByDesc('rating_avg')
            ->limit($limit)
            ->get();
    }

    /**
     * A ready-to-send catalogue answer, or null when nothing relevant exists.
     */
    public function reply(?string $term): ?string
    {
        if ($this->tokens($term) === []) {
            return null;
        }

        $products = $this->search($term, 3);

        if ($products->isEmpty()) {
            return null;
        }

        $lines = ['این محصولات را در فروشگاه پیدا کردم:', ''];

        foreach ($products as $index => $product) {
            $lines[] = Persian::digits($index + 1).'. '.$product->name;
            $lines[] = '   قیمت: '.Money::format((int) $product->price).' تومان';
            $lines[] = '   وضعیت: '.($product->totalStock() > 0 ? 'موجود' : 'ناموجود');
            $lines[] = '   '.$this->link($product);
            $lines[] = '';
        }

        $lines[] = 'برای مشاهده جزئیات و خرید، روی لینک بزنید.';

        return implode("\n", $lines);
    }

    /**
     * Compact catalogue lines used as AI grounding context.
     *
     * @return array<int, string>
     */
    public function contextLines(?string $term, int $limit = 8): array
    {
        $products = $term !== null && $this->tokens($term) !== []
            ? $this->search($term, $limit)
            : $this->fallbackProducts($limit);

        return $products->map(fn (Product $product) => $this->describe($product))->all();
    }

    public function describe(Product $product): string
    {
        $stock = $product->totalStock();

        $parts = [
            $product->name,
            'قیمت: '.Money::format((int) $product->price).' تومان',
            'موجودی: '.($stock > 0 ? Persian::digits($stock).' عدد' : 'ناموجود'),
        ];

        if (filled($product->frame_material)) {
            $parts[] = 'جنس: '.$product->frame_material;
        }

        if ($product->relationLoaded('category') && $product->category !== null) {
            $parts[] = 'دسته: '.$product->category->name;
        }

        $parts[] = 'لینک: '.$this->link($product);

        return implode(' | ', $parts);
    }

    public function link(Product $product): string
    {
        return route('product.show', $product);
    }

    /** @return Collection<int, Product> */
    protected function fallbackProducts(int $limit): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'variants'])
            ->active()
            ->orderByDesc('is_featured')
            ->orderByDesc('sales_count')
            ->limit($limit)
            ->get();
    }

    /** @return array<int, string> */
    protected function tokens(?string $term): array
    {
        $normalized = Persian::normalize((string) $term);

        if ($normalized === '') {
            return [];
        }

        $ignored = ['سلام', 'درود', 'ممنون', 'مرسی', 'لطفا', 'میخوام', 'میخواستم', 'دارید', 'دارین', 'هست', 'است'];

        return array_values(array_filter(
            explode(' ', $normalized),
            fn (string $token) => mb_strlen($token) >= 2 && ! in_array($token, $ignored, true),
        ));
    }
}

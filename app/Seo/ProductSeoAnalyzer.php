<?php

namespace App\Seo;

use App\Models\Product;
use App\Models\SeoEntry;
use App\Support\Persian;

/**
 * Advisory SEO/AEO completeness report for a single product. Never blocks
 * saving; it lists actionable gaps for the administrator.
 */
class ProductSeoAnalyzer
{
    /** @return array{score: int, label: string, checks: array<int, array{key: string, label: string, status: string, message: string}>} */
    public function analyze(Product $product): array
    {
        $checks = [];

        $checks[] = $this->check('meta_title', 'عنوان متا', filled($product->meta_title) ? 'ok' : 'fail', filled($product->meta_title) ? mb_strlen((string) $product->meta_title).' کاراکتر' : 'ثبت نشده است.');
        $checks[] = $this->check('meta_description', 'توضیح متا', filled($product->meta_description) ? 'ok' : 'fail', filled($product->meta_description) ? mb_strlen((string) $product->meta_description).' کاراکتر' : 'ثبت نشده است.');

        $description = trim(strip_tags((string) $product->description));
        $words = count(preg_split('/\s+/u', $description, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $checks[] = $this->check(
            'description',
            'توضیح محصول',
            $words >= 120 ? 'ok' : ($words >= 50 ? 'warning' : 'fail'),
            Persian::digits($words).' کلمه (پیشنهاد: بیش از ۱۲۰)',
        );

        $checks[] = $this->check(
            'short_description',
            'توضیح کوتاه',
            filled($product->short_description) ? 'ok' : 'warning',
            filled($product->short_description) ? 'ثبت شده است.' : 'برای خلاصه و متا استفاده می‌شود.',
        );

        $specs = collect([$product->frame_material, $product->frame_shape, $product->lens_type, $product->frame_color, $product->frame_size])->filter()->count();
        $checks[] = $this->check(
            'specs',
            'مشخصات فنی',
            $specs >= 4 ? 'ok' : ($specs >= 2 ? 'warning' : 'fail'),
            Persian::digits($specs).' از ۵ مشخصه (جنس، شکل، لنز، رنگ، اندازه)',
        );

        $images = $product->images()->get();
        $withAlt = $images->filter(fn ($image) => filled($image->alt))->count();
        $checks[] = $this->check(
            'image_alt',
            'تصویر و متن جایگزین',
            $images->isEmpty() ? 'fail' : ($withAlt > 0 ? 'ok' : 'warning'),
            $images->isEmpty() ? 'تصویری ثبت نشده است.' : Persian::digits($withAlt).' از '.Persian::digits($images->count()).' تصویر alt دارد.',
        );

        $faqs = $product->faqs()->count();
        $checks[] = $this->check('faq', 'پرسش‌های متداول محصول', $faqs > 0 ? 'ok' : 'warning', Persian::digits($faqs).' سوال ثبت شده.');

        $checks[] = $this->check('category', 'دسته‌بندی', $product->category !== null ? 'ok' : 'fail', $product->category?->name ?? 'بدون دسته‌بندی');
        $checks[] = $this->check('brand', 'برند', $product->brand !== null ? 'ok' : 'warning', $product->brand?->name ?? 'بدون برند');

        $checks[] = $this->check(
            'slug',
            'نشانی انگلیسی (slug)',
            preg_match('/^[a-z0-9-]{3,80}$/', (string) $product->slug) === 1 ? 'ok' : 'warning',
            (string) $product->slug,
        );

        $duplicates = filled($product->meta_title)
            ? Product::query()->where('meta_title', $product->meta_title)->whereKeyNot($product->getKey())->count()
            : 0;
        $checks[] = $this->check(
            'duplicate_meta',
            'متای یکتا',
            $duplicates === 0 ? 'ok' : 'fail',
            $duplicates === 0 ? 'عنوان متا تکراری نیست.' : Persian::digits($duplicates).' محصول دیگر همین عنوان را دارد.',
        );

        $entry = $product->exists ? SeoEntry::query()->where('key', 'product:'.$product->id)->first() : null;
        $checks[] = $this->check(
            'advanced_seo',
            'کنونیکال/OG سفارشی',
            $entry !== null ? 'ok' : 'warning',
            $entry !== null ? 'تنظیمات پیشرفته ثبت شده است.' : 'از مقدار خودکار استفاده می‌شود.',
        );

        $points = 0.0;

        foreach ($checks as $check) {
            $points += match ($check['status']) {
                'ok' => 1.0,
                'warning' => 0.5,
                default => 0.0,
            };
        }

        $score = (int) round(($points / max(1, count($checks))) * 100);

        return [
            'score' => $score,
            'label' => $score >= 85 ? 'عالی' : ($score >= 65 ? 'خوب' : ($score >= 40 ? 'نیازمند بهبود' : 'ضعیف')),
            'checks' => $checks,
        ];
    }

    /** @return array{key: string, label: string, status: string, message: string} */
    private function check(string $key, string $label, string $status, string $message): array
    {
        return compact('key', 'label', 'status', 'message');
    }
}

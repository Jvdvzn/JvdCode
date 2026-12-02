<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\SeoEntry;
use App\Support\Persian;
use App\Support\StoreContact;
use Illuminate\Support\Str;

/**
 * Advisory SEO completeness report for an article.
 *
 * It never blocks publishing: it returns checks with a status and a score so
 * the administrator can improve the page before (or after) going live.
 */
class ArticleSeoAnalyzer
{
    /**
     * @return array{score: int, label: string, checks: array<int, array{key: string, label: string, status: string, message: string}>}
     */
    public function analyze(Article $article, ?SeoEntry $entry = null): array
    {
        $store = StoreContact::name();
        $title = trim((string) ($entry?->title ?: $article->title.' | مجله '.$store));
        $description = trim((string) ($entry?->description ?: ($article->excerpt ?: Str::limit(strip_tags((string) $article->body), 155))));
        $keyword = trim((string) ($entry?->focus_keyword ?? ''));
        $body = strip_tags((string) $article->body);
        $words = count(preg_split('/\s+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $checks = [];

        $titleLength = mb_strlen($title);
        $checks[] = $this->check(
            'title',
            'طول عنوان سئو',
            $titleLength >= 30 && $titleLength <= 60 ? 'ok' : (($titleLength < 20 || $titleLength > 70) ? 'fail' : 'warning'),
            $titleLength.' کاراکتر (پیشنهاد: ۳۰ تا ۶۰)',
        );

        $descriptionLength = mb_strlen($description);
        $checks[] = $this->check(
            'description',
            'طول توضیح متا',
            $descriptionLength >= 120 && $descriptionLength <= 160 ? 'ok' : (($descriptionLength < 60 || $descriptionLength > 180) ? 'fail' : 'warning'),
            $descriptionLength.' کاراکتر (پیشنهاد: ۱۲۰ تا ۱۶۰)',
        );

        if ($keyword === '') {
            $checks[] = $this->check('keyword', 'کلمه کلیدی تمرکز', 'warning', 'تعیین نشده است؛ پیشنهاد می‌شود یک عبارت اصلی انتخاب کنید.');
        } else {
            $needle = Persian::normalize($keyword);
            $inTitle = str_contains(Persian::normalize($title), $needle);
            $inDescription = str_contains(Persian::normalize($description), $needle);
            $inBody = str_contains(Persian::normalize($body), $needle);

            $missing = array_keys(array_filter([
                'عنوان' => ! $inTitle,
                'توضیح متا' => ! $inDescription,
                'متن مقاله' => ! $inBody,
            ]));

            $checks[] = $this->check(
                'keyword',
                'کلمه کلیدی تمرکز',
                $missing === [] ? 'ok' : ($inTitle ? 'warning' : 'fail'),
                $missing === [] ? 'در عنوان، توضیح متا و متن مقاله آمده است.' : 'در '.implode('، ', $missing).' پیدا نشد.',
            );
        }

        $checks[] = $this->check(
            'image',
            'تصویر شاخص',
            filled($article->featured_image) ? 'ok' : 'warning',
            filled($article->featured_image) ? 'تنظیم شده است.' : 'تصویر شاخص ندارد؛ برای اشتراک‌گذاری و تصویر مقاله مهم است.',
        );

        $checks[] = $this->check(
            'length',
            'طول محتوا',
            $words >= 300 ? 'ok' : ($words >= 100 ? 'warning' : 'fail'),
            Persian::digits($words).' کلمه (پیشنهاد: بیش از ۳۰۰)',
        );

        $checks[] = $this->check(
            'headings',
            'ساختار تیترها',
            preg_match('/<h[23][\s>]/i', (string) $article->body) === 1 ? 'ok' : 'warning',
            preg_match('/<h[23][\s>]/i', (string) $article->body) === 1 ? 'تیتر میانی دارد.' : 'از تیتر H2 یا H3 استفاده کنید.',
        );

        $checks[] = $this->check(
            'slug',
            'نشانی مقاله (slug)',
            preg_match('/^[a-z0-9-]{3,70}$/', (string) $article->slug) === 1 ? 'ok' : 'warning',
            (string) $article->slug !== '' ? '/blog/'.$article->slug : 'پس از ذخیره ساخته می‌شود.',
        );

        $checks[] = $this->check(
            'excerpt',
            'خلاصه مقاله',
            filled($article->excerpt) ? 'ok' : 'warning',
            filled($article->excerpt) ? 'تنظیم شده است.' : 'خلاصه برای کارت‌ها و توضیح متا استفاده می‌شود.',
        );

        $faqCount = $article->exists ? $article->faqs()->count() : 0;
        $checks[] = $this->check('faq', 'پرسش‌های متداول مقاله', $faqCount > 0 ? 'ok' : 'warning', Persian::digits($faqCount).' سوال ثبت شده.');

        $referenceCount = count((array) $article->references);
        $checks[] = $this->check('references', 'منابع و مطالعه بیشتر', $referenceCount > 0 ? 'ok' : 'warning', Persian::digits($referenceCount).' منبع ثبت شده.');

        $internalLinks = preg_match_all(
            '~href\s*=\s*["\'](?:(?:https?://'.preg_quote((string) parse_url(url('/'), PHP_URL_HOST), '~').')|/)~i',
            (string) $article->body,
            $matches,
        );
        $checks[] = $this->check('internal_links', 'لینک داخلی در متن', $internalLinks >= 1 ? 'ok' : 'warning', Persian::digits((int) $internalLinks).' لینک داخلی.');

        $relatedProducts = $article->exists ? $article->relatedProducts(1)->isNotEmpty() : false;
        $checks[] = $this->check('related_products', 'لینک به محصولات مرتبط', $relatedProducts ? 'ok' : 'warning', $relatedProducts ? 'محصول مرتبط پیدا شد.' : 'محصول مرتبطی یافت نشد.');

        $duplicateTitle = 0;

        if ($article->exists && filled($entry?->title)) {
            $duplicateTitle = \App\Models\SeoEntry::query()
                ->where('key', '!=', 'blog.article:'.$article->id)
                ->where('title', $entry->title)
                ->count();
        }

        $checks[] = $this->check('duplicate_meta', 'یکتایی عنوان سئو', $duplicateTitle === 0 ? 'ok' : 'warning', $duplicateTitle === 0 ? 'تکراری نیست.' : Persian::digits($duplicateTitle).' صفحه دیگر همین عنوان را دارد.');

        $points = 0;
        foreach ($checks as $check) {
            $points += match ($check['status']) {
                'ok' => 1,
                'warning' => 0.5,
                default => 0,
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

<?php

namespace Database\Seeders;

use App\Models\AnnouncementMessage;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Homepage structure and static copy.
 *
 * Section keys mirror the homepage spec (A–I). Copy is neutral storefront
 * wording: no guarantees, certifications, delivery promises or claims that
 * were not verified against the brand's public profile.
 *
 * Rows are idempotent (updateOrCreate on a stable key) so re-seeding refreshes
 * copy without duplicating.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAnnouncements();
        $this->seedBanners();
        $this->seedSections();
        $this->seedPages();
    }

    private function seedAnnouncements(): void
    {
        $messages = [
            ['text' => 'ارسال به سراسر کشور', 'position' => 0],
            ['text' => 'مشاوره رایگان انتخاب فریم', 'position' => 1],
            ['text' => 'پرداخت امن آنلاین', 'position' => 2],
        ];

        foreach ($messages as $message) {
            AnnouncementMessage::updateOrCreate(
                ['text' => $message['text']],
                [
                    'position' => $message['position'],
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedBanners(): void
    {
        // Hero: no invented slogan beyond the verified bio line.
        Banner::updateOrCreate(
            ['key' => 'hero'],
            [
                'title' => 'انتخابی برای خاص‌پسندها',
                'subtitle' => 'عینک طبی و آفتابی',
                'body' => null,
                'image' => null,
                'link' => route('catalog.index'),
                'cta_label' => 'مشاهده مجموعه',
                'type' => 'editorial',
                'position' => 0,
                'is_active' => true,
            ],
        );

        Banner::updateOrCreate(
            ['key' => 'editorial_sunglasses'],
            [
                'title' => 'عینک آفتابی',
                'subtitle' => null,
                'body' => null,
                'link' => route('catalog.index', ['category' => 'sunglasses']),
                'cta_label' => 'دیدن',
                'type' => 'image',
                'position' => 1,
                'is_active' => true,
            ],
        );

        Banner::updateOrCreate(
            ['key' => 'editorial_optical'],
            [
                'title' => 'عینک طبی',
                'subtitle' => null,
                'body' => null,
                'link' => route('catalog.index', ['category' => 'optical']),
                'cta_label' => 'دیدن',
                'type' => 'image',
                'position' => 2,
                'is_active' => true,
            ],
        );
    }

    private function seedSections(): void
    {
        /** @var array<string, array{position: int, title: ?string, subtitle: ?string, config?: array}> $sections */
        $sections = [
            'featured_categories' => [
                'position' => 2,
                'title' => 'دسته‌بندی‌ها',
                'subtitle' => null,
                'config' => ['limit' => 6, 'source' => 'featured'],
            ],
            'featured_products' => [
                'position' => 3,
                'title' => 'انتخاب‌های ویژه',
                'subtitle' => null,
                'config' => ['limit' => 8, 'source' => 'featured'],
            ],
            'editorial_blocks' => [
                'position' => 4,
                'title' => 'از ویترین',
                'subtitle' => null,
                'config' => ['limit' => 2],
            ],
            'trust' => [
                'position' => 5,
                'title' => 'چرا ما',
                'subtitle' => null,
                // Only service facts stated by the shop itself.
                'body' => null,
                'config' => [
                    'items' => [
                        ['icon' => 'truck', 'title' => 'ارسال به سراسر کشور', 'text' => 'سفارش‌ها به تمام نقاط ایران ارسال می‌شوند.'],
                        ['icon' => 'glasses', 'title' => 'مشاوره انتخاب فریم', 'text' => 'کمک در انتخاب فریم مناسب صورت شما.'],
                        ['icon' => 'shield-check', 'title' => 'پرداخت امن', 'text' => 'پرداخت از طریق درگاه بانکی معتبر.'],
                    ],
                ],
            ],
            'instagram' => [
                'position' => 6,
                'title' => 'اینستاگرام',
                'subtitle' => '@ak._optic',
                'config' => ['limit' => 6],
            ],
            'newsletter' => [
                'position' => 7,
                'title' => 'خبرنامه',
                'subtitle' => 'از تازه‌ها باخبر شوید',
                'config' => [],
            ],
        ];

        foreach ($sections as $key => $definition) {
            HomepageSection::updateOrCreate(
                ['key' => $key],
                [
                    'title' => $definition['title'] ?? null,
                    'subtitle' => $definition['subtitle'] ?? null,
                    'body' => $definition['body'] ?? null,
                    'link' => null,
                    'cta_label' => null,
                    'image' => null,
                    'config' => $definition['config'] ?? [],
                    'position' => $definition['position'],
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedPages(): void
    {
        $pages = [
            [
                'title' => 'درباره ما',
                'slug' => 'about',
                'body' => 'ای‌کی اوپتیک، فروشگاه عینک طبی و آفتابی در شاهرود است. '
                    .'انتخابی برای خاص‌پسندها.',
            ],
            [
                'title' => 'حریم خصوصی',
                'slug' => 'privacy',
                'body' => 'این صفحه توسط مدیر فروشگاه تکمیل می‌شود.',
            ],
            [
                'title' => 'شرایط بازگشت',
                'slug' => 'returns',
                'body' => 'این صفحه توسط مدیر فروشگاه تکمیل می‌شود.',
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'body' => $page['body'],
                    'is_published' => true,
                ],
            );
        }

        $faqs = [
            ['question' => 'ارسال به چه شهرهایی انجام می‌شود؟', 'answer' => 'ارسال به سراسر کشور انجام می‌شود.'],
            ['question' => 'امکان مشاوره برای انتخاب فریم وجود دارد؟', 'answer' => 'بله، مشاوره انتخاب فریم ارائه می‌شود.'],
            ['question' => 'روش‌های پرداخت کدامند؟', 'answer' => 'پرداخت از طریق درگاه آنلاین بانکی انجام می‌شود.'],
        ];

        foreach ($faqs as $index => $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question']],
                [
                    'answer' => $faq['answer'],
                    'position' => $index,
                    'is_active' => true,
                ],
            );
        }
    }
}

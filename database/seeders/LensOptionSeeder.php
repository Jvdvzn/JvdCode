<?php

namespace Database\Seeders;

use App\Enums\LensOptionCategory;
use App\Models\LensOption;
use Illuminate\Database\Seeder;

/**
 * Starter prescription-lens catalogue.
 *
 * Prices are per pair in Toman and are deliberately editable: they are demo
 * figures that a real shop replaces with its own lens price list. Rows are
 * matched by slug, so running the seeder again updates rather than duplicates.
 */
class LensOptionSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            /* ----------------------------------------------------------
               Lens types
               ---------------------------------------------------------- */
            [
                'category' => LensOptionCategory::Type,
                'slug' => 'single-vision',
                'name' => 'عدسی تک‌بین (Single Vision)',
                'description' => 'برای دید نزدیک، دور یا مطالعه؛ رایج‌ترین انتخاب برای نسخه‌های ساده.',
                'price' => 450_000,
                'requires_prescription' => true,
                'requires_add' => false,
                'position' => 1,
            ],
            [
                'category' => LensOptionCategory::Type,
                'slug' => 'bifocal',
                'name' => 'عدسی دوفوکال (Bifocal)',
                'description' => 'دو ناحیه دید برای دور و نزدیک با خط جداکننده؛ مناسب نسخه‌های دارای ADD.',
                'price' => 780_000,
                'requires_prescription' => true,
                'requires_add' => true,
                'position' => 2,
            ],
            [
                'category' => LensOptionCategory::Type,
                'slug' => 'progressive',
                'name' => 'عدسی پروگرسیو (Progressive)',
                'description' => 'دید پیوسته از دور تا نزدیک بدون خط جداکننده؛ طبیعی‌ترین تجربه چندفوکال.',
                'price' => 1_850_000,
                'requires_prescription' => true,
                'requires_add' => true,
                'position' => 3,
            ],
            [
                'category' => LensOptionCategory::Type,
                'slug' => 'blue-light',
                'name' => 'عدسی محافظ نور آبی (Blue Light)',
                'description' => 'کاهش نور آبی صفحه‌نمایش و خستگی چشم؛ با نسخه یا بدون نسخه قابل سفارش است.',
                'price' => 650_000,
                'requires_prescription' => false,
                'requires_add' => false,
                'position' => 4,
            ],
            [
                'category' => LensOptionCategory::Type,
                'slug' => 'photochromic',
                'name' => 'عدسی فتوکرومیک (Photochromic)',
                'description' => 'تیره شدن خودکار در نور آفتاب و روشن شدن در فضای بسته؛ مناسب استفاده روزمره.',
                'price' => 1_200_000,
                'requires_prescription' => false,
                'requires_add' => false,
                'position' => 5,
            ],

            /* ----------------------------------------------------------
               Materials
               ---------------------------------------------------------- */
            [
                'category' => LensOptionCategory::Material,
                'slug' => 'standard-156',
                'name' => 'عدسی استاندارد ۱٫۵۶',
                'description' => 'مناسب نمره‌های پایین؛ اقتصادی و سبک.',
                'price' => 0,
                'position' => 1,
            ],
            [
                'category' => LensOptionCategory::Material,
                'slug' => 'thin-161',
                'name' => 'عدسی نازک ۱٫۶۱',
                'description' => 'نازک‌تر و سبک‌تر از استاندارد؛ مناسب نمره‌های متوسط.',
                'price' => 180_000,
                'position' => 2,
            ],
            [
                'category' => LensOptionCategory::Material,
                'slug' => 'polycarbonate-159',
                'name' => 'عدسی پلی‌کربنات ۱٫۵۹',
                'description' => 'مقاوم در برابر ضربه؛ انتخاب مناسب کودکان و فعالیت روزمره.',
                'price' => 260_000,
                'position' => 3,
            ],
            [
                'category' => LensOptionCategory::Material,
                'slug' => 'high-index-167',
                'name' => 'عدسی فوق نازک ۱٫۶۷',
                'description' => 'نازک‌ترین گزینه برای نمره‌های بالا و فریم‌های ظریف.',
                'price' => 420_000,
                'position' => 4,
            ],

            /* ----------------------------------------------------------
               Coatings
               ---------------------------------------------------------- */
            [
                'category' => LensOptionCategory::Coating,
                'slug' => 'anti-reflective',
                'name' => 'پوشش ضدانعکاس (AR)',
                'description' => 'کاهش بازتاب نور و شفافیت بیشتر در رانندگی شب.',
                'price' => 120_000,
                'position' => 1,
            ],
            [
                'category' => LensOptionCategory::Coating,
                'slug' => 'scratch-resistant',
                'name' => 'پوشش مقاوم در برابر خش',
                'description' => 'افزایش دوام سطح عدسی در استفاده روزمره.',
                'price' => 90_000,
                'position' => 2,
            ],
            [
                'category' => LensOptionCategory::Coating,
                'slug' => 'hydrophobic',
                'name' => 'پوشش آب‌گریز و ضدچربی',
                'description' => 'تمیز ماندن عدسی و پاک‌کردن آسان‌تر اثر انگشت.',
                'price' => 110_000,
                'position' => 3,
            ],
            [
                'category' => LensOptionCategory::Coating,
                'slug' => 'uv400',
                'name' => 'فیلتر UV400',
                'description' => 'محافظت کامل در برابر پرتوهای فرابنفش خورشید.',
                'price' => 80_000,
                'position' => 4,
            ],
            [
                'category' => LensOptionCategory::Coating,
                'slug' => 'tinted',
                'name' => 'رنگ‌آمیزی عدسی',
                'description' => 'تیرگی ملایم برای کاهش خیرگی در فضای باز.',
                'price' => 150_000,
                'position' => 5,
            ],
        ];

        foreach ($options as $option) {
            LensOption::updateOrCreate(
                ['slug' => $option['slug']],
                $option + ['is_active' => true],
            );
        }
    }
}

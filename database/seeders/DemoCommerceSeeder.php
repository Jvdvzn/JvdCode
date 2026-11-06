<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * ⚠ LOCAL-DEMO DATA ONLY.
 *
 * Fictional customers, orders, reviews and coupons used to exercise the
 * dashboard charts, order flows and moderation screens. Never run this in
 * production — DatabaseSeeder already gates it to local/testing.
 *
 * Reviews are marked as sample content and are not attributed to real people.
 */
class DemoCommerceSeeder extends Seeder
{
    public function run(): void
    {
        $customers = $this->seedCustomers();
        $products = Product::query()->where('is_active', true)->limit(12)->get();

        if ($products->isEmpty()) {
            return;
        }

        $this->seedCoupons();
        $this->seedOrders($customers, $products);
        $this->seedReviews($customers, $products);
    }

    /** @return Collection<int, User> */
    private function seedCustomers()
    {
        $customers = collect();

        for ($i = 1; $i <= 6; $i++) {
            $customers->push(User::firstOrCreate(
                ['email' => "customer{$i}@akoptic.test"],
                [
                    'name' => "مشتری نمونه {$i}",
                    'phone' => '0912'.str_pad((string) $i, 9, '0', STR_PAD_LEFT),
                    'role' => UserRole::Customer,
                    'password' => bcrypt('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            ));
        }

        return $customers;
    }

    private function seedCoupons(): void
    {
        Coupon::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'description' => 'کد نمونه خوش‌آمدگویی — فقط در محیط توسعه',
                'type' => CouponType::Percentage,
                'value' => 10,
                'min_order_amount' => 2_000_000,
                'max_discount_amount' => 1_000_000,
                'usage_limit' => 100,
                'per_user_limit' => 1,
                'starts_at' => now()->subMonth(),
                'ends_at' => now()->addMonths(3),
                'is_active' => true,
            ],
        );

        Coupon::firstOrCreate(
            ['code' => 'FLAT200'],
            [
                'description' => 'تخفیف ثابت نمونه — فقط در محیط توسعه',
                'type' => CouponType::Fixed,
                'value' => 200_000,
                'min_order_amount' => 3_000_000,
                'max_discount_amount' => null,
                'usage_limit' => 50,
                'per_user_limit' => 2,
                'starts_at' => now()->subMonth(),
                'ends_at' => now()->addMonths(2),
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  Collection<int, User>  $customers
     * @param  Collection<int, Product>  $products
     */
    private function seedOrders($customers, $products): void
    {
        if (Order::count() > 0) {
            return;
        }

        $states = [
            ['state' => 'delivered', 'days' => 21],
            ['state' => 'delivered', 'days' => 14],
            ['state' => 'shipped', 'days' => 6],
            ['state' => 'paid', 'days' => 3],
            ['state' => 'paid', 'days' => 2],
            ['state' => 'default', 'days' => 1],
            ['state' => 'cancelled', 'days' => 9],
        ];

        foreach ($states as $index => $definition) {
            $customer = $customers[$index % $customers->count()];
            $product = $products[$index % $products->count()];

            $factory = Order::factory()->for($customer);

            $factory = match ($definition['state']) {
                'delivered' => $factory->delivered(),
                'shipped' => $factory->shipped(),
                'paid' => $factory->paid(),
                'cancelled' => $factory->cancelled(),
                default => $factory->guest(),
            };

            $order = $factory->create([
                'email' => $customer->email,
                'phone' => $customer->phone,
                'created_at' => now()->subDays($definition['days']),
            ]);

            $unitPrice = $product->price;
            $quantity = 1;

            $order->items()->create([
                'product_id' => $product->id,
                'variant_id' => $product->activeVariants()->first()?->id,
                'product_name' => $product->name,
                'variant_name' => $product->activeVariants()->first()?->name,
                'sku' => $product->sku,
                'image' => $product->thumbnailUrl(),
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $unitPrice * $quantity,
            ]);

            $order->addresses()->create([
                'type' => 'shipping',
                'first_name' => $customer->name,
                'last_name' => null,
                'phone' => $customer->phone,
                'province' => 'سمنان',
                'city' => 'شاهرود',
                'postal_code' => null,
                'address' => 'آدرس نمونه برای نمایش در پنل مدیریت',
            ]);

            $order->statusHistory()->create([
                'from_status' => null,
                'to_status' => $order->status->value,
                'note' => 'داده نمونه',
                'user_id' => null,
            ]);

            if ($order->isPaid()) {
                $order->payments()->create([
                    'provider' => 'fake',
                    'status' => PaymentStatus::Paid,
                    'amount' => $order->grand_total,
                    'currency' => 'IRT',
                    'authority' => 'FAKEDEMO'.$order->number,
                    'ref_id' => (string) (900000000 + $order->id),
                    'paid_at' => $order->paid_at,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $customers
     * @param  Collection<int, Product>  $products
     */
    private function seedReviews($customers, $products): void
    {
        if (ProductReview::count() > 0) {
            return;
        }

        $samples = [
            ['rating' => 5, 'status' => ReviewStatus::Approved, 'title' => 'نمونه نظر تأییدشده'],
            ['rating' => 4, 'status' => ReviewStatus::Approved, 'title' => 'نمونه نظر دوم'],
            ['rating' => 3, 'status' => ReviewStatus::Pending, 'title' => 'نمونه نظر در انتظار بررسی'],
            ['rating' => 2, 'status' => ReviewStatus::Rejected, 'title' => 'نمونه نظر ردشده'],
        ];

        foreach ($samples as $index => $sample) {
            $customer = $customers[$index % $customers->count()];
            $product = $products[$index % $products->count()];

            ProductReview::create([
                'product_id' => $product->id,
                'user_id' => $customer->id,
                'rating' => $sample['rating'],
                'title' => $sample['title'],
                'body' => 'این یک ردیف داده نمونه برای نمایش صفحه نظرات است.',
                'status' => $sample['status'],
            ]);
        }
    }
}

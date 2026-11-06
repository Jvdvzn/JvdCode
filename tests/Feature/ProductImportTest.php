<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(UserRole::SuperAdmin)->create();
        $this->category = Category::factory()->create(['name' => 'عینک طبی', 'slug' => 'optical']);
    }

    private function csv(array $rows): UploadedFile
    {
        $lines = ['name,sku,price,stock,category,brand,gender,short_description,is_active'];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return UploadedFile::fake()->createWithContent('products.csv', implode("\n", $lines)."\n");
    }

    public function test_the_template_downloads_as_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.import.template'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }

    public function test_a_valid_file_creates_products(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => $this->csv([
                    ['عینک اول', 'IMP-1', '1500000', '8', 'optical', '', 'unisex', 'توضیح', '1'],
                    ['عینک دوم', 'IMP-2', '2000000', '4', 'عینک طبی', '', 'women', '', '0'],
                ]),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Product::query()->count());

        $first = Product::where('sku', 'IMP-1')->first();
        $this->assertSame('عینک اول', $first->name);
        $this->assertSame(1_500_000, (int) $first->price);
        $this->assertSame(8, (int) $first->stock);
        $this->assertTrue($first->is_active);

        $second = Product::where('sku', 'IMP-2')->first();
        $this->assertFalse($second->is_active);
    }

    public function test_persian_digits_and_separators_in_numbers_are_accepted(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => $this->csv([
                    ['عینک فارسی', 'IMP-P', '۲٬۵۰۰٬۰۰۰', '۳', 'optical', '', 'unisex', '', '1'],
                ]),
            ]);

        $product = Product::where('sku', 'IMP-P')->first();

        $this->assertNotNull($product);
        $this->assertSame(2_500_000, (int) $product->price);
        $this->assertSame(3, (int) $product->stock);
    }

    public function test_a_duplicate_sku_is_reported_and_skipped(): void
    {
        Product::factory()->create(['sku' => 'IMP-DUP', 'category_id' => $this->category->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => $this->csv([
                    ['عینک تکراری', 'IMP-DUP', '1000000', '2', 'optical', '', 'unisex', '', '1'],
                    ['عینک سالم', 'IMP-OK', '1000000', '2', 'optical', '', 'unisex', '', '1'],
                ]),
            ])
            ->assertSessionHasErrors('import');

        $this->assertNull(Product::where('name', 'عینک تکراری')->first());
        $this->assertNotNull(Product::where('sku', 'IMP-OK')->first());
    }

    public function test_an_unknown_category_is_reported_and_skipped(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => $this->csv([
                    ['عینک بی‌دسته', 'IMP-NOCAT', '1000000', '2', 'دسته ناموجود', '', 'unisex', '', '1'],
                ]),
            ])
            ->assertSessionHasErrors('import');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_a_negative_price_row_is_skipped(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => $this->csv([
                    ['عینک منفی', 'IMP-NEG', '-5', '2', 'optical', '', 'unisex', '', '1'],
                ]),
            ])
            ->assertSessionHasErrors('import');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_a_file_without_the_required_columns_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('broken.csv', "foo,bar\n1,2\n");

        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), ['file' => $file])
            ->assertSessionHasErrors('import');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_a_non_csv_upload_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.import'), [
                'file' => UploadedFile::fake()->image('photo.jpg'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_a_content_editor_cannot_import_products(): void
    {
        $this->actingAs(User::factory()->role(UserRole::ContentEditor)->create())
            ->post(route('admin.products.import'), ['file' => $this->csv([])])
            ->assertForbidden();
    }

    public function test_a_customer_cannot_reach_the_import(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.import'), ['file' => $this->csv([])])
            ->assertForbidden();
    }
}

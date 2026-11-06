<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function staff(UserRole $role = UserRole::Admin): User
    {
        return User::factory()->role($role)->create();
    }

    public function test_a_guest_is_sent_to_the_login_screen(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_customer_cannot_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_a_disabled_staff_member_is_locked_out(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->inactive()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect();
    }

    public function test_every_staff_role_can_open_the_dashboard(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Admin, UserRole::ProductManager, UserRole::OrderManager, UserRole::ContentEditor] as $role) {
            $this->actingAs($this->staff($role))
                ->get(route('admin.dashboard'))
                ->assertOk();
        }
    }

    public function test_a_content_editor_cannot_create_a_product(): void
    {
        $this->actingAs($this->staff(UserRole::ContentEditor))
            ->get(route('admin.products.create'))
            ->assertForbidden();
    }

    public function test_a_product_manager_can_create_a_product(): void
    {
        $this->actingAs($this->staff(UserRole::ProductManager))
            ->get(route('admin.products.create'))
            ->assertOk();
    }

    public function test_only_an_admin_can_change_the_store_settings(): void
    {
        $this->actingAs($this->staff(UserRole::Admin))
            ->put(route('admin.settings.update'), ['store_name' => 'AK Optic'])
            ->assertRedirect();

        $this->actingAs($this->staff(UserRole::ProductManager))
            ->put(route('admin.settings.update'), ['store_name' => 'Hacked'])
            ->assertForbidden();
    }

    public function test_only_a_super_admin_can_change_a_staff_role(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->staff(UserRole::Admin))
            ->patch(route('admin.users.update', $target), ['role' => 'admin'])
            ->assertForbidden();

        $this->actingAs($this->staff(UserRole::SuperAdmin))
            ->patch(route('admin.users.update', $target), ['role' => 'content_editor'])
            ->assertRedirect();

        $this->assertSame(UserRole::ContentEditor, $target->fresh()->role);
    }

    public function test_a_customer_cannot_delete_a_product_through_the_admin_route(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.products.destroy', $product->id))
            ->assertForbidden();

        $this->assertModelExists($product);
    }

    public function test_a_content_editor_cannot_delete_a_product(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->actingAs($this->staff(UserRole::ContentEditor))
            ->delete(route('admin.products.destroy', $product->id))
            ->assertForbidden();
    }

    public function test_a_product_manager_cannot_delete_a_product(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->actingAs($this->staff(UserRole::ProductManager))
            ->delete(route('admin.products.destroy', $product->id))
            ->assertForbidden();

        $this->assertNotSoftDeleted($product);
    }

    public function test_an_admin_can_soft_delete_a_product(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->actingAs($this->staff(UserRole::Admin))
            ->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted($product);
    }

    public function test_staff_pages_render_for_an_admin(): void
    {
        $this->actingAs($this->staff(UserRole::SuperAdmin));

        foreach ([
            'admin.dashboard',
            'admin.products.index',
            'admin.categories.index',
            'admin.brands.index',
            'admin.orders.index',
            'admin.customers.index',
            'admin.inventory.index',
            'admin.coupons.index',
            'admin.reviews.index',
            'admin.content.index',
            'admin.settings.index',
            'admin.users.index',
            'admin.activity.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}

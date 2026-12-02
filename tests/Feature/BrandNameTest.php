<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandNameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        StoreSetting::set('store_name', 'AK_optic');
        StoreSetting::set('store_name_fa', 'AK_optic');
    }

    public function test_the_storefront_displays_the_official_brand_name(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('AK_optic');
        $response->assertDontSee('AK Optic');
        $response->assertDontSee('Ak Optic');
        $response->assertDontSee('AK OPTIC');
    }

    public function test_metadata_and_structured_data_use_the_official_brand_name(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('<meta property="og:site_name" content="AK_optic">', false);
        $response->assertSee('"name": "AK_optic"', false);
    }

    public function test_auth_pages_use_the_official_brand_name(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('AK_optic');
        $this->get(route('register'))->assertOk()->assertSee('AK_optic');
    }

    public function test_error_pages_use_the_official_brand_name(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('AK_optic');
    }

    public function test_the_admin_panel_uses_the_official_brand_name(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SuperAdmin)->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('AK_optic');
    }

    public function test_the_brand_is_managed_from_store_settings(): void
    {
        StoreSetting::set('store_name', 'AK_optic');

        $this->get(route('home'))->assertSee('AK_optic');

        StoreSetting::set('store_name', 'AK_optic');

        $this->assertSame('AK_optic', StoreSetting::get('store_name'));
    }
}

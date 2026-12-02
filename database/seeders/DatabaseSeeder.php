<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(StoreSettingsSeeder::class);
        $this->call(ContentSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(LensOptionSeeder::class);

        // Demo-only rows: skipped in production so no fictional orders or
        // reviews ever exist in a live database.
        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoCommerceSeeder::class);
            $this->seedLocalAdmin();
        }

        $this->call(BlogSeeder::class);
    }

    /**
     * A local-only admin so the dashboard can be reached without exposing a
     * credential in the repository. Production must use `php artisan ak:admin`.
     */
    private function seedLocalAdmin(): void
    {
        if (User::where('email', 'admin@akoptic.test')->exists()) {
            return;
        }

        User::create([
            'name' => 'مدیر فروشگاه',
            'email' => 'admin@akoptic.test',
            'phone' => '09120000000',
            'role' => UserRole::SuperAdmin,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer identity and address book.
 *
 * Roles are stored directly on the user because the application has a small,
 * fixed set of them (super_admin, admin, product_manager, order_manager,
 * content_editor, customer). Authorisation decisions live in policies, which
 * read this column — there is no dynamic permission matrix to administer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('role', 30)->default('customer')->after('password');
            $table->string('avatar')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->nullable();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('phone', 20);
            $table->string('province');
            $table->string('city');
            $table->string('postal_code', 10)->nullable();
            $table->string('address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'role', 'avatar', 'is_active', 'last_login_at', 'deleted_at',
            ]);
        });
    }
};

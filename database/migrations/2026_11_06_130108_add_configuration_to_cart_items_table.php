<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lens configuration stored on a cart line.
 *
 * A configured line is still one purchasable product: the frame plus the lens
 * package. configuration_hash keeps two lines of the same frame apart when the
 * customer picks different lenses or prescriptions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('lens_type_id')->nullable()->after('variant_id')
                ->constrained('lens_options')->nullOnDelete();
            $table->foreignId('lens_material_id')->nullable()->after('lens_type_id')
                ->constrained('lens_options')->nullOnDelete();
            $table->json('lens_coatings')->nullable()->after('lens_material_id');
            $table->json('prescription_data')->nullable()->after('lens_coatings');
            $table->foreignId('prescription_id')->nullable()->after('prescription_data')
                ->constrained('prescriptions')->nullOnDelete();
            $table->json('configuration')->nullable()->after('prescription_id');
            $table->string('configuration_hash', 64)->default('')->after('configuration');
        });

        // The original composite unique index is also the only index whose
        // leftmost column supports the cart_items.cart_id foreign key.
        // Create a dedicated index first so MySQL can safely drop that unique index.
        Schema::table('cart_items', function (Blueprint $table) {
            $table->index('cart_id', 'cart_items_cart_id_index');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_unique_line');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(
                ['cart_id', 'product_id', 'variant_id', 'configuration_hash'],
                'cart_items_config_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_config_unique');
            $table->unique(['cart_id', 'product_id', 'variant_id'], 'cart_items_unique_line');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropIndex('cart_items_cart_id_index');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prescription_id');
            $table->dropConstrainedForeignId('lens_material_id');
            $table->dropConstrainedForeignId('lens_type_id');
            $table->dropColumn([
                'lens_coatings',
                'prescription_data',
                'configuration',
                'configuration_hash',
            ]);
        });
    }
};

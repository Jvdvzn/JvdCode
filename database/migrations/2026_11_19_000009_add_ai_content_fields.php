<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra factual fields used by AI answer engines and structured data:
 * frame colour/size and an explicit usage recommendation for products, a
 * buying guide and characteristics for categories, and references for
 * articles. All columns are nullable so existing rows and admin workflows
 * keep working unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('frame_color', 40)->nullable()->after('frame_material');
            $table->string('frame_size', 40)->nullable()->after('frame_color');
            $table->text('usage_notes')->nullable()->after('lens_type');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->longText('buying_guide')->nullable()->after('description');
            $table->json('characteristics')->nullable()->after('buying_guide');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->json('references')->nullable()->after('sections');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('references');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['buying_guide', 'characteristics']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['frame_color', 'frame_size', 'usage_notes']);
        });
    }
};

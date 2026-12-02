<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-page SEO overrides managed from the dashboard.
 *
 * A row only exists when an administrator overrides the computed defaults, so
 * deleting a row restores the page's automatic metadata. `key` is a stable
 * identifier such as `home`, `catalog`, `product:12`, `page:3`,
 * `blog.index`, `blog.category:2` or `blog.article:7`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_entries', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('canonical')->nullable();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('twitter_card', 30)->default('summary_large_image');
            $table->string('schema_type', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_entries');
    }
};

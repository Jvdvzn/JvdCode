<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FAQs were tied to CMS pages only. AI answer engines need genuine FAQs on
 * products, categories and articles too, so the table becomes polymorphic.
 * `page_id` is kept for backwards compatibility and existing rows are
 * backfilled into the polymorphic columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->string('faqable_type')->nullable()->after('page_id');
            $table->unsignedBigInteger('faqable_id')->nullable()->after('faqable_type');

            $table->index(['faqable_type', 'faqable_id']);
        });

        DB::table('faqs')
            ->whereNotNull('page_id')
            ->update([
                'faqable_type' => 'App\\Models\\Page',
                'faqable_id' => DB::raw('page_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropIndex(['faqable_type', 'faqable_id']);
            $table->dropColumn(['faqable_type', 'faqable_id']);
        });
    }
};

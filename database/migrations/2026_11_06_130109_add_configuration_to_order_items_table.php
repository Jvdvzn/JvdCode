<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable frame + lens + prescription snapshot captured at checkout.
 *
 * Order pages and the staff dashboard render this JSON rather than the live
 * catalogue, so a historical order never changes when a lens price is edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('configuration')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('configuration');
        });
    }
};

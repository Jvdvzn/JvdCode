<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional prescription-lens catalogue and saved customer prescriptions.
 *
 * Every lens choice is priced as an integer number of Toman, exactly like the
 * product catalogue. A prescription belongs to a customer when they are signed
 * in; guest uploads are kept with a null user so the order snapshot can still
 * reference the uploaded file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lens_options', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20);
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->boolean('requires_prescription')->default(false);
            $table->boolean('requires_add')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['category', 'is_active', 'position']);
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->boolean('is_default')->default(false);

            // Right eye (OD) and left eye (OS). Values are dioptres and may be
            // negative, hence a signed decimal rather than an unsigned integer.
            $table->decimal('od_sph', 5, 2)->nullable();
            $table->decimal('od_cyl', 5, 2)->nullable();
            $table->unsignedSmallInteger('od_axis')->nullable();
            $table->decimal('os_sph', 5, 2)->nullable();
            $table->decimal('os_cyl', 5, 2)->nullable();
            $table->unsignedSmallInteger('os_axis')->nullable();

            $table->decimal('addition', 4, 2)->nullable();
            $table->decimal('pd', 4, 1)->nullable();
            $table->text('notes')->nullable();

            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->string('source', 20)->default('configurator');

            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('lens_options');
    }
};

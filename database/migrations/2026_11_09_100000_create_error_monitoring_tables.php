<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('fingerprint', 64);
            $table->string('source', 20)->default('server'); // server|http|javascript|auth|payment|checkout
            $table->string('severity', 20)->default('error');
            $table->string('status', 20)->default('open');
            $table->string('exception_class')->nullable();
            $table->text('message');
            $table->string('file')->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->longText('trace')->nullable();
            $table->string('module', 60)->default('application');
            $table->string('url', 2048)->nullable();
            $table->string('method', 10)->nullable();
            $table->string('route', 190)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('browser', 120)->nullable();
            $table->string('platform', 120)->nullable();
            $table->json('request_context')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fingerprint', 'created_at']);
            $table->index(['severity', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('error_event_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('error_event_id')->constrained('error_events')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // Laravel's database notification channel. The project did not use it
        // before, so the standard table is created here alongside the monitor.
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('error_event_notes');
        Schema::dropIfExists('error_events');
        Schema::dropIfExists('notifications');
    }
};

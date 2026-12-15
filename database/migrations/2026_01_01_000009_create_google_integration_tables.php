<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_integrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('google_email', 255)->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('calendar_id', 150)->default('primary');
            $table->string('drive_folder_id', 150)->nullable();
            $table->string('drive_folder_name', 120)->default('Finanzas Personales Backups');
            $table->boolean('is_connected')->default(false);
            $table->timestamps();
        });

        Schema::create('planned_expense_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('title', 160);
            $table->string('event_type', 25)->default('festivity');
            $table->decimal('estimated_amount', 15, 2);
            $table->char('currency', 3)->default('COP');
            $table->date('event_date');
            $table->unsignedTinyInteger('reminder_days_before')->default(3);
            $table->string('google_event_id', 180)->nullable();
            $table->string('google_event_link', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'event_date']);
        });

        Schema::create('drive_backups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('file_name', 180);
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->unsignedInteger('transactions_count')->default(0);
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('google_file_id', 180)->nullable();
            $table->string('google_web_view_link', 500)->nullable();
            $table->string('status', 20)->default('completed');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_backups');
        Schema::dropIfExists('planned_expense_events');
        Schema::dropIfExists('google_integrations');
    }
};

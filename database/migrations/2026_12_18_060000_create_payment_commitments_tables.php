<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_commitments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('creditor', 120)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('COP');
            $table->string('schedule_type', 20)->default('monthly');
            $table->unsignedSmallInteger('custom_interval_days')->nullable();
            $table->date('next_due_date');
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('remind_days_before')->default(3);
            $table->boolean('auto_pay')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamp('last_paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'next_due_date'], 'idx_commitments_user_status_due');
        });

        Schema::create('payment_commitment_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_commitment_id')->constrained('payment_commitments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('COP');
            $table->date('scheduled_for');
            $table->timestamp('paid_at');
            $table->string('execution_mode', 20)->default('manual');
            $table->string('status', 20)->default('paid');
            $table->decimal('account_balance_before', 15, 2)->nullable();
            $table->decimal('account_balance_after', 15, 2)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'paid_at'], 'idx_commitment_logs_user_paid');
            $table->index(['payment_commitment_id', 'scheduled_for'], 'idx_commitment_logs_sched');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_commitment_logs');
        Schema::dropIfExists('payment_commitments');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('COP');
            $table->decimal('exchange_rate', 12, 6)->default(1);
            $table->date('transaction_date');
            $table->string('description', 255);
            $table->text('notes')->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'transaction_date']);
            $table->index(['user_id', 'type', 'transaction_date']);
            $table->index(['user_id', 'account_id', 'transaction_date']);
            $table->index(['user_id', 'category_id']);
            $table->index('destination_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

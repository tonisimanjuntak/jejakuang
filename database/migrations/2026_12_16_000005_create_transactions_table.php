<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
                $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
                $table->enum('type', ['income', 'expense']);
                $table->decimal('amount', 15, 2);
                $table->date('transaction_date');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'transaction_date'], 'idx_user_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

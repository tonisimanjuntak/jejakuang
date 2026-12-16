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
        if (! Schema::hasTable('wallet_transfers')) {
            Schema::create('wallet_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('from_wallet_id')->constrained('wallets')->restrictOnDelete();
                $table->foreignId('to_wallet_id')->constrained('wallets')->restrictOnDelete();
                $table->decimal('amount', 15, 2);
                $table->date('transfer_date');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'transfer_date'], 'idx_transfer_user_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transfers');
    }
};

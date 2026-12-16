<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function create(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $wallet = Wallet::where('id', $data['wallet_id'])
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->adjustWalletBalance($wallet, $data['type'], (float) $data['amount']);

            return Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'category_id' => $data['category_id'],
                'type' => $data['type'],
                'amount' => $data['amount'],
                'transaction_date' => $data['transaction_date'],
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            $oldWalletId = (int) $transaction->wallet_id;
            $newWalletId = (int) $data['wallet_id'];

            $walletIds = array_unique([$oldWalletId, $newWalletId]);
            sort($walletIds);

            $wallets = Wallet::where('user_id', $transaction->user_id)
                ->whereIn('id', $walletIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldWallet = $wallets->get($oldWalletId);
            $newWallet = $wallets->get($newWalletId);

            // Reverse old impact, then apply new impact
            $this->adjustWalletBalance($oldWallet, $transaction->type, (float) $transaction->amount, reverse: true);
            $this->adjustWalletBalance($newWallet, $data['type'], (float) $data['amount']);

            $transaction->update([
                'wallet_id' => $newWallet->id,
                'category_id' => $data['category_id'],
                'type' => $data['type'],
                'amount' => $data['amount'],
                'transaction_date' => $data['transaction_date'],
                'note' => $data['note'] ?? null,
            ]);

            return $transaction->fresh();
        });
    }

    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $wallet = Wallet::where('id', $transaction->wallet_id)
                ->where('user_id', $transaction->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->adjustWalletBalance($wallet, $transaction->type, (float) $transaction->amount, reverse: true);

            $transaction->delete();
        });
    }

    private function adjustWalletBalance(Wallet $wallet, string $type, float $amount, bool $reverse = false): void
    {
        $signedDelta = $type === Transaction::TYPE_INCOME ? $amount : -$amount;
        if ($reverse) {
            $signedDelta = -$signedDelta;
        }

        $wallet->balance = round((float) $wallet->balance + $signedDelta, 2);
        $wallet->save();
    }
}

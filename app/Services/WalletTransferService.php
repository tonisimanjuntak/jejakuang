<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletTransferService
{
    public function create(User $user, array $data): WalletTransfer
    {
        return DB::transaction(function () use ($user, $data) {
            $fromId = (int) $data['from_wallet_id'];
            $toId = (int) $data['to_wallet_id'];

            $ids = [$fromId, $toId];
            sort($ids);

            $wallets = Wallet::where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets->get($fromId);
            $toWallet = $wallets->get($toId);

            if (! $fromWallet || ! $toWallet) {
                abort(403);
            }

            $amount = round((float) $data['amount'], 2);

            if ((float) $fromWallet->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo dompet asal tidak mencukupi untuk melakukan transfer ini.',
                ]);
            }

            $fromWallet->balance = round((float) $fromWallet->balance - $amount, 2);
            $toWallet->balance = round((float) $toWallet->balance + $amount, 2);
            $fromWallet->save();
            $toWallet->save();

            return WalletTransfer::create([
                'user_id' => $user->id,
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amount,
                'transfer_date' => $data['transfer_date'],
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    public function delete(WalletTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            $ids = [(int) $transfer->from_wallet_id, (int) $transfer->to_wallet_id];
            sort($ids);

            $wallets = Wallet::where('user_id', $transfer->user_id)
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets->get($transfer->from_wallet_id);
            $toWallet = $wallets->get($transfer->to_wallet_id);

            $amount = round((float) $transfer->amount, 2);

            if ($fromWallet) {
                $fromWallet->balance = round((float) $fromWallet->balance + $amount, 2);
                $fromWallet->save();
            }

            if ($toWallet) {
                $toWallet->balance = round((float) $toWallet->balance - $amount, 2);
                $toWallet->save();
            }

            $transfer->delete();
        });
    }
}

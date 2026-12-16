<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WalletTransfer;

class WalletTransferPolicy
{
    public function delete(User $user, WalletTransfer $walletTransfer): bool
    {
        return $walletTransfer->user_id === $user->id;
    }
}

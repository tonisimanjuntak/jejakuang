<?php

namespace App\Http\Controllers;

use App\Models\WalletTransfer;
use App\Services\WalletTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WalletTransferController extends Controller
{
    public function __construct(private readonly WalletTransferService $transferService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $wallets = $user->wallets()->orderBy('name')->get();

        $transfers = $user->walletTransfers()
            ->with(['fromWallet', 'toWallet'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('transfers.index', compact('wallets', 'transfers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'from_wallet_id' => [
                'required',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'to_wallet_id' => [
                'required',
                'different:from_wallet_id',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'transfer_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'to_wallet_id.different' => 'Dompet tujuan harus berbeda dengan dompet asal.',
        ]);

        $this->transferService->create($user, $validated);

        return redirect()
            ->route('transfers.index')
            ->with('success', 'Transfer antar dompet berhasil dicatat.');
    }

    public function destroy(WalletTransfer $transfer): RedirectResponse
    {
        $this->authorize('delete', $transfer);

        $this->transferService->delete($transfer);

        return redirect()
            ->route('transfers.index')
            ->with('success', 'Riwayat transfer berhasil dihapus dan saldo dikembalikan.');
    }
}

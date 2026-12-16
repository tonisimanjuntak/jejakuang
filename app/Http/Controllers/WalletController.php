<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $wallets = $request->user()
            ->wallets()
            ->withCount('transactions')
            ->orderBy('name')
            ->get();

        $totalBalance = $wallets->sum('balance');

        return view('wallets.index', compact('wallets', 'totalBalance'));
    }

    public function create(): View
    {
        return view('wallets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'balance' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);

        $request->user()->wallets()->create($validated);

        return redirect()
            ->route('wallets.index')
            ->with('success', 'Dompet berhasil ditambahkan.');
    }

    public function edit(Wallet $wallet): View
    {
        $this->authorize('update', $wallet);

        return view('wallets.edit', compact('wallet'));
    }

    public function update(Request $request, Wallet $wallet): RedirectResponse
    {
        $this->authorize('update', $wallet);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'balance' => ['required', 'numeric', 'max:999999999999.99'],
        ]);

        $wallet->update($validated);

        return redirect()
            ->route('wallets.index')
            ->with('success', 'Data dompet berhasil diperbarui.');
    }

    public function destroy(Wallet $wallet): RedirectResponse
    {
        $this->authorize('delete', $wallet);

        $hasRelations = $wallet->transactions()->exists()
            || $wallet->outgoingTransfers()->exists()
            || $wallet->incomingTransfers()->exists();

        if ($hasRelations) {
            return redirect()
                ->route('wallets.index')
                ->with('error', 'Dompet tidak dapat dihapus karena masih memiliki riwayat transaksi atau transfer.');
        }

        $wallet->delete();

        return redirect()
            ->route('wallets.index')
            ->with('success', 'Dompet berhasil dihapus.');
    }
}

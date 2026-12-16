<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactionService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $type = $request->input('type', 'all');
        $walletId = $request->input('wallet_id');
        $categoryId = $request->input('category_id');
        $search = trim((string) $request->input('search', ''));

        $baseQuery = $user->transactions()
            ->forPeriod($month, $year)
            ->when(in_array($type, [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE], true), fn ($q) => $q->where('type', $type))
            ->when($walletId, fn ($q) => $q->where('wallet_id', $walletId))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where('note', 'like', "%{$search}%"));

        $totalIncome = (clone $baseQuery)->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $totalExpense = (clone $baseQuery)->where('type', Transaction::TYPE_EXPENSE)->sum('amount');
        $netCashflow = $totalIncome - $totalExpense;

        $transactions = (clone $baseQuery)
            ->with(['wallet', 'category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $wallets = $user->wallets()->orderBy('name')->get();
        $categories = Category::accessibleBy($user->id)->orderBy('name')->get();

        return view('transactions.index', compact(
            'transactions',
            'wallets',
            'categories',
            'month',
            'year',
            'type',
            'walletId',
            'categoryId',
            'search',
            'totalIncome',
            'totalExpense',
            'netCashflow'
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $wallets = $user->wallets()->orderBy('name')->get();
        $categories = Category::accessibleBy($user->id)->orderBy('name')->get();
        $defaultType = in_array($request->input('type'), [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE], true)
            ? $request->input('type')
            : Transaction::TYPE_EXPENSE;

        return view('transactions.create', compact('wallets', 'categories', 'defaultType'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTransaction($request);

        $this->transactionService->create($request->user(), $validated);

        return redirect()
            ->route('transactions.index', [
                'month' => date('n', strtotime($validated['transaction_date'])),
                'year' => date('Y', strtotime($validated['transaction_date'])),
            ])
            ->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        $user = $request->user();
        $wallets = $user->wallets()->orderBy('name')->get();
        $categories = Category::accessibleBy($user->id)->orderBy('name')->get();

        return view('transactions.edit', compact('transaction', 'wallets', 'categories'));
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $validated = $this->validateTransaction($request);

        $this->transactionService->update($transaction, $validated);

        return redirect()
            ->route('transactions.index', [
                'month' => date('n', strtotime($validated['transaction_date'])),
                'year' => date('Y', strtotime($validated['transaction_date'])),
            ])
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $this->transactionService->delete($transaction);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus dan saldo dompet telah disesuaikan.');
    }

    private function validateTransaction(Request $request): array
    {
        $userId = $request->user()->id;

        return $request->validate([
            'type' => ['required', Rule::in([Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])],
            'wallet_id' => [
                'required',
                Rule::exists('wallets', 'id')->where('user_id', $userId),
            ],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) use ($request, $userId) {
                    $query->where('type', $request->input('type'))
                        ->where(function ($subQuery) use ($userId) {
                            $subQuery->whereNull('user_id')->orWhere('user_id', $userId);
                        });
                }),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'transaction_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak sesuai dengan jenis transaksi.',
        ]);
    }
}

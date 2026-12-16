<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\FinancialReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reportService,
        private readonly BudgetService $budgetService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2000, min(2100, (int) $request->input('year', now()->year)));

        $summary = $this->reportService->getMonthlySummary($user, $month, $year);
        $wallets = $user->wallets()->orderBy('name')->get();
        $totalWalletBalance = round((float) $wallets->sum('balance'), 2);
        $budgetProgress = $this->budgetService->getMonthlyProgress($user, $month, $year);
        $trend = $this->reportService->getSixMonthTrend($user, $month, $year);
        $expenseBreakdown = $this->reportService->getCategoryBreakdown($user, $month, $year, Transaction::TYPE_EXPENSE);

        $recentTransactions = $user->transactions()
            ->with(['wallet', 'category'])
            ->forPeriod($month, $year)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard', compact(
            'month',
            'year',
            'summary',
            'wallets',
            'totalWalletBalance',
            'budgetProgress',
            'trend',
            'expenseBreakdown',
            'recentTransactions'
        ));
    }
}

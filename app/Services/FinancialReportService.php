<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FinancialReportService
{
    /**
     * Compute monthly income, expense, net cashflow, and saving rate for a user.
     *
     * @return array{
     *     totalIncome: float,
     *     totalExpense: float,
     *     netCashflow: float,
     *     savingRate: float,
     *     transactionCount: int
     * }
     */
    public function getMonthlySummary(User $user, int $month, int $year): array
    {
        $rows = $user->transactions()
            ->forPeriod($month, $year)
            ->selectRaw('type, SUM(amount) as total_amount, COUNT(*) as total_count')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $incomeRow = $rows->get(Transaction::TYPE_INCOME);
        $expenseRow = $rows->get(Transaction::TYPE_EXPENSE);

        $totalIncome = round((float) ($incomeRow?->total_amount ?? 0), 2);
        $totalExpense = round((float) ($expenseRow?->total_amount ?? 0), 2);
        $netCashflow = round($totalIncome - $totalExpense, 2);
        $savingRate = $totalIncome > 0
            ? round((($totalIncome - $totalExpense) / $totalIncome) * 100, 1)
            : 0.0;
        $transactionCount = (int) ($incomeRow?->total_count ?? 0) + (int) ($expenseRow?->total_count ?? 0);

        return [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netCashflow' => $netCashflow,
            'savingRate' => $savingRate,
            'transactionCount' => $transactionCount,
        ];
    }

    /**
     * Aggregate totals grouped by category for a specific transaction type in a month.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getCategoryBreakdown(User $user, int $month, int $year, string $type): Collection
    {
        $rows = $user->transactions()
            ->with('category')
            ->where('type', $type)
            ->forPeriod($month, $year)
            ->selectRaw('category_id, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('category_id')
            ->orderByDesc('total_amount')
            ->get();

        $grandTotal = (float) $rows->sum('total_amount');

        return $rows->map(function ($row) use ($grandTotal) {
            $total = round((float) $row->total_amount, 2);

            return [
                'category_id' => $row->category_id,
                'category_name' => $row->category?->name ?? 'Tanpa Kategori',
                'total' => $total,
                'count' => (int) $row->tx_count,
                'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ];
        })->values();
    }

    /**
     * Compute 6-month income vs expense trend ending on the specified month/year.
     *
     * @return array{
     *     labels: array<int, string>,
     *     incomeSeries: array<int, float>,
     *     expenseSeries: array<int, float>
     * }
     */
    public function getSixMonthTrend(User $user, int $endMonth, int $endYear): array
    {
        $endDate = Carbon::createFromDate($endYear, $endMonth, 1)->endOfMonth();
        $startDate = Carbon::createFromDate($endYear, $endMonth, 1)->subMonths(5)->startOfMonth();

        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $cursor = $startDate->copy()->addMonths($i);
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'label' => $cursor->translatedFormat('M Y'),
                'income' => 0.0,
                'expense' => 0.0,
            ];
        }

        $transactions = $user->transactions()
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get(['type', 'amount', 'transaction_date']);

        foreach ($transactions as $tx) {
            $key = $tx->transaction_date->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }
            if ($tx->type === Transaction::TYPE_INCOME) {
                $buckets[$key]['income'] += (float) $tx->amount;
            } else {
                $buckets[$key]['expense'] += (float) $tx->amount;
            }
        }

        $labels = [];
        $incomeSeries = [];
        $expenseSeries = [];

        foreach ($buckets as $bucket) {
            $labels[] = $bucket['label'];
            $incomeSeries[] = round($bucket['income'], 2);
            $expenseSeries[] = round($bucket['expense'], 2);
        }

        return [
            'labels' => $labels,
            'incomeSeries' => $incomeSeries,
            'expenseSeries' => $expenseSeries,
        ];
    }
}

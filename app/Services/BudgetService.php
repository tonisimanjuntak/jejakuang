<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    /**
     * Compute monthly budget realization and summary metrics for a user.
     *
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     totalLimit: float,
     *     totalSpent: float,
     *     totalRemaining: float,
     *     overallPercentage: float,
     *     warningCount: int,
     *     exceededCount: int
     * }
     */
    public function getMonthlyProgress(User $user, int $month, int $year): array
    {
        $budgets = $user->budgets()
            ->with('category')
            ->forPeriod($month, $year)
            ->get()
            ->sortBy(fn (Budget $b) => $b->category?->name ?? '')
            ->values();

        $spentByCategory = $user->transactions()
            ->where('type', Transaction::TYPE_EXPENSE)
            ->forPeriod($month, $year)
            ->selectRaw('category_id, SUM(amount) as total_spent')
            ->groupBy('category_id')
            ->pluck('total_spent', 'category_id');

        $warningCount = 0;
        $exceededCount = 0;

        $items = $budgets->map(function (Budget $budget) use ($spentByCategory, &$warningCount, &$exceededCount) {
            $limit = round((float) $budget->amount_limit, 2);
            $spent = round((float) ($spentByCategory[$budget->category_id] ?? 0), 2);
            $remaining = round($limit - $spent, 2);
            $percentage = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;

            if ($percentage >= 100) {
                $status = 'exceeded';
                $statusLabel = 'Melebihi Anggaran';
                $exceededCount++;
            } elseif ($percentage >= 80) {
                $status = 'warning';
                $statusLabel = 'Mendekati Batas';
                $warningCount++;
            } else {
                $status = 'safe';
                $statusLabel = 'Aman';
            }

            return [
                'budget' => $budget,
                'limit' => $limit,
                'spent' => $spent,
                'remaining' => $remaining,
                'percentage' => $percentage,
                'barWidth' => min(100, max(0, $percentage)),
                'status' => $status,
                'statusLabel' => $statusLabel,
            ];
        });

        $totalLimit = round((float) $items->sum('limit'), 2);
        $totalSpent = round((float) $items->sum('spent'), 2);
        $totalRemaining = round($totalLimit - $totalSpent, 2);
        $overallPercentage = $totalLimit > 0 ? round(($totalSpent / $totalLimit) * 100, 1) : 0.0;

        return [
            'items' => $items,
            'totalLimit' => $totalLimit,
            'totalSpent' => $totalSpent,
            'totalRemaining' => $totalRemaining,
            'overallPercentage' => $overallPercentage,
            'warningCount' => $warningCount,
            'exceededCount' => $exceededCount,
        ];
    }

    /**
     * Copy budgets from the previous calendar month into the target month without overwriting existing ones.
     */
    public function copyFromPreviousMonth(User $user, int $targetMonth, int $targetYear): int
    {
        $prevDate = Carbon::createFromDate($targetYear, $targetMonth, 1)->subMonth();
        $prevMonth = (int) $prevDate->month;
        $prevYear = (int) $prevDate->year;

        $previousBudgets = $user->budgets()
            ->forPeriod($prevMonth, $prevYear)
            ->get();

        if ($previousBudgets->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($user, $previousBudgets, $targetMonth, $targetYear) {
            $existingCategoryIds = $user->budgets()
                ->forPeriod($targetMonth, $targetYear)
                ->pluck('category_id')
                ->all();

            $copied = 0;

            foreach ($previousBudgets as $prevBudget) {
                if (in_array($prevBudget->category_id, $existingCategoryIds, true)) {
                    continue;
                }

                Budget::create([
                    'user_id' => $user->id,
                    'category_id' => $prevBudget->category_id,
                    'month' => $targetMonth,
                    'year' => $targetYear,
                    'amount_limit' => $prevBudget->amount_limit,
                ]);

                $copied++;
            }

            return $copied;
        });
    }
}

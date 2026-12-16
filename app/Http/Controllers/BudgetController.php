<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgetService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2000, min(2100, (int) $request->input('year', now()->year)));

        $progress = $this->budgetService->getMonthlyProgress($user, $month, $year);

        $budgetedCategoryIds = $progress['items']
            ->pluck('budget.category_id')
            ->all();

        $availableCategories = Category::accessibleBy($user->id)
            ->ofType(Category::TYPE_EXPENSE)
            ->whereNotIn('id', $budgetedCategoryIds)
            ->orderBy('name')
            ->get();

        return view('budgets.index', [
            'month' => $month,
            'year' => $year,
            'progress' => $progress,
            'availableCategories' => $availableCategories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) use ($user) {
                    $query->where('type', Category::TYPE_EXPENSE)
                        ->where(function ($subQuery) use ($user) {
                            $subQuery->whereNull('user_id')->orWhere('user_id', $user->id);
                        });
                }),
            ],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'amount_limit' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
        ], [
            'category_id.exists' => 'Kategori harus berupa kategori pengeluaran yang valid.',
        ]);

        $exists = $user->budgets()
            ->where('category_id', $validated['category_id'])
            ->where('month', $validated['month'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'category_id' => 'Anggaran untuk kategori ini pada periode tersebut sudah ada. Silakan edit anggaran yang tersedia.',
            ]);
        }

        $user->budgets()->create($validated);

        return redirect()
            ->route('budgets.index', [
                'month' => $validated['month'],
                'year' => $validated['year'],
            ])
            ->with('success', 'Anggaran bulanan berhasil disimpan.');
    }

    public function edit(Budget $budget): View
    {
        $this->authorize('update', $budget);
        $budget->load('category');

        return view('budgets.edit', compact('budget'));
    }

    public function update(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $validated = $request->validate([
            'amount_limit' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
        ]);

        $budget->update($validated);

        return redirect()
            ->route('budgets.index', [
                'month' => $budget->month,
                'year' => $budget->year,
            ])
            ->with('success', 'Batas anggaran berhasil diperbarui.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $month = $budget->month;
        $year = $budget->year;
        $budget->delete();

        return redirect()
            ->route('budgets.index', compact('month', 'year'))
            ->with('success', 'Anggaran berhasil dihapus.');
    }

    public function copyPrevious(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        $copied = $this->budgetService->copyFromPreviousMonth($request->user(), $month, $year);

        $redirect = redirect()->route('budgets.index', compact('month', 'year'));

        if ($copied === 0) {
            return $redirect->with('warning', 'Tidak ada anggaran baru yang dapat disalin dari bulan sebelumnya.');
        }

        return $redirect->with('success', "Berhasil menyalin {$copied} anggaran dari bulan sebelumnya.");
    }
}

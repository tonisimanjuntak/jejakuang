<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BudgetService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageFiveBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_user_can_create_update_and_delete_monthly_budget(): void
    {
        $user = User::factory()->create();
        $expenseCategory = Category::where('type', Category::TYPE_EXPENSE)->firstOrFail();

        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => $expenseCategory->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 1500000,
        ])->assertRedirect(route('budgets.index', ['month' => 12, 'year' => 2026]));

        $budget = Budget::firstOrFail();
        $this->assertEquals('1500000.00', $budget->amount_limit);

        // Duplicate budget for same period is rejected
        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => $expenseCategory->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 2000000,
        ])->assertSessionHasErrors('category_id');

        $this->actingAs($user)->put(route('budgets.update', $budget), [
            'amount_limit' => 1800000,
        ])->assertRedirect(route('budgets.index', ['month' => 12, 'year' => 2026]));

        $this->assertEquals('1800000.00', $budget->fresh()->amount_limit);

        $this->actingAs($user)->delete(route('budgets.destroy', $budget))
            ->assertRedirect(route('budgets.index', ['month' => 12, 'year' => 2026]));

        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_income_category_cannot_be_used_for_budget(): void
    {
        $user = User::factory()->create();
        $incomeCategory = Category::where('type', Category::TYPE_INCOME)->firstOrFail();

        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => $incomeCategory->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 1000000,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_budget_progress_calculates_safe_warning_and_exceeded_statuses(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'name' => 'Tunai', 'balance' => 10000000]);
        $categories = Category::where('type', Category::TYPE_EXPENSE)->take(3)->get();

        // Category 0: 50% (safe)
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[0]->id, 'month' => 12, 'year' => 2026, 'amount_limit' => 1000000]);
        Transaction::create(['user_id' => $user->id, 'wallet_id' => $wallet->id, 'category_id' => $categories[0]->id, 'type' => 'expense', 'amount' => 500000, 'transaction_date' => '2026-12-05']);

        // Category 1: 85% (warning)
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[1]->id, 'month' => 12, 'year' => 2026, 'amount_limit' => 1000000]);
        Transaction::create(['user_id' => $user->id, 'wallet_id' => $wallet->id, 'category_id' => $categories[1]->id, 'type' => 'expense', 'amount' => 850000, 'transaction_date' => '2026-12-10']);

        // Category 2: 120% (exceeded); also add out-of-month transaction that must be ignored
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[2]->id, 'month' => 12, 'year' => 2026, 'amount_limit' => 500000]);
        Transaction::create(['user_id' => $user->id, 'wallet_id' => $wallet->id, 'category_id' => $categories[2]->id, 'type' => 'expense', 'amount' => 600000, 'transaction_date' => '2026-12-15']);
        Transaction::create(['user_id' => $user->id, 'wallet_id' => $wallet->id, 'category_id' => $categories[2]->id, 'type' => 'expense', 'amount' => 400000, 'transaction_date' => '2026-11-28']);

        $progress = app(BudgetService::class)->getMonthlyProgress($user, 12, 2026);

        $this->assertEquals(2500000.0, $progress['totalLimit']);
        $this->assertEquals(1950000.0, $progress['totalSpent']);
        $this->assertEquals(550000.0, $progress['totalRemaining']);
        $this->assertEquals(1, $progress['warningCount']);
        $this->assertEquals(1, $progress['exceededCount']);

        $statuses = $progress['items']->pluck('status', 'budget.category_id');
        $this->assertEquals('safe', $statuses[$categories[0]->id]);
        $this->assertEquals('warning', $statuses[$categories[1]->id]);
        $this->assertEquals('exceeded', $statuses[$categories[2]->id]);
    }

    public function test_user_can_copy_budgets_from_previous_month_without_overwriting_existing(): void
    {
        $user = User::factory()->create();
        $categories = Category::where('type', Category::TYPE_EXPENSE)->take(2)->get();

        // November 2026 budgets
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[0]->id, 'month' => 11, 'year' => 2026, 'amount_limit' => 700000]);
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[1]->id, 'month' => 11, 'year' => 2026, 'amount_limit' => 900000]);

        // December 2026 already has category 0
        Budget::create(['user_id' => $user->id, 'category_id' => $categories[0]->id, 'month' => 12, 'year' => 2026, 'amount_limit' => 800000]);

        $this->actingAs($user)->post(route('budgets.copy-previous'), [
            'month' => 12,
            'year' => 2026,
        ])->assertRedirect(route('budgets.index', ['month' => 12, 'year' => 2026]));

        $this->assertDatabaseHas('budgets', [
            'user_id' => $user->id,
            'category_id' => $categories[0]->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 800000,
        ]);

        $this->assertDatabaseHas('budgets', [
            'user_id' => $user->id,
            'category_id' => $categories[1]->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 900000,
        ]);
    }

    public function test_user_cannot_modify_another_users_budget(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::where('type', Category::TYPE_EXPENSE)->firstOrFail();

        $budget = Budget::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 500000,
        ]);

        $this->actingAs($other)->put(route('budgets.update', $budget), ['amount_limit' => 100])->assertForbidden();
        $this->actingAs($other)->delete(route('budgets.destroy', $budget))->assertForbidden();
    }
}

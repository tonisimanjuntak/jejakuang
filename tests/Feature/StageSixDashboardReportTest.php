<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageSixDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_dashboard_displays_monthly_summary_and_isolates_other_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $wallet = Wallet::create(['user_id' => $user->id, 'name' => 'BCA', 'balance' => 3500000]);
        $otherWallet = Wallet::create(['user_id' => $other->id, 'name' => 'Mandiri', 'balance' => 9999999]);

        $incomeCat = Category::where('type', Category::TYPE_INCOME)->firstOrFail();
        $expenseCat = Category::where('type', Category::TYPE_EXPENSE)->firstOrFail();

        Transaction::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'category_id' => $incomeCat->id,
            'type' => 'income',
            'amount' => 5000000,
            'transaction_date' => '2026-12-01',
            'note' => 'Gaji User',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'category_id' => $expenseCat->id,
            'type' => 'expense',
            'amount' => 1500000,
            'transaction_date' => '2026-12-05',
            'note' => 'Belanja User',
        ]);

        Transaction::create([
            'user_id' => $other->id,
            'wallet_id' => $otherWallet->id,
            'category_id' => $incomeCat->id,
            'type' => 'income',
            'amount' => 8888888,
            'transaction_date' => '2026-12-02',
            'note' => 'Gaji Rahasia Orang Lain',
        ]);

        Budget::create([
            'user_id' => $user->id,
            'category_id' => $expenseCat->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 2000000,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['month' => 12, 'year' => 2026]));

        $response->assertOk()
            ->assertSee('Rp 5.000.000')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Rp 3.500.000')
            ->assertSee('Belanja User')
            ->assertDontSee('Gaji Rahasia Orang Lain');
    }

    public function test_reports_page_and_csv_export_work_for_selected_period(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $wallet = Wallet::create(['user_id' => $user->id, 'name' => 'Tunai', 'balance' => 1000000]);
        $otherWallet = Wallet::create(['user_id' => $other->id, 'name' => 'Lain', 'balance' => 500000]);

        $incomeCat = Category::where('type', Category::TYPE_INCOME)->firstOrFail();
        $expenseCat = Category::where('type', Category::TYPE_EXPENSE)->firstOrFail();

        Transaction::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'category_id' => $incomeCat->id,
            'type' => 'income',
            'amount' => 2000000,
            'transaction_date' => '2026-12-03',
            'note' => 'Bonus Proyek',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'category_id' => $expenseCat->id,
            'type' => 'expense',
            'amount' => 250000,
            'transaction_date' => '2026-11-20',
            'note' => 'Transaksi November',
        ]);

        Transaction::create([
            'user_id' => $other->id,
            'wallet_id' => $otherWallet->id,
            'category_id' => $incomeCat->id,
            'type' => 'income',
            'amount' => 777777,
            'transaction_date' => '2026-12-03',
            'note' => 'Data Orang Lain',
        ]);

        $this->actingAs($user)
            ->get(route('reports.index', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Bonus Proyek')
            ->assertDontSee('Transaksi November')
            ->assertDontSee('Data Orang Lain');

        $csvResponse = $this->actingAs($user)
            ->get(route('reports.export-csv', ['month' => 12, 'year' => 2026]));

        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString('Bonus Proyek', $content);
        $this->assertStringNotContainsString('Transaksi November', $content);
        $this->assertStringNotContainsString('Data Orang Lain', $content);
    }
}

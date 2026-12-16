<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_complete_monthly_budgeting_and_cashflow_journey(): void
    {
        // 1. Register user (auto-creates Dompet Utama)
        $this->post('/register', [
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'siti@example.com')->firstOrFail();
        $mainWallet = $user->wallets()->firstOrFail();

        // 2. Add second wallet (Bank BCA)
        $this->actingAs($user)->post(route('wallets.store'), [
            'name' => 'Bank BCA',
            'balance' => 1000000,
        ])->assertRedirect(route('wallets.index'));

        $bcaWallet = Wallet::where('user_id', $user->id)->where('name', 'Bank BCA')->firstOrFail();

        // 3. Add custom expense category
        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Kopi & Camilan',
            'type' => Category::TYPE_EXPENSE,
        ])->assertRedirect(route('categories.index'));

        $coffeeCategory = Category::where('user_id', $user->id)->where('name', 'Kopi & Camilan')->firstOrFail();
        $salaryCategory = Category::whereNull('user_id')->where('type', Category::TYPE_INCOME)->firstOrFail();

        // 4. Record monthly income to Bank BCA (+4.000.000 => 5.000.000)
        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_INCOME,
            'wallet_id' => $bcaWallet->id,
            'category_id' => $salaryCategory->id,
            'amount' => 4000000,
            'transaction_date' => '2026-12-01',
            'note' => 'Gaji Pokok',
        ])->assertRedirect();

        // 5. Transfer 500.000 from Bank BCA to Dompet Utama
        $this->actingAs($user)->post(route('transfers.store'), [
            'from_wallet_id' => $bcaWallet->id,
            'to_wallet_id' => $mainWallet->id,
            'amount' => 500000,
            'transfer_date' => '2026-12-02',
            'note' => 'Uang saku tunai',
        ])->assertRedirect(route('transfers.index'));

        $this->assertEquals('4500000.00', $bcaWallet->fresh()->balance);
        $this->assertEquals('500000.00', $mainWallet->fresh()->balance);

        // 6. Set monthly budget 300.000 for Kopi & Camilan
        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => $coffeeCategory->id,
            'month' => 12,
            'year' => 2026,
            'amount_limit' => 300000,
        ])->assertRedirect(route('budgets.index', ['month' => 12, 'year' => 2026]));

        // 7. Record expense 270.000 (90% => warning) using Dompet Utama
        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'wallet_id' => $mainWallet->id,
            'category_id' => $coffeeCategory->id,
            'amount' => 270000,
            'transaction_date' => '2026-12-10',
            'note' => 'Ngopi mingguan',
        ])->assertRedirect();

        $this->assertEquals('230000.00', $mainWallet->fresh()->balance);

        // 8. Verify Dashboard, Budget page, Report page, and CSV Export reflect accurate numbers
        $this->actingAs($user)
            ->get(route('dashboard', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Rp 4.000.000')
            ->assertSee('Rp 270.000')
            ->assertSee('Rp 3.730.000')
            ->assertSee('Rp 4.730.000')
            ->assertSee('90%');

        $this->actingAs($user)
            ->get(route('budgets.index', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Mendekati Batas (90%)')
            ->assertSee('Sisa Rp 30.000');

        $this->actingAs($user)
            ->get(route('reports.index', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Gaji Pokok')
            ->assertSee('Ngopi mingguan');

        $csv = $this->actingAs($user)
            ->get(route('reports.export-csv', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Gaji Pokok', $csv);
        $this->assertStringContainsString('Ngopi mingguan', $csv);
    }
}

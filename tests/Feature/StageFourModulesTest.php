<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageFourModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_new_user_receives_default_wallet_on_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $user = User::where('email', 'budi@example.com')->firstOrFail();

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'name' => 'Dompet Utama',
        ]);
    }

    public function test_user_can_record_income_and_expense_and_wallet_balance_updates(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'name' => 'BCA', 'balance' => 100000]);
        $incomeCat = Category::where('type', Category::TYPE_INCOME)->firstOrFail();
        $expenseCat = Category::where('type', Category::TYPE_EXPENSE)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => 'income',
            'wallet_id' => $wallet->id,
            'category_id' => $incomeCat->id,
            'amount' => 500000,
            'transaction_date' => '2026-12-10',
            'note' => 'Gaji Desember',
        ])->assertRedirect();

        $this->assertEquals('600000.00', $wallet->fresh()->balance);

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => 'expense',
            'wallet_id' => $wallet->id,
            'category_id' => $expenseCat->id,
            'amount' => 150000,
            'transaction_date' => '2026-12-12',
            'note' => 'Belanja makan',
        ])->assertRedirect();

        $this->assertEquals('450000.00', $wallet->fresh()->balance);

        $expenseTx = Transaction::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();
        $this->actingAs($user)->delete(route('transactions.destroy', $expenseTx))->assertRedirect();

        $this->assertEquals('600000.00', $wallet->fresh()->balance);
    }

    public function test_wallet_transfer_moves_funds_atomically_and_rejects_insufficient_balance(): void
    {
        $user = User::factory()->create();
        $from = Wallet::create(['user_id' => $user->id, 'name' => 'BCA', 'balance' => 300000]);
        $to = Wallet::create(['user_id' => $user->id, 'name' => 'Tunai', 'balance' => 50000]);

        $this->actingAs($user)->post(route('transfers.store'), [
            'from_wallet_id' => $from->id,
            'to_wallet_id' => $to->id,
            'amount' => 500000,
            'transfer_date' => '2026-12-16',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($user)->post(route('transfers.store'), [
            'from_wallet_id' => $from->id,
            'to_wallet_id' => $to->id,
            'amount' => 100000,
            'transfer_date' => '2026-12-16',
            'note' => 'Tarik tunai',
        ])->assertRedirect(route('transfers.index'));

        $this->assertEquals('200000.00', $from->fresh()->balance);
        $this->assertEquals('150000.00', $to->fresh()->balance);

        $transfer = WalletTransfer::firstOrFail();
        $this->actingAs($user)->delete(route('transfers.destroy', $transfer))->assertRedirect();

        $this->assertEquals('300000.00', $from->fresh()->balance);
        $this->assertEquals('50000.00', $to->fresh()->balance);
    }

    public function test_user_cannot_modify_other_users_wallet_or_system_category(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $owner->id, 'name' => 'Owner Wallet', 'balance' => 10000]);
        $systemCategory = Category::whereNull('user_id')->firstOrFail();

        $this->actingAs($other)
            ->put(route('wallets.update', $wallet), ['name' => 'Hacked', 'balance' => 0])
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('categories.destroy', $systemCategory))
            ->assertForbidden();
    }
}

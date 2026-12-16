@php
    $selectedType = old('type', $transaction->type ?? $defaultType ?? 'expense');
    $selectedCategoryId = old('category_id', $transaction->category_id ?? '');
    $categoryPayload = $categories->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'type' => $c->type,
    ])->values();
@endphp

@csrf
@if (isset($transaction))
    @method('PUT')
@endif

<div x-data="{
        type: @js($selectedType),
        categoryId: @js((string) $selectedCategoryId),
        categories: @js($categoryPayload),
        get filteredCategories() {
            return this.categories.filter(c => c.type === this.type);
        },
        setType(newType) {
            this.type = newType;
            const valid = this.filteredCategories.some(c => String(c.id) === String(this.categoryId));
            if (!valid) {
                this.categoryId = '';
            }
        }
     }"
     class="space-y-4">

    @if ($wallets->isEmpty())
        <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
            Anda belum memiliki dompet. Silakan <a href="{{ route('wallets.create') }}" class="font-semibold underline">tambah dompet</a> terlebih dahulu sebelum mencatat transaksi.
        </div>
    @endif

    <!-- Transaction Type Toggle -->
    <div>
        <x-input-label value="Jenis Transaksi" />
        <input type="hidden" name="type" :value="type" />
        <div class="mt-1 grid grid-cols-2 gap-3">
            <button type="button" @click="setType('expense')"
                    :class="type === 'expense' ? 'border-rose-500 bg-rose-50 text-rose-700 ring-1 ring-rose-500' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                    class="rounded-xl border px-4 py-2.5 text-sm font-semibold transition">
                Pengeluaran
            </button>
            <button type="button" @click="setType('income')"
                    :class="type === 'income' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                    class="rounded-xl border px-4 py-2.5 text-sm font-semibold transition">
                Penerimaan
            </button>
        </div>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <!-- Wallet -->
        <div>
            <x-input-label for="wallet_id" value="Dompet" />
            <select id="wallet_id" name="wallet_id" required
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">-- Pilih Dompet --</option>
                @foreach ($wallets as $wallet)
                    <option value="{{ $wallet->id }}" @selected(old('wallet_id', $transaction->wallet_id ?? '') == $wallet->id)>
                        {{ $wallet->name }} ({{ \App\Support\Currency::format($wallet->balance) }})
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('wallet_id')" class="mt-2" />
        </div>

        <!-- Category (filtered by type) -->
        <div>
            <x-input-label for="category_id" value="Kategori" />
            <select id="category_id" name="category_id" x-model="categoryId" required
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">-- Pilih Kategori --</option>
                <template x-for="cat in filteredCategories" :key="cat.id">
                    <option :value="String(cat.id)" x-text="cat.name" :selected="String(cat.id) === String(categoryId)"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <!-- Amount -->
        <div>
            <x-input-label for="amount" value="Nominal (Rp)" />
            <x-text-input id="amount" name="amount" type="number" step="0.01" min="1" class="mt-1 block w-full"
                          :value="old('amount', $transaction->amount ?? '')" placeholder="0" required />
            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
        </div>

        <!-- Date -->
        <div>
            <x-input-label for="transaction_date" value="Tanggal Transaksi" />
            <x-text-input id="transaction_date" name="transaction_date" type="date" class="mt-1 block w-full"
                          :value="old('transaction_date', isset($transaction) ? $transaction->transaction_date->toDateString() : now()->toDateString())" required />
            <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
        </div>
    </div>

    <!-- Note -->
    <div>
        <x-input-label for="note" value="Catatan (Opsional)" />
        <textarea id="note" name="note" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                  placeholder="Contoh: Makan siang, Gaji bulan Desember">{{ old('note', $transaction->note ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('transactions.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
            Batal
        </a>
        <button type="submit" @disabled($wallets->isEmpty())
                class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50 transition">
            {{ isset($transaction) ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
        </button>
    </div>
</div>

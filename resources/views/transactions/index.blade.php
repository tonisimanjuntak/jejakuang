<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Transaksi Bulanan</h1>
    </x-slot>

    <!-- Action & Filter Bar -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Filter Periode &amp; Kategori</h2>
                <p class="text-xs text-slate-500">Pantau penerimaan dan pengeluaran bulanan Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('transactions.create', ['type' => 'income']) }}"
                   class="inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                    + Penerimaan
                </a>
                <a href="{{ route('transactions.create', ['type' => 'expense']) }}"
                   class="inline-flex items-center rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                    + Pengeluaran
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('transactions.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label for="month" class="block text-xs font-medium text-slate-600">Bulan</label>
                <select id="month" name="month" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($month === $m)>
                            {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="year" class="block text-xs font-medium text-slate-600">Tahun</label>
                <select id="year" name="year" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="type" class="block text-xs font-medium text-slate-600">Jenis</label>
                <select id="type" name="type" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="all" @selected($type === 'all')>Semua Jenis</option>
                    <option value="income" @selected($type === 'income')>Penerimaan</option>
                    <option value="expense" @selected($type === 'expense')>Pengeluaran</option>
                </select>
            </div>

            <div>
                <label for="wallet_id" class="block text-xs font-medium text-slate-600">Dompet</label>
                <select id="wallet_id" name="wallet_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Dompet</option>
                    @foreach ($wallets as $wallet)
                        <option value="{{ $wallet->id }}" @selected((string) $walletId === (string) $wallet->id)>{{ $wallet->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="category_id" class="block text-xs font-medium text-slate-600">Kategori</label>
                <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }} ({{ $category->type === 'income' ? 'Masuk' : 'Keluar' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label for="search" class="block text-xs font-medium text-slate-600">Cari Catatan</label>
                    <input id="search" name="search" type="text" value="{{ $search }}" placeholder="Kata kunci..."
                           class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Period Summary -->
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Penerimaan (Filter)</div>
            <div class="mt-1 text-xl font-bold text-emerald-600">{{ \App\Support\Currency::format($totalIncome) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Pengeluaran (Filter)</div>
            <div class="mt-1 text-xl font-bold text-rose-600">{{ \App\Support\Currency::format($totalExpense) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Selisih Bersih</div>
            <div class="mt-1 text-xl font-bold {{ $netCashflow < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ \App\Support\Currency::format($netCashflow) }}
            </div>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @if ($transactions->isEmpty())
            <div class="py-10 text-center">
                <p class="text-sm text-slate-500">Belum ada transaksi pada periode atau filter yang dipilih.</p>
                <a href="{{ route('transactions.create') }}" class="mt-4 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                    + Catat Transaksi Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-3 pr-4">Tanggal</th>
                            <th class="py-3 pr-4">Kategori &amp; Catatan</th>
                            <th class="py-3 pr-4">Dompet</th>
                            <th class="py-3 pr-4">Jenis</th>
                            <th class="py-3 pr-4 text-right">Nominal</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                    {{ $transaction->transaction_date->translatedFormat('d M Y') }}
                                </td>
                                <td class="py-3 pr-4">
                                    <div class="font-medium text-slate-900">{{ $transaction->category->name }}</div>
                                    @if ($transaction->note)
                                        <div class="text-xs text-slate-500">{{ $transaction->note }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                    {{ $transaction->wallet->name }}
                                </td>
                                <td class="whitespace-nowrap py-3 pr-4">
                                    @if ($transaction->type === 'income')
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            Penerimaan
                                        </span>
                                    @else
                                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            Pengeluaran
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap py-3 pr-4 text-right font-semibold {{ $transaction->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $transaction->type === 'income' ? '+' : '-' }}{{ \App\Support\Currency::format($transaction->amount) }}
                                </td>
                                <td class="whitespace-nowrap py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('transactions.edit', $transaction) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}"
                                              onsubmit="return confirm('Hapus transaksi ini? Saldo dompet akan disesuaikan kembali.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

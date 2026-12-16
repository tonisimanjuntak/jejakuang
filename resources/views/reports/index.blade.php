<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Laporan Keuangan Bulanan</h1>
    </x-slot>

    <!-- Filter & Export Bar -->
    <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-center lg:justify-between print:hidden">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="month" class="block text-xs font-medium text-slate-600">Bulan</label>
                <select id="month" name="month" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($month === $m)>
                            {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="year" class="block text-xs font-medium text-slate-600">Tahun</label>
                <select id="year" name="year" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">
                Tampilkan
            </button>
        </form>

        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                Cetak Laporan
            </button>
            <a href="{{ route('reports.export-csv', ['month' => $month, 'year' => $year]) }}"
               class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                Unduh CSV
            </a>
        </div>
    </div>

    <!-- Print Heading -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Laporan Bulanan — {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}
                </h2>
                <p class="text-xs text-slate-500">Akun: {{ Auth::user()->name }} ({{ Auth::user()->email }})</p>
            </div>
            <div class="text-xs text-slate-400">Dicetak pada {{ now()->translatedFormat('d M Y H:i') }}</div>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">Total Penerimaan</div>
                <div class="mt-1 text-lg font-bold text-emerald-600">{{ \App\Support\Currency::format($summary['totalIncome']) }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">Total Pengeluaran</div>
                <div class="mt-1 text-lg font-bold text-rose-600">{{ \App\Support\Currency::format($summary['totalExpense']) }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">Selisih Bersih</div>
                <div class="mt-1 text-lg font-bold {{ $summary['netCashflow'] < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ \App\Support\Currency::format($summary['netCashflow']) }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">Rasio Simpanan</div>
                <div class="mt-1 text-lg font-bold text-sky-600">{{ $summary['savingRate'] }}%</div>
            </div>
        </div>
    </div>

    <!-- Breakdown by Category -->
    <div class="grid gap-6 lg:grid-cols-2">
        @include('reports._breakdown', [
            'title' => 'Rekap Penerimaan per Kategori',
            'items' => $incomeBreakdown,
            'amountClass' => 'text-emerald-600',
        ])

        @include('reports._breakdown', [
            'title' => 'Rekap Pengeluaran per Kategori',
            'items' => $expenseBreakdown,
            'amountClass' => 'text-rose-600',
        ])
    </div>

    <!-- Budget Realization Summary -->
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Kepatuhan Anggaran Bulanan</h2>

        @if ($budgetProgress['items']->isEmpty())
            <p class="mt-4 text-sm text-slate-500">Belum ada anggaran yang ditetapkan pada periode ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 pr-4">Kategori</th>
                            <th class="py-2.5 pr-4 text-right">Batas Anggaran</th>
                            <th class="py-2.5 pr-4 text-right">Realisasi</th>
                            <th class="py-2.5 pr-4 text-right">Sisa / Selisih</th>
                            <th class="py-2.5 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($budgetProgress['items'] as $item)
                            <tr>
                                <td class="py-2.5 pr-4 font-medium text-slate-800">{{ $item['budget']->category->name }}</td>
                                <td class="py-2.5 pr-4 text-right text-slate-600">{{ \App\Support\Currency::format($item['limit']) }}</td>
                                <td class="py-2.5 pr-4 text-right font-medium text-slate-900">{{ \App\Support\Currency::format($item['spent']) }}</td>
                                <td class="py-2.5 pr-4 text-right font-semibold {{ $item['remaining'] < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ \App\Support\Currency::format($item['remaining']) }}
                                </td>
                                <td class="py-2.5 text-right text-xs font-semibold">
                                    {{ $item['statusLabel'] }} ({{ $item['percentage'] }}%)
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Full Transaction Ledger -->
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Rincian Transaksi ({{ $transactions->count() }})</h2>

        @if ($transactions->isEmpty())
            <p class="mt-4 text-sm text-slate-500">Belum ada transaksi pada periode ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 pr-4">Tanggal</th>
                            <th class="py-2.5 pr-4">Kategori</th>
                            <th class="py-2.5 pr-4">Dompet</th>
                            <th class="py-2.5 pr-4">Catatan</th>
                            <th class="py-2.5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $tx)
                            <tr>
                                <td class="whitespace-nowrap py-2.5 pr-4 text-slate-600">{{ $tx->transaction_date->translatedFormat('d M Y') }}</td>
                                <td class="py-2.5 pr-4 font-medium text-slate-800">{{ $tx->category->name }}</td>
                                <td class="py-2.5 pr-4 text-slate-600">{{ $tx->wallet->name }}</td>
                                <td class="py-2.5 pr-4 text-slate-500">{{ $tx->note ?? '-' }}</td>
                                <td class="whitespace-nowrap py-2.5 text-right font-semibold {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $tx->type === 'income' ? '+' : '-' }}{{ \App\Support\Currency::format($tx->amount) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>

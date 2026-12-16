<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Dashboard Keuangan</h1>
    </x-slot>

    <!-- Period Selector & Quick Actions -->
    <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Halo, {{ Auth::user()->name }}!</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Ringkasan keuangan periode
                <span class="font-semibold text-slate-700">{{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}</span>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <select name="month" aria-label="Pilih Bulan" class="rounded-xl border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($month === $m)>
                            {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
                <select name="year" aria-label="Pilih Tahun" class="rounded-xl border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">
                    Terapkan
                </button>
            </form>

            <a href="{{ route('transactions.create') }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                + Catat Transaksi
            </a>
        </div>
    </div>

    <!-- Budget Warning Banner -->
    @if ($budgetProgress['exceededCount'] > 0 || $budgetProgress['warningCount'] > 0)
        <div class="mb-6 flex flex-col gap-2 rounded-2xl border {{ $budgetProgress['exceededCount'] > 0 ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }} p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="font-semibold">Perhatian Anggaran:</span>
                @if ($budgetProgress['exceededCount'] > 0)
                    Ada {{ $budgetProgress['exceededCount'] }} kategori yang melebihi batas anggaran
                @endif
                @if ($budgetProgress['exceededCount'] > 0 && $budgetProgress['warningCount'] > 0)
                    dan
                @endif
                @if ($budgetProgress['warningCount'] > 0)
                    {{ $budgetProgress['warningCount'] }} kategori mendekati batas (&ge;80%)
                @endif
                pada bulan ini.
            </div>
            <a href="{{ route('budgets.index', ['month' => $month, 'year' => $year]) }}" class="font-semibold underline whitespace-nowrap">
                Periksa Anggaran &rarr;
            </a>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Penerimaan</div>
            <div class="mt-2 text-2xl font-bold text-emerald-600">{{ \App\Support\Currency::format($summary['totalIncome']) }}</div>
            <div class="mt-1 text-xs text-slate-400">Periode terpilih</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pengeluaran</div>
            <div class="mt-2 text-2xl font-bold text-rose-600">{{ \App\Support\Currency::format($summary['totalExpense']) }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ $summary['transactionCount'] }} transaksi tercatat</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Selisih Bulanan</div>
            <div class="mt-2 text-2xl font-bold {{ $summary['netCashflow'] < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ \App\Support\Currency::format($summary['netCashflow']) }}
            </div>
            <div class="mt-1 text-xs text-slate-400">Rasio simpanan: {{ $summary['savingRate'] }}%</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Saldo Dompet</div>
            <div class="mt-2 text-2xl font-bold text-sky-600">{{ \App\Support\Currency::format($totalWalletBalance) }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ $wallets->count() }} dompet aktif</div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Tren Penerimaan vs Pengeluaran</h3>
                    <p class="text-xs text-slate-500">6 bulan terakhir hingga {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('M Y') }}</p>
                </div>
                <a href="{{ route('reports.index', ['month' => $month, 'year' => $year]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Laporan Lengkap &rarr;
                </a>
            </div>
            <div class="mt-4 h-64">
                <canvas id="cashflowTrendChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-1">
            <h3 class="text-base font-semibold text-slate-900">Komposisi Pengeluaran</h3>
            <p class="text-xs text-slate-500">Proporsi pengeluaran per kategori</p>

            @if ($expenseBreakdown->isEmpty())
                <div class="flex h-64 items-center justify-center text-center text-sm text-slate-400">
                    Belum ada pengeluaran di periode ini.
                </div>
            @else
                <div class="mt-4 h-64">
                    <canvas id="expenseCategoryChart"></canvas>
                </div>
            @endif
        </div>
    </div>

    <!-- Budget Progress & Recent Transactions + Wallets -->
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <!-- Budget Progress -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-1">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">Status Anggaran</h3>
                <a href="{{ route('budgets.index', ['month' => $month, 'year' => $year]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Kelola
                </a>
            </div>

            @if ($budgetProgress['items']->isEmpty())
                <p class="mt-6 text-sm text-slate-500">Belum ada anggaran untuk bulan ini.</p>
                <a href="{{ route('budgets.index', ['month' => $month, 'year' => $year]) }}" class="mt-3 inline-block text-xs font-semibold text-emerald-700 underline">
                    + Atur Anggaran Sekarang
                </a>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($budgetProgress['items']->take(5) as $item)
                        @php
                            $barClass = match ($item['status']) {
                                'exceeded' => 'bg-rose-600',
                                'warning' => 'bg-amber-500',
                                default => 'bg-emerald-500',
                            };
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-800">{{ $item['budget']->category->name }}</span>
                                <span class="font-semibold {{ $item['status'] === 'exceeded' ? 'text-rose-600' : 'text-slate-600' }}">
                                    {{ $item['percentage'] }}%
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $item['barWidth'] }}%"></div>
                            </div>
                            <div class="mt-1 flex justify-between text-[11px] text-slate-400">
                                <span>{{ \App\Support\Currency::format($item['spent']) }}</span>
                                <span>Batas {{ \App\Support\Currency::format($item['limit']) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Wallets Snapshot -->
            <div class="mt-6 border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo Dompet</h4>
                    <a href="{{ route('wallets.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Semua</a>
                </div>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($wallets as $wallet)
                        <li class="flex items-center justify-between">
                            <span class="text-slate-700">{{ $wallet->name }}</span>
                            <span class="font-semibold text-slate-900">{{ \App\Support\Currency::format($wallet->balance) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">Transaksi Terbaru</h3>
                <a href="{{ route('transactions.index', ['month' => $month, 'year' => $year]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat Semua &rarr;
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="py-12 text-center text-sm text-slate-500">
                    Belum ada transaksi tercatat pada periode ini.
                </div>
            @else
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($recentTransactions as $tx)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <div class="font-medium text-slate-900">{{ $tx->category->name }}</div>
                                <div class="truncate text-xs text-slate-500">
                                    {{ $tx->transaction_date->translatedFormat('d M Y') }} &bull; {{ $tx->wallet->name }}
                                    @if ($tx->note)
                                        &bull; {{ $tx->note }}
                                    @endif
                                </div>
                            </div>
                            <div class="whitespace-nowrap text-sm font-semibold {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $tx->type === 'income' ? '+' : '-' }}{{ \App\Support\Currency::format($tx->amount) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Chart) return;

                const trendCanvas = document.getElementById('cashflowTrendChart');
                if (trendCanvas) {
                    new window.Chart(trendCanvas, {
                        type: 'bar',
                        data: {
                            labels: @json($trend['labels']),
                            datasets: [
                                {
                                    label: 'Penerimaan',
                                    data: @json($trend['incomeSeries']),
                                    backgroundColor: '#10b981',
                                    borderRadius: 6,
                                },
                                {
                                    label: 'Pengeluaran',
                                    data: @json($trend['expenseSeries']),
                                    backgroundColor: '#f43f5e',
                                    borderRadius: 6,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
                                    }
                                }
                            }
                        }
                    });
                }

                const expenseCanvas = document.getElementById('expenseCategoryChart');
                if (expenseCanvas) {
                    new window.Chart(expenseCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: @json($expenseBreakdown->pluck('category_name')->values()),
                            datasets: [{
                                data: @json($expenseBreakdown->pluck('total')->values()),
                                backgroundColor: [
                                    '#10b981', '#0ea5e9', '#f59e0b', '#f43f5e',
                                    '#8b5cf6', '#14b8a6', '#ec4899', '#64748b'
                                ],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            }
                        }
                    });
                }
            });
        </script>
    @endpush
</x-app-layout>

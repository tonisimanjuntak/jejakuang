<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Anggaran Bulanan</h1>
    </x-slot>

    <!-- Period Selector & Copy Action -->
    <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-end lg:justify-between">
        <form method="GET" action="{{ route('budgets.index') }}" class="flex flex-wrap items-end gap-3">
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

        <form method="POST" action="{{ route('budgets.copy-previous') }}"
              onsubmit="return confirm('Salin anggaran dari bulan sebelumnya untuk kategori yang belum dianggarkan?');">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}" />
            <input type="hidden" name="year" value="{{ $year }}" />
            <button type="submit" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                Salin Anggaran Bulan Lalu
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Anggaran</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Support\Currency::format($progress['totalLimit']) }}</div>
            <div class="mt-1 text-xs text-slate-400">
                {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Realisasi</div>
            <div class="mt-2 text-2xl font-bold text-rose-600">{{ \App\Support\Currency::format($progress['totalSpent']) }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ $progress['overallPercentage'] }}% dari total anggaran</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Sisa Anggaran</div>
            <div class="mt-2 text-2xl font-bold {{ $progress['totalRemaining'] < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ \App\Support\Currency::format($progress['totalRemaining']) }}
            </div>
            <div class="mt-1 text-xs text-slate-400">
                {{ $progress['totalRemaining'] < 0 ? 'Melebihi total anggaran' : 'Tersisa bulan ini' }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Status Pengawasan</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                {{ $progress['exceededCount'] }} Over / {{ $progress['warningCount'] }} Waspada
            </div>
            <div class="mt-1 text-xs text-slate-400">Dari {{ $progress['items']->count() }} kategori dianggarkan</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Create Budget Form -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-1">
            <h2 class="text-base font-semibold text-slate-900">Tetapkan Anggaran Kategori</h2>
            <p class="mt-1 text-xs text-slate-500">
                Periode: {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}
            </p>

            @if ($availableCategories->isEmpty())
                <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-xs text-emerald-800">
                    Semua kategori pengeluaran Anda sudah memiliki anggaran pada periode ini.
                    <a href="{{ route('categories.index') }}" class="mt-2 inline-block font-semibold underline">Tambah Kategori Baru</a>
                </div>
            @else
                <form method="POST" action="{{ route('budgets.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month }}" />
                    <input type="hidden" name="year" value="{{ $year }}" />

                    <div>
                        <x-input-label for="category_id" value="Kategori Pengeluaran" />
                        <select id="category_id" name="category_id" required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($availableCategories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="amount_limit" value="Batas Anggaran (Rp)" />
                        <x-text-input id="amount_limit" name="amount_limit" type="number" step="0.01" min="1"
                                      class="mt-1 block w-full" :value="old('amount_limit')" placeholder="Contoh: 1500000" required />
                        <x-input-error :messages="$errors->get('amount_limit')" class="mt-2" />
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                        Simpan Anggaran
                    </button>
                </form>
            @endif
        </div>

        <!-- Budget Progress List -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Realisasi Anggaran per Kategori</h2>

            @if ($progress['items']->isEmpty())
                <div class="py-10 text-center">
                    <p class="text-sm text-slate-500">Belum ada anggaran yang ditetapkan untuk periode ini.</p>
                </div>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($progress['items'] as $item)
                        @php
                            $budget = $item['budget'];
                            $badgeStyle = match ($item['status']) {
                                'exceeded' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                                'warning'  => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                default    => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                            };
                            $barStyle = match ($item['status']) {
                                'exceeded' => 'bg-rose-600',
                                'warning'  => 'bg-amber-500',
                                default    => 'bg-emerald-500',
                            };
                        @endphp

                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $budget->category->name }}</span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $badgeStyle }}">
                                            {{ $item['statusLabel'] }} ({{ $item['percentage'] }}%)
                                        </span>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        Terpakai <span class="font-semibold text-slate-700">{{ \App\Support\Currency::format($item['spent']) }}</span>
                                        dari batas <span class="font-semibold text-slate-700">{{ \App\Support\Currency::format($item['limit']) }}</span>
                                        &bull;
                                        @if ($item['remaining'] < 0)
                                            <span class="font-semibold text-rose-600">Lebih {{ \App\Support\Currency::format(abs($item['remaining'])) }}</span>
                                        @else
                                            <span class="font-semibold text-emerald-600">Sisa {{ \App\Support\Currency::format($item['remaining']) }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 text-xs">
                                    <a href="{{ route('transactions.index', ['month' => $month, 'year' => $year, 'type' => 'expense', 'category_id' => $budget->category_id]) }}"
                                       class="font-semibold text-sky-600 hover:underline">
                                        Lihat Transaksi
                                    </a>
                                    <a href="{{ route('budgets.edit', $budget) }}" class="font-semibold text-slate-600 hover:text-slate-900">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('budgets.destroy', $budget) }}"
                                          onsubmit="return confirm('Hapus anggaran kategori {{ addslashes($budget->category->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full transition-all {{ $barStyle }}" style="width: {{ $item['barWidth'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

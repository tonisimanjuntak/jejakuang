<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Dompet Saya</h1>
    </x-slot>

    <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Saldo Seluruh Dompet</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ \App\Support\Currency::format($totalBalance) }}</div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transfers.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                Transfer Antar Dompet
            </a>
            <a href="{{ route('wallets.create') }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                + Tambah Dompet
            </a>
        </div>
    </div>

    @if ($wallets->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-sm text-slate-600">Anda belum memiliki dompet. Tambahkan dompet pertama untuk mulai mencatat transaksi.</p>
            <a href="{{ route('wallets.create') }}" class="mt-4 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                + Tambah Dompet
            </a>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($wallets as $wallet)
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $wallet->name }}</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                {{ $wallet->transactions_count }} transaksi
                            </span>
                        </div>
                        <div class="mt-3 text-2xl font-bold {{ $wallet->balance < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ \App\Support\Currency::format($wallet->balance) }}
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('wallets.edit', $wallet) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('wallets.destroy', $wallet) }}"
                              onsubmit="return confirm('Hapus dompet {{ addslashes($wallet->name) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>

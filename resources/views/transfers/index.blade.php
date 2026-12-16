<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Transfer Antar Dompet</h1>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Transfer Form -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-1">
            <h2 class="text-base font-semibold text-slate-900">Catat Pemindahan Dana</h2>
            <p class="mt-1 text-xs text-slate-500">Saldo dompet asal otomatis berkurang dan dompet tujuan bertambah.</p>

            @if ($wallets->count() < 2)
                <div class="mt-4 rounded-xl bg-amber-50 p-4 text-xs text-amber-800">
                    Anda membutuhkan minimal 2 dompet untuk melakukan transfer antar dompet.
                    <a href="{{ route('wallets.create') }}" class="mt-2 inline-block font-semibold underline">+ Tambah Dompet</a>
                </div>
            @else
                <form method="POST" action="{{ route('transfers.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="from_wallet_id" value="Dari Dompet" />
                        <select id="from_wallet_id" name="from_wallet_id" required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Dompet Asal --</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}" @selected(old('from_wallet_id') == $wallet->id)>
                                    {{ $wallet->name }} ({{ \App\Support\Currency::format($wallet->balance) }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('from_wallet_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="to_wallet_id" value="Ke Dompet" />
                        <select id="to_wallet_id" name="to_wallet_id" required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Dompet Tujuan --</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}" @selected(old('to_wallet_id') == $wallet->id)>
                                    {{ $wallet->name }} ({{ \App\Support\Currency::format($wallet->balance) }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('to_wallet_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="amount" value="Nominal (Rp)" />
                        <x-text-input id="amount" name="amount" type="number" step="0.01" min="1" class="mt-1 block w-full"
                                      :value="old('amount')" required />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="transfer_date" value="Tanggal Transfer" />
                        <x-text-input id="transfer_date" name="transfer_date" type="date" class="mt-1 block w-full"
                                      :value="old('transfer_date', now()->toDateString())" required />
                        <x-input-error :messages="$errors->get('transfer_date')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="note" value="Catatan (Opsional)" />
                        <textarea id="note" name="note" rows="2"
                                  class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                  placeholder="Contoh: Tarik tunai ATM">{{ old('note') }}</textarea>
                        <x-input-error :messages="$errors->get('note')" class="mt-2" />
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                        Proses Transfer
                    </button>
                </form>
            @endif
        </div>

        <!-- Transfer History -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Transfer</h2>

            @if ($transfers->isEmpty())
                <p class="mt-6 text-center text-sm text-slate-500">Belum ada riwayat transfer antar dompet.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4">Tanggal</th>
                                <th class="py-3 pr-4">Alur Dana</th>
                                <th class="py-3 pr-4 text-right">Nominal</th>
                                <th class="py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transfers as $transfer)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                        {{ $transfer->transfer_date->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <div class="font-medium text-slate-900">
                                            {{ $transfer->fromWallet->name }} &rarr; {{ $transfer->toWallet->name }}
                                        </div>
                                        @if ($transfer->note)
                                            <div class="text-xs text-slate-500">{{ $transfer->note }}</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-right font-semibold text-slate-900">
                                        {{ \App\Support\Currency::format($transfer->amount) }}
                                    </td>
                                    <td class="whitespace-nowrap py-3 text-right">
                                        <form method="POST" action="{{ route('transfers.destroy', $transfer) }}"
                                              onsubmit="return confirm('Batalkan & hapus transfer ini? Saldo dompet akan dikembalikan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $transfers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

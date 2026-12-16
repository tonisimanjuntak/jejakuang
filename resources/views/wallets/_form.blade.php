@csrf
@if (isset($wallet))
    @method('PUT')
@endif

<div class="space-y-4">
    <div>
        <x-input-label for="name" value="Nama Dompet" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                      :value="old('name', $wallet->name ?? '')" placeholder="Contoh: Tunai, BCA, GoPay" required maxlength="50" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="balance" :value="isset($wallet) ? 'Saldo Saat Ini (Rp)' : 'Saldo Awal (Rp)'" />
        <x-text-input id="balance" name="balance" type="number" step="0.01" class="mt-1 block w-full"
                      :value="old('balance', $wallet->balance ?? 0)" required />
        <p class="mt-1 text-xs text-slate-500">Saldo akan otomatis bertambah atau berkurang saat Anda mencatat transaksi atau transfer.</p>
        <x-input-error :messages="$errors->get('balance')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('wallets.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
            Batal
        </a>
        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
            {{ isset($wallet) ? 'Simpan Perubahan' : 'Simpan Dompet' }}
        </button>
    </div>
</div>

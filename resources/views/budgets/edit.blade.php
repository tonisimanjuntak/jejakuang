<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Edit Anggaran</h1>
    </x-slot>

    <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 rounded-xl bg-slate-50 p-4 text-sm">
            <div class="font-semibold text-slate-900">{{ $budget->category->name }}</div>
            <div class="text-xs text-slate-500">
                Periode: {{ \Carbon\Carbon::createFromDate($budget->year, $budget->month, 1)->translatedFormat('F Y') }}
            </div>
        </div>

        <form method="POST" action="{{ route('budgets.update', $budget) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="amount_limit" value="Batas Anggaran (Rp)" />
                <x-text-input id="amount_limit" name="amount_limit" type="number" step="0.01" min="1"
                              class="mt-1 block w-full" :value="old('amount_limit', $budget->amount_limit)" required />
                <x-input-error :messages="$errors->get('amount_limit')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('budgets.index', ['month' => $budget->month, 'year' => $budget->year]) }}"
                   class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Kategori Transaksi</h1>
    </x-slot>

    <!-- Add Custom Category -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Tambah Kategori Custom</h2>
        <p class="mt-1 text-xs text-slate-500">Kategori bawaan sistem tersedia otomatis. Anda dapat menambahkan kategori tambahan milik Anda sendiri.</p>

        <form method="POST" action="{{ route('categories.store') }}" class="mt-4 grid gap-4 sm:grid-cols-4 sm:items-end">
            @csrf

            <div class="sm:col-span-2">
                <x-input-label for="name" value="Nama Kategori" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')"
                              placeholder="Contoh: Cicilan KPR, Royalti" required maxlength="50" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="type" value="Jenis" />
                <select id="type" name="type" required
                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="expense" @selected(old('type', 'expense') === 'expense')>Pengeluaran</option>
                    <option value="income" @selected(old('type') === 'income')>Penerimaan</option>
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-1" />
            </div>

            <div>
                <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                    + Tambah
                </button>
            </div>
        </form>
    </div>

    <!-- Lists -->
    <div class="grid gap-6 lg:grid-cols-2">
        @include('categories._list', [
            'heading' => 'Kategori Penerimaan',
            'items' => $incomeCategories,
            'badgeClass' => 'bg-emerald-50 text-emerald-700',
        ])

        @include('categories._list', [
            'heading' => 'Kategori Pengeluaran',
            'items' => $expenseCategories,
            'badgeClass' => 'bg-rose-50 text-rose-700',
        ])
    </div>
</x-app-layout>

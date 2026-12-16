<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Catat Transaksi Baru</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('transactions.store') }}">
            @include('transactions._form')
        </form>
    </div>
</x-app-layout>

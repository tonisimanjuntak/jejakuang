<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Edit Transaksi</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('transactions.update', $transaction) }}">
            @include('transactions._form', ['transaction' => $transaction])
        </form>
    </div>
</x-app-layout>

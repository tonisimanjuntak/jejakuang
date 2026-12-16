<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-800">Edit Dompet</h1>
    </x-slot>

    <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('wallets.update', $wallet) }}">
            @include('wallets._form', ['wallet' => $wallet])
        </form>
    </div>
</x-app-layout>

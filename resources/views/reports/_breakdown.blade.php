<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>

    @if ($items->isEmpty())
        <p class="mt-4 text-sm text-slate-500">Tidak ada data pada periode ini.</p>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-2.5 pr-4">Kategori</th>
                        <th class="py-2.5 pr-4 text-right">Transaksi</th>
                        <th class="py-2.5 pr-4 text-right">Porsi</th>
                        <th class="py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $row)
                        <tr>
                            <td class="py-2.5 pr-4 font-medium text-slate-800">{{ $row['category_name'] }}</td>
                            <td class="py-2.5 pr-4 text-right text-slate-500">{{ $row['count'] }}</td>
                            <td class="py-2.5 pr-4 text-right text-slate-600">{{ $row['percentage'] }}%</td>
                            <td class="py-2.5 text-right font-semibold {{ $amountClass }}">{{ \App\Support\Currency::format($row['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

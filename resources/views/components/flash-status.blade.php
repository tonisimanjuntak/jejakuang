@php
    $alerts = [
        'success' => ['bg' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'message' => session('success')],
        'error'   => ['bg' => 'bg-rose-50 border-rose-200 text-rose-800', 'message' => session('error')],
        'warning' => ['bg' => 'bg-amber-50 border-amber-200 text-amber-800', 'message' => session('warning')],
        'status'  => ['bg' => 'bg-sky-50 border-sky-200 text-sky-800', 'message' => session('status')],
    ];
@endphp

@foreach ($alerts as $type => $alert)
    @if ($alert['message'])
        <div x-data="{ show: true }" x-show="show" x-transition
             class="mb-4 flex items-center justify-between rounded-xl border px-4 py-3 text-sm {{ $alert['bg'] }}">
            <span>{{ $alert['message'] }}</span>
            <button type="button" @click="show = false" class="ml-4 font-semibold opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
        </div>
    @endif
@endforeach

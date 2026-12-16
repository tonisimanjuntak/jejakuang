<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
        <h2 class="text-base font-semibold text-slate-900">{{ $heading }}</h2>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
            {{ $items->count() }} kategori
        </span>
    </div>

    @if ($items->isEmpty())
        <p class="mt-4 text-sm text-slate-500">Belum ada kategori.</p>
    @else
        <ul class="mt-4 divide-y divide-slate-100">
            @foreach ($items as $category)
                <li class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-2.5">
                        <span class="font-medium text-slate-800">{{ $category->name }}</span>
                        @if ($category->isSystemDefault())
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                Bawaan Sistem
                            </span>
                        @else
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                Custom
                            </span>
                        @endif
                    </div>

                    @if (! $category->isSystemDefault())
                        <div class="flex items-center gap-2">
                            <a href="{{ route('categories.edit', $category) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  onsubmit="return confirm('Hapus kategori {{ addslashes($category->name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>

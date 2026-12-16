<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'JejakUang') }} — Kontrol Keuangan Bulanan</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900">
        <div class="min-h-screen flex flex-col">
            <!-- Navbar -->
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <a href="/" class="flex items-center gap-2.5">
                        <x-application-logo class="h-9 w-9" />
                        <span class="text-lg font-bold tracking-tight text-slate-900">JejakUang</span>
                    </a>

                    <div class="flex items-center gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                                Buka Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-xl px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 transition">
                                Masuk
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                                    Daftar Gratis
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>
            </header>

            <!-- Hero -->
            <main class="flex-1">
                <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-24">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            Manajemen Keuangan Pribadi
                        </span>
                        <h1 class="mt-4 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
                            Catat penerimaan, pantau pengeluaran, dan jaga anggaran bulanan Anda.
                        </h1>
                        <p class="mt-4 text-lg text-slate-600">
                            JejakUang membantu Anda melacak arus kas dari setiap dompet, mengelompokkan transaksi per kategori, dan memantau batas anggaran secara real-time.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition">
                                    Masuk ke Dashboard
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition">
                                    Mulai Catat Sekarang
                                </a>
                                <a href="{{ route('login') }}" class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                                    Sudah Punya Akun
                                </a>
                            @endauth
                        </div>
                    </div>

                    <!-- Feature Cards -->
                    <div class="mt-16 grid gap-6 sm:grid-cols-3">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 font-bold">Rp</div>
                            <h2 class="mt-4 text-base font-semibold text-slate-900">Penerimaan &amp; Pengeluaran</h2>
                            <p class="mt-2 text-sm text-slate-600">Catat setiap transaksi bulanan lengkap dengan tanggal, kategori, dompet, dan catatan.</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 font-bold">%</div>
                            <h2 class="mt-4 text-base font-semibold text-slate-900">Penganggaran Bulanan</h2>
                            <p class="mt-2 text-sm text-slate-600">Tetapkan batas budget per kategori dan dapatkan indikator visual sebelum pengeluaran melebihi batas.</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 font-bold">&#8644;</div>
                            <h2 class="mt-4 text-base font-semibold text-slate-900">Multi Dompet &amp; Transfer</h2>
                            <p class="mt-2 text-sm text-slate-600">Kelola saldo di berbagai dompet (Tunai, Bank, E-Wallet) serta catat pemindahan dana antar dompet.</p>
                        </div>
                    </div>
                </section>
            </main>

            <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} JejakUang. Dibangun dengan Laravel 10.
            </footer>
        </div>
    </body>
</html>

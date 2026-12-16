<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'JejakUang') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-gradient-to-br from-slate-50 via-emerald-50/40 to-slate-100">
            <div class="text-center">
                <a href="/" class="inline-flex flex-col items-center gap-2">
                    <x-application-logo class="h-14 w-14 shadow-sm rounded-2xl" />
                    <span class="text-xl font-bold tracking-tight text-slate-900">JejakUang</span>
                </a>
                <p class="mt-1 text-xs text-slate-500">Catat arus kas &amp; kendalikan anggaran bulanan Anda</p>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white border border-slate-200/80 shadow-sm overflow-hidden rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>

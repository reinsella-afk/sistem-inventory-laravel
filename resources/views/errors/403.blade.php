<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak (403) — {{ config('app.name', 'BloomStock') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FFFBF7] text-slate-800 flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-3xl bg-white border border-pink-100 shadow-soft-warm p-8 text-center">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-gradient-soft text-pink-600">
            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <span class="inline-block rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-600 border border-rose-200">
            403 • Akses Dibatasi
        </span>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">Izin Peran Tidak Mencukupi</h1>
        <p class="mt-2 text-sm text-slate-500">
            {{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki izin untuk mengakses fitur ini.' }}
        </p>
        @auth
            <p class="mt-3 text-xs text-slate-400">
                Masuk sebagai <span class="font-semibold text-slate-600">{{ auth()->user()->name }}</span> ({{ auth()->user()->roleLabel() }})
            </p>
        @endauth
        <div class="mt-6 flex items-center justify-center gap-3">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-gradient px-5 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>

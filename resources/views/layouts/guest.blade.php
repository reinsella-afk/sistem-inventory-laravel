<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') — {{ config('app.name', 'BloomStock') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FFFBF7] text-slate-800 antialiased selection:bg-pink-200 selection:text-pink-900">
    <div class="relative min-h-screen flex items-center justify-center px-4 py-10 overflow-hidden">
        <!-- Soft pink & peach ambient background -->
        <div class="pointer-events-none absolute -top-32 -left-32 h-96 w-96 rounded-full bg-[#F472B6]/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -right-32 h-96 w-96 rounded-full bg-[#FB923C]/20 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-[34rem] w-[34rem] rounded-full bg-gradient-to-tr from-[#F472B6]/10 to-[#FB923C]/10 blur-3xl"></div>

        <div class="relative w-full max-w-md">
            <!-- Brand Header -->
            <div class="mb-7 text-center">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3 group">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-gradient text-white shadow-soft-warm transition-transform duration-200 group-hover:scale-105">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </span>
                    <div class="text-left">
                        <span class="block text-xl font-extrabold tracking-tight text-slate-900">BloomStock</span>
                        <span class="block text-xs font-medium text-slate-500">Sistem Manajemen Inventory</span>
                    </div>
                </a>
            </div>

            <!-- Card -->
            <div class="rounded-3xl bg-white/95 backdrop-blur border border-pink-100/90 shadow-soft-warm p-7 sm:p-8">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} {{ config('app.name', 'BloomStock') }}. Sistem Manajemen Inventory Terpadu.
            </p>
        </div>
    </div>

    @stack('scripts')
</body>
</html>

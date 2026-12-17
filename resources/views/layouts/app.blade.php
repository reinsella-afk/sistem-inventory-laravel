<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'BloomStock') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FFFBF7] text-slate-800 antialiased selection:bg-pink-200 selection:text-pink-900">
    @php
        $currentUser = auth()->user();
    @endphp

    <div class="min-h-screen flex">
        <!-- Mobile Sidebar Backdrop -->
        <div
            id="sidebar-backdrop"
            class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Left Sidebar -->
        <aside
            id="app-sidebar"
            class="fixed inset-y-0 left-0 z-40 w-68 -translate-x-full lg:translate-x-0 lg:static lg:inset-auto flex flex-col bg-white border-r border-pink-100/90 transition-transform duration-200 ease-out"
        >
            <!-- Brand Logo -->
            <div class="h-16 flex items-center justify-between px-5 border-b border-pink-100/80">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-gradient text-white shadow-soft-warm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </span>
                    <div>
                        <span class="block text-base font-extrabold tracking-tight text-slate-900">BloomStock</span>
                        <span class="block text-[11px] font-medium text-slate-400">Inventory System</span>
                    </div>
                </a>
                <button
                    type="button"
                    id="close-sidebar-btn"
                    aria-label="Tutup menu"
                    class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-pink-50 hover:text-slate-600"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-6">
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu Utama</p>
                    <ul class="space-y-1.5">
                        <li>
                            <a
                                href="{{ route('dashboard') }}"
                                class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                            >
                                <span class="flex items-center gap-3">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span>Dashboard</span>
                                </span>
                                <span class="h-2 w-2 rounded-full bg-white/80"></span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Master Data (Tahap 2) -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Master Data
                    </p>
                    <ul class="space-y-1">
                        <li>
                            <a
                                href="{{ route('items.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('items.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                                <span>{{ $currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']) ? 'Data Barang' : 'Katalog Barang' }}</span>
                            </a>
                        </li>

                        @if ($currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
                            <li>
                                <a
                                    href="{{ route('categories.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('categories.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    <span>Kategori Barang</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('units.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('units.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                                    </svg>
                                    <span>Satuan Barang</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('suppliers.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('suppliers.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <span>Data Supplier</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('locations.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('locations.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Lokasi / Gudang</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>

                @if ($currentUser->hasRole('admin'))
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Administrasi
                        </p>
                        <ul class="space-y-1">
                            <li>
                                <a
                                    href="{{ route('users.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('users.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span>Manajemen Pengguna</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <!-- Transaksi & Stok (Tahap 3) -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Transaksi &amp; Stok
                    </p>
                    <ul class="space-y-1">
                        @if ($currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
                            <li>
                                <a
                                    href="{{ route('incoming-transactions.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('incoming-transactions.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                    <span>Barang Masuk</span>
                                </a>
                            </li>
                        @endif

                        <li>
                            <a
                                href="{{ route('outgoing-requests.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('outgoing-requests.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                                </svg>
                                <span>Barang Keluar</span>
                            </a>
                        </li>

                        <li>
                            <a
                                href="{{ route('stock.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('stock.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                </svg>
                                <span>Manajemen Stok</span>
                            </a>
                        </li>

                        @if ($currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
                            <li>
                                <a
                                    href="{{ route('stock-opnames.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('stock-opnames.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                    <span>Stock Opname</span>
                                </a>
                            </li>
                        @endif
                <!-- Laporan & Sistem (Tahap 4) -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Laporan &amp; Sistem
                    </p>
                    <ul class="space-y-1">
                        @if ($currentUser->hasAnyRole(['admin', 'manajer']))
                            <li>
                                <a
                                    href="{{ route('reports.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('reports.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Laporan</span>
                                </a>
                            </li>
                        @endif

                        <li>
                            <a
                                href="{{ route('notifications.index') }}"
                                class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('notifications.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                            >
                                <span class="flex items-center gap-3">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    <span>Notifikasi</span>
                                </span>
                                @if (($unreadNotificationsCount ?? 0) > 0)
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ request()->routeIs('notifications.*') ? 'bg-white text-pink-600' : 'bg-brand-gradient text-white' }}">
                                        {{ $unreadNotificationsCount }}
                                    </span>
                                @endif
                            </a>
                        </li>

                        @if ($currentUser->hasAnyRole(['admin', 'manajer']))
                            <li>
                                <a
                                    href="{{ route('audit-logs.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('audit-logs.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Audit Log</span>
                                </a>
                            </li>
                        @endif

                        @if ($currentUser->hasRole('admin'))
                            <li>
                                <a
                                    href="{{ route('settings.index') }}"
                                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('settings.*') ? 'bg-brand-gradient text-white shadow-soft-warm' : 'text-slate-600 hover:bg-pink-50/70' }} transition"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Pengaturan Sistem</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </nav>

            <!-- Sidebar Bottom User & Logout -->
            <div class="p-4 border-t border-pink-100/80 space-y-3">
                <div class="rounded-2xl bg-[#FFFBF7] border border-pink-100 p-3.5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-gradient text-xs font-bold text-white">
                            {{ $currentUser->initials() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $currentUser->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $currentUser->roleLabel() }}</p>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    data-open-logout-modal
                    class="w-full flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-100/80 transition cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header -->
            <header class="sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-pink-100/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        id="open-sidebar-btn"
                        aria-label="Buka menu navigasi"
                        class="lg:hidden rounded-xl border border-pink-100 bg-[#FFFBF7] p-2 text-slate-600 hover:bg-pink-50"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-bold text-slate-900">@yield('header_title', 'Dashboard Inventory')</h1>
                        <p class="hidden sm:block text-xs text-slate-400">@yield('header_subtitle', 'Ringkasan stok, transaksi, dan aktivitas gudang')</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Active Role Pill -->
                    <span class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-brand-gradient-soft border border-pink-200/60 px-3 py-1 text-xs font-bold text-pink-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-gradient"></span>
                        {{ $currentUser->roleLabel() }}
                    </span>

                    <!-- Notifications Center Link -->
                    <a
                        href="{{ route('notifications.index') }}"
                        title="Pusat Notifikasi ({{ $unreadNotificationsCount ?? 0 }} belum dibaca)"
                        class="relative rounded-xl border border-pink-100 bg-[#FFFBF7] p-2 text-slate-600 hover:border-[#F472B6] hover:text-pink-600 transition"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if (($unreadNotificationsCount ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-gradient px-1 text-[10px] font-bold text-white">
                                {{ $unreadNotificationsCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Low Stock Alert Modal Button (Role-Restricted) -->
                    @if ($currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
                        <button
                            type="button"
                            id="header-alert-btn"
                            title="Ringkasan barang stok minimum"
                            class="relative rounded-xl border border-orange-100 bg-[#FFFBF7] p-2 text-slate-600 hover:border-[#FB923C] hover:text-orange-600 transition cursor-pointer"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            @if (($summary['lowStockCount'] ?? 0) > 0)
                                <span class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-orange-500 px-1 text-[10px] font-bold text-white">
                                    {{ $summary['lowStockCount'] }}
                                </span>
                            @endif
                        </button>
                    @endif

                    <!-- User Menu Dropdown -->
                    <div class="relative">
                        <button
                            type="button"
                            id="user-menu-btn"
                            class="flex items-center gap-2.5 rounded-xl border border-pink-100 bg-[#FFFBF7] pl-2 pr-3 py-1.5 hover:border-[#F472B6] transition cursor-pointer"
                        >
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-gradient text-xs font-bold text-white">
                                {{ $currentUser->initials() }}
                            </span>
                            <span class="hidden sm:block text-left">
                                <span class="block text-xs font-bold text-slate-800 leading-tight">{{ $currentUser->name }}</span>
                                <span class="block text-[11px] text-slate-400 leading-tight">{{ $currentUser->department ?: $currentUser->roleLabel() }}</span>
                            </span>
                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            id="user-menu-dropdown"
                            class="hidden absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-pink-100 shadow-soft-warm p-2 z-30"
                        >
                            <div class="px-3 py-2 border-b border-pink-50">
                                <p class="text-xs font-bold text-slate-800">{{ $currentUser->name }}</p>
                                <p class="text-[11px] text-slate-400 truncate">{{ $currentUser->email }}</p>
                                <span class="mt-1.5 inline-block rounded-full bg-brand-gradient-soft px-2 py-0.5 text-[10px] font-bold text-pink-700">
                                    Role: {{ $currentUser->roleLabel() }}
                                </span>
                            </div>
                            <button
                                type="button"
                                data-open-logout-modal
                                class="mt-1.5 w-full flex items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Keluar dari Akun</span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6">
                @if (session('status'))
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm text-emerald-800 shadow-xs">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-800 shadow-xs">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div
        id="logout-confirm-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="logout-modal-title"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div id="logout-modal-overlay" class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"></div>

        <div class="relative w-full max-w-sm rounded-3xl bg-white border border-pink-100 shadow-soft-warm p-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-gradient-soft text-pink-600">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </div>

            <h2 id="logout-modal-title" class="text-lg font-bold text-slate-900">Konfirmasi Keluar</h2>
            <p class="mt-2 text-sm text-slate-500">
                Apakah Anda yakin ingin keluar dari sesi akun <span class="font-semibold text-slate-700">{{ $currentUser->name }}</span>?
            </p>

            <div class="mt-6 flex items-center gap-3">
                <button
                    type="button"
                    id="cancel-logout-btn"
                    class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer"
                    >
                        Ya, Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal (Shared across CRUD pages) -->
    <div
        id="delete-confirm-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-modal-title"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div id="delete-modal-overlay" class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"></div>

        <div class="relative w-full max-w-sm rounded-3xl bg-white border border-rose-100 shadow-soft-warm p-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>

            <h2 id="delete-modal-title" class="text-lg font-bold text-slate-900">Konfirmasi Hapus Data</h2>
            <p class="mt-2 text-sm text-slate-500">
                Apakah Anda yakin ingin menghapus <span id="delete-modal-target" class="font-bold text-slate-800">data ini</span>? Tindakan ini akan dicatat ke audit log.
            </p>

            <div class="mt-6 flex items-center gap-3">
                <button
                    type="button"
                    id="cancel-delete-btn"
                    class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <form id="delete-confirm-form" method="POST" action="#" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-rose-700 transition cursor-pointer"
                    >
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert Modal (for Admin, Manajer, Petugas Gudang) -->
    @if ($currentUser->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
        <div
            id="low-stock-modal"
            role="dialog"
            aria-modal="true"
            class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div id="low-stock-overlay" class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-lg rounded-3xl bg-white border border-orange-100 shadow-soft-warm p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-orange-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Peringatan Stok Minimum</h3>
                            <p class="text-xs text-slate-400">Daftar barang dengan stok di bawah atau sama dengan batas minimum</p>
                        </div>
                    </div>
                    <button type="button" id="close-low-stock-btn" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div id="low-stock-modal-body" class="max-h-72 overflow-y-auto space-y-2.5">
                    <p class="text-sm text-slate-400 text-center py-6">Memuat data stok minimum...</p>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mobile sidebar toggle
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openSidebarBtn = document.getElementById('open-sidebar-btn');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');

            const setSidebarOpen = (open) => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
            };

            openSidebarBtn?.addEventListener('click', () => setSidebarOpen(true));
            closeSidebarBtn?.addEventListener('click', () => setSidebarOpen(false));
            backdrop?.addEventListener('click', () => setSidebarOpen(false));

            // User dropdown menu
            const userMenuBtn = document.getElementById('user-menu-btn');
            const userMenuDropdown = document.getElementById('user-menu-dropdown');

            userMenuBtn?.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenuDropdown?.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (userMenuDropdown && !userMenuDropdown.contains(e.target) && !userMenuBtn?.contains(e.target)) {
                    userMenuDropdown.classList.add('hidden');
                }
            });

            // Logout confirmation modal
            const logoutModal = document.getElementById('logout-confirm-modal');
            const logoutOverlay = document.getElementById('logout-modal-overlay');
            const cancelLogoutBtn = document.getElementById('cancel-logout-btn');

            const setLogoutModalOpen = (open) => {
                logoutModal?.classList.toggle('hidden', !open);
                if (open) {
                    userMenuDropdown?.classList.add('hidden');
                }
            };

            document.querySelectorAll('[data-open-logout-modal]').forEach((trigger) => {
                trigger.addEventListener('click', () => setLogoutModalOpen(true));
            });

            cancelLogoutBtn?.addEventListener('click', () => setLogoutModalOpen(false));
            logoutOverlay?.addEventListener('click', () => setLogoutModalOpen(false));

            // Low-stock modal
            const alertBtn = document.getElementById('header-alert-btn');
            const lowStockModal = document.getElementById('low-stock-modal');
            const lowStockOverlay = document.getElementById('low-stock-overlay');
            const closeLowStockBtn = document.getElementById('close-low-stock-btn');
            const lowStockBody = document.getElementById('low-stock-modal-body');

            const setLowStockModalOpen = (open) => lowStockModal?.classList.toggle('hidden', !open);

            alertBtn?.addEventListener('click', async () => {
                setLowStockModalOpen(true);
                if (!lowStockBody) return;
                lowStockBody.innerHTML = '<p class="text-sm text-slate-400 text-center py-6">Memuat data stok minimum...</p>';
                try {
                    const res = await fetch('{{ route('dashboard.low-stock') }}', {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (!data.items || data.items.length === 0) {
                        lowStockBody.innerHTML = '<p class="text-sm text-emerald-600 text-center py-6">Semua stok barang berada di atas batas minimum.</p>';
                        return;
                    }
                    lowStockBody.innerHTML = data.items.map((item) => `
                        <div class="flex items-center justify-between rounded-2xl border border-orange-100 bg-[#FFFBF7] px-4 py-3">
                            <div>
                                <p class="text-sm font-bold text-slate-800">${item.name}</p>
                                <p class="text-xs text-slate-400">${item.sku} • ${item.category}</p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-700">
                                    ${item.stock} ${item.unit}
                                </span>
                                <p class="text-[11px] text-slate-400 mt-0.5">Min: ${item.min_stock} ${item.unit}</p>
                            </div>
                        </div>
                    `).join('');
                } catch {
                    lowStockBody.innerHTML = '<p class="text-sm text-rose-600 text-center py-6">Gagal memuat data stok minimum.</p>';
                }
            });

            closeLowStockBtn?.addEventListener('click', () => setLowStockModalOpen(false));
            lowStockOverlay?.addEventListener('click', () => setLowStockModalOpen(false));

            // Shared Delete Confirmation Modal
            const deleteModal = document.getElementById('delete-confirm-modal');
            const deleteOverlay = document.getElementById('delete-modal-overlay');
            const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
            const deleteForm = document.getElementById('delete-confirm-form');
            const deleteTargetLabel = document.getElementById('delete-modal-target');

            const setDeleteModalOpen = (open) => deleteModal?.classList.toggle('hidden', !open);

            document.querySelectorAll('[data-delete-url]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (deleteForm) {
                        deleteForm.setAttribute('action', btn.dataset.deleteUrl || '#');
                    }
                    if (deleteTargetLabel) {
                        deleteTargetLabel.textContent = btn.dataset.deleteLabel || 'data ini';
                    }
                    setDeleteModalOpen(true);
                });
            });

            cancelDeleteBtn?.addEventListener('click', () => setDeleteModalOpen(false));
            deleteOverlay?.addEventListener('click', () => setDeleteModalOpen(false));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    setLogoutModalOpen(false);
                    setLowStockModalOpen(false);
                    setDeleteModalOpen(false);
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>

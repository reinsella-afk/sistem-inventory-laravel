@extends('layouts.app')

@section('title', 'Notifikasi')
@section('header_title', 'Pusat Notifikasi')
@section('header_subtitle', 'Peringatan stok di bawah batas minimum dan pemberitahuan transaksi terbaru')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Notifikasi Anda</h2>
            <p class="text-sm text-slate-500 mt-0.5">{{ $unreadCount }} notifikasi belum dibaca</p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-xs font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Tandai Semua Sudah Dibaca</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Active Low Stock Alert Panel -->
    @if ($lowStockItems->isNotEmpty())
        <div class="mb-6 rounded-3xl bg-white border border-rose-100 p-5 shadow-soft-warm">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                    <h3 class="text-sm font-extrabold text-slate-900">Peringatan Aktif: {{ $lowStockItems->count() }} Barang di Batas/Bawah Stok Minimum</h3>
                </div>
                <a href="{{ route('stock.index', ['status' => 'low']) }}" class="text-xs font-bold text-pink-600 hover:underline">Lihat Semua &rarr;</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach ($lowStockItems->take(6) as $item)
                    <a href="{{ route('items.stock-card', $item) }}" class="flex items-center justify-between rounded-2xl bg-[#FFFBF7] border border-orange-100 px-3.5 py-2.5 hover:border-pink-300 transition">
                        <div class="min-w-0 pr-2">
                            <p class="truncate text-xs font-bold text-slate-800">{{ $item->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $item->sku }} • Min {{ $item->min_stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700 tabular-nums">
                            {{ $item->stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Filter -->
    <form method="GET" action="{{ route('notifications.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Status Baca</option>
                    <option value="unread" @selected($filters['status'] === 'unread')>Belum Dibaca</option>
                    <option value="read" @selected($filters['status'] === 'read')>Sudah Dibaca</option>
                </select>
            </div>
            <div class="md:col-span-5">
                <select name="type" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Jenis Notifikasi</option>
                    <option value="low_stock" @selected($filters['type'] === 'low_stock')>Peringatan Stok Minimum</option>
                    <option value="transaction_in" @selected($filters['type'] === 'transaction_in')>Transaksi Barang Masuk</option>
                    <option value="transaction_out" @selected($filters['type'] === 'transaction_out')>Transaksi Barang Keluar</option>
                    <option value="outgoing_request" @selected($filters['type'] === 'outgoing_request')>Permintaan Barang Keluar</option>
                    <option value="stock_opname" @selected($filters['type'] === 'stock_opname')>Stock Opname</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
            </div>
        </div>
    </form>

    <!-- Notifications List -->
    <div class="space-y-3">
        @forelse ($notifications as $notif)
            @php
                $typeBadge = match ($notif->type) {
                    'low_stock' => ['label' => 'Stok Minimum', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                    'transaction_in' => ['label' => 'Barang Masuk', 'class' => 'bg-pink-50 text-pink-700 border-pink-200'],
                    'transaction_out' => ['label' => 'Barang Keluar', 'class' => 'bg-orange-50 text-orange-700 border-orange-200'],
                    'stock_opname' => ['label' => 'Stock Opname', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                    default => ['label' => 'Permintaan', 'class' => 'bg-pink-50 text-pink-700 border-pink-200'],
                };
            @endphp
            <div class="rounded-3xl border p-5 shadow-soft-warm transition {{ $notif->is_read ? 'bg-white/75 border-slate-100' : 'bg-white border-pink-200 ring-1 ring-pink-100' }}">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if (! $notif->is_read)
                                <span class="h-2.5 w-2.5 rounded-full bg-brand-gradient"></span>
                            @endif
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $typeBadge['class'] }}">
                                {{ $typeBadge['label'] }}
                            </span>
                            <span class="text-xs text-slate-400">{{ $notif->created_at?->diffForHumans() }}</span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900">{{ $notif->title }}</h3>
                        <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($notif->link)
                            <a href="{{ $notif->link }}" class="rounded-xl border border-pink-200 bg-pink-50/70 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition">
                                Buka
                            </a>
                        @endif

                        @if (! $notif->is_read)
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                <button type="submit" class="rounded-xl bg-brand-gradient px-3 py-1.5 text-xs font-bold text-white hover:opacity-95 transition cursor-pointer">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @else
                            <span class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400">
                                Sudah Dibaca
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-3xl bg-white border border-pink-100 p-10 text-center text-sm text-slate-400 shadow-soft-warm">
                Belum ada notifikasi untuk Anda saat ini.
            </div>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
@endsection

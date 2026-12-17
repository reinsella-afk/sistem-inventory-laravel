@extends('layouts.app')

@section('title', 'Master Data Barang')
@section('header_title', 'Master Data Barang')
@section('header_subtitle', 'Kelola daftar barang, batas stok minimum, lokasi penyimpanan, dan kartu stok')

@section('content')
    @php
        $canManage = auth()->user()->hasAnyRole(['admin', 'manajer', 'petugas_gudang']);
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Barang Inventory</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $items->total() }} SKU terdaftar</p>
        </div>
        @if ($canManage)
            <a
                href="{{ route('items.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Barang</span>
            </a>
        @endif
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="{{ route('items.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-4">
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari kode SKU atau nama barang..."
                    class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15"
                >
            </div>
            <div class="md:col-span-2">
                <select name="category_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="location_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Lokasi</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) $filters['location_id'] === (string) $loc->id)>{{ $loc->warehouse }} ({{ $loc->rack }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="stock_status" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Status Stok</option>
                    <option value="low" @selected($filters['stock_status'] === 'low')>Stok Minimum</option>
                    <option value="safe" @selected($filters['stock_status'] === 'safe')>Stok Aman</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['category_id'] !== '' || $filters['location_id'] !== '' || $filters['stock_status'] !== '')
                    <a href="{{ route('items.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-pink-100/80 text-sm">
                <thead class="bg-[#FFFBF7]">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode & Nama Barang</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Stok / Min</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($items as $item)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $item->name }}</p>
                                <p class="text-xs font-semibold text-pink-600">{{ $item->sku }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full bg-pink-50 border border-pink-200 px-2.5 py-0.5 text-xs font-semibold text-pink-700">
                                    {{ $item->category?->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 tabular-nums">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold {{ $item->isLowStock() ? 'text-rose-600' : 'text-slate-800' }}">
                                        {{ number_format($item->stock) }} {{ $item->unit?->abbreviation ?? 'pcs' }}
                                    </span>
                                    @if ($item->isLowStock())
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">Min!</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-400">Batas min: {{ $item->min_stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                @if ($item->location)
                                    <p class="font-semibold text-slate-700 text-xs">{{ $item->location->warehouse }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $item->location->rack }} • {{ $item->location->location_name }}</p>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                <a
                                    href="{{ route('items.stock-card', $item) }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-pink-200 bg-pink-50/80 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition"
                                >
                                    Kartu Stok
                                </a>
                                @if ($canManage)
                                    <a
                                        href="{{ route('items.edit', $item) }}"
                                        class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-1.5 text-xs font-bold text-orange-700 hover:bg-orange-100 transition"
                                    >
                                        Ubah
                                    </a>
                                    <button
                                        type="button"
                                        data-delete-url="{{ route('items.destroy', $item) }}"
                                        data-delete-label="[{{ $item->sku }}] {{ $item->name }}"
                                        class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada barang yang sesuai dengan kriteria pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection

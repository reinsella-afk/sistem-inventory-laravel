@extends('layouts.app')

@section('title', 'Manajemen Stok')
@section('header_title', 'Manajemen Stok')
@section('header_subtitle', 'Pantau stok tersedia, batas stok minimum, status aman/menipis, dan kartu stok per barang')

@section('content')
    <!-- Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-2xl bg-white border border-pink-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Total SKU Barang</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900 tabular-nums">{{ number_format($stats['totalSku']) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-pink-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Total Unit Tersedia</p>
            <p class="mt-1 text-2xl font-extrabold text-pink-600 tabular-nums">{{ number_format($stats['totalUnits']) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-emerald-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Status Stok Aman</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-600 tabular-nums">{{ number_format($stats['safeCount']) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-rose-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Status Stok Menipis</p>
            <p class="mt-1 text-2xl font-extrabold text-rose-600 tabular-nums">{{ number_format($stats['lowCount']) }}</p>
        </div>
    </div>

    <!-- Search & Filter -->
    <form method="GET" action="{{ route('stock.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-4">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode SKU atau nama barang..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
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
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="safe" @selected($filters['status'] === 'safe')>Aman</option>
                    <option value="low" @selected($filters['status'] === 'low')>Menipis</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['category_id'] !== '' || $filters['location_id'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('stock.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Barang</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori &amp; Lokasi</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Stok Tersedia</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Stok Minimum</th>
                        <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-400">Status</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Kartu Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($items as $item)
                        @php
                            $unitAbbr = $item->unit?->abbreviation ?? 'pcs';
                            $isLow = $item->isLowStock();
                        @endphp
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $item->name }}</p>
                                <p class="text-xs font-semibold text-pink-600">{{ $item->sku }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs font-semibold text-slate-700">{{ $item->category?->name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $item->location?->displayLabel() ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold tabular-nums {{ $isLow ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ number_format($item->stock) }} {{ $unitAbbr }}
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-500 tabular-nums">
                                {{ number_format($item->min_stock) }} {{ $unitAbbr }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if ($isLow)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-xs font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Menipis
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aman
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('items.stock-card', $item) }}" class="inline-flex items-center rounded-lg border border-pink-200 bg-pink-50/80 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition">
                                    Lihat Kartu Stok
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada data stok barang yang ditemukan.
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

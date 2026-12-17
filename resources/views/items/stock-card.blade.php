@extends('layouts.app')

@section('title', 'Kartu Stok — ' . $item->name)
@section('header_title', 'Kartu Stok Barang')
@section('header_subtitle', 'Riwayat mutasi keluar-masuk dan saldo stok untuk ' . $item->name)

@section('content')
    @php
        $unitAbbr = $item->unit?->abbreviation ?? 'pcs';
    @endphp

    <div class="mb-5 flex items-center justify-between gap-4">
        <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Master Data Barang
        </a>

        @if (auth()->user()->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
            <a href="{{ route('items.edit', $item) }}" class="rounded-xl border border-orange-200 bg-orange-50/70 px-4 py-2 text-xs font-bold text-orange-700 hover:bg-orange-100 transition">
                Ubah Data Barang
            </a>
        @endif
    </div>

    <!-- Item Info Card -->
    <div class="rounded-3xl bg-white border border-pink-100/90 p-6 shadow-soft-warm mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="rounded-full bg-brand-gradient px-3 py-0.5 text-xs font-bold text-white">{{ $item->sku }}</span>
                    <span class="rounded-full bg-pink-50 border border-pink-200 px-3 py-0.5 text-xs font-semibold text-pink-700">{{ $item->category?->name ?? '-' }}</span>
                    @if ($item->isLowStock())
                        <span class="rounded-full bg-rose-100 px-3 py-0.5 text-xs font-bold text-rose-700">Stok Minimum</span>
                    @else
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-0.5 text-xs font-bold text-emerald-700">Stok Aman</span>
                    @endif
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900">{{ $item->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Lokasi: <span class="font-semibold text-slate-700">{{ $item->location?->displayLabel() ?? '-' }}</span> •
                    Batas Minimum: <span class="font-semibold text-slate-700">{{ number_format($item->min_stock) }} {{ $unitAbbr }}</span>
                </p>
            </div>

            <div class="grid grid-cols-3 gap-3 sm:min-w-[340px]">
                <div class="rounded-2xl bg-[#FFFBF7] border border-pink-100 p-3.5 text-center">
                    <p class="text-[11px] font-bold uppercase text-slate-400">Total Masuk</p>
                    <p class="mt-1 text-lg font-extrabold text-pink-600 tabular-nums">+{{ number_format($totalIn) }}</p>
                    <p class="text-[11px] text-slate-400">{{ $unitAbbr }}</p>
                </div>
                <div class="rounded-2xl bg-[#FFFBF7] border border-orange-100 p-3.5 text-center">
                    <p class="text-[11px] font-bold uppercase text-slate-400">Total Keluar</p>
                    <p class="mt-1 text-lg font-extrabold text-orange-600 tabular-nums">-{{ number_format($totalOut) }}</p>
                    <p class="text-[11px] text-slate-400">{{ $unitAbbr }}</p>
                </div>
                <div class="rounded-2xl bg-brand-gradient-soft border border-pink-200/70 p-3.5 text-center">
                    <p class="text-[11px] font-bold uppercase text-pink-700">Stok Akhir</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-900 tabular-nums">{{ number_format($item->stock) }}</p>
                    <p class="text-[11px] text-slate-500">{{ $unitAbbr }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Ledger -->
    <form method="GET" action="{{ route('items.stock-card', $item) }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-6">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode referensi, petugas, atau catatan..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <select name="type" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Mutasi (Masuk & Keluar)</option>
                    <option value="in" @selected($filters['type'] === 'in')>Barang Masuk</option>
                    <option value="out" @selected($filters['type'] === 'out')>Barang Keluar</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['type'] !== '')
                    <a href="{{ route('items.stock-card', $item) }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Ledger Table -->
    <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm overflow-hidden">
        <div class="px-6 py-4 border-b border-pink-100/80 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Riwayat Kartu Stok</h3>
            <span class="text-xs font-semibold text-slate-400">Saldo Awal Tercatat: {{ number_format($openingBalance) }} {{ $unitAbbr }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-pink-100/80 text-sm">
                <thead class="bg-[#FFFBF7]">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Tanggal</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Referensi</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Tipe</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Masuk</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Keluar</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Saldo Akhir</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Petugas & Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($ledger as $row)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                {{ $row['transacted_at']?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-xs text-slate-800">
                                {{ $row['reference_code'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($row['type'] === 'in')
                                    <span class="inline-flex rounded-full bg-pink-50 border border-pink-200 px-2.5 py-0.5 text-xs font-semibold text-pink-700">Masuk</span>
                                @else
                                    <span class="inline-flex rounded-full bg-orange-50 border border-orange-200 px-2.5 py-0.5 text-xs font-semibold text-orange-700">Keluar</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-pink-600 tabular-nums">
                                {{ $row['type'] === 'in' ? '+' . number_format($row['quantity']) : '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-orange-600 tabular-nums">
                                {{ $row['type'] === 'out' ? '-' . number_format($row['quantity']) : '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-extrabold text-slate-900 tabular-nums">
                                {{ number_format($row['balance_after']) }} {{ $unitAbbr }}
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs font-bold text-slate-700">{{ $row['user_name'] }}</p>
                                <p class="text-xs text-slate-400">{{ $row['notes'] ?: '-' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada mutasi stok yang tercatat untuk barang ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

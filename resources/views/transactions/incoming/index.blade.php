@extends('layouts.app')

@section('title', 'Transaksi Barang Masuk')
@section('header_title', 'Transaksi Barang Masuk')
@section('header_subtitle', 'Catat penerimaan barang dari supplier untuk menambah stok dan merekam mutasi otomatis')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Riwayat Barang Masuk</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $transactions->total() }} transaksi penerimaan tercatat</p>
        </div>
        <a
            href="{{ route('incoming-transactions.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Catat Barang Masuk</span>
        </a>
    </div>

    <!-- Search & Filter -->
    <form method="GET" action="{{ route('incoming-transactions.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-3">
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari kode referensi / barang..."
                    class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none"
                >
            </div>
            <div class="md:col-span-3">
                <select name="supplier_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $filters['supplier_id'] === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="item_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) $filters['item_id'] === (string) $item->id)>{{ $item->sku }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" title="Dari tanggal" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['supplier_id'] !== '' || $filters['item_id'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                    <a href="{{ route('incoming-transactions.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Tanggal & Referensi</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Barang</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Supplier</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Jumlah Masuk</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Petugas & Catatan</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Kartu Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($transactions as $tx)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="font-bold text-slate-800 text-xs">{{ $tx->reference_code }}</p>
                                <p class="text-xs text-slate-400 tabular-nums">{{ $tx->transacted_at?->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $tx->item?->name ?? '-' }}</p>
                                <p class="text-xs font-semibold text-pink-600">{{ $tx->item?->sku ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $tx->supplier?->name ?? '-' }}</td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <span class="inline-flex rounded-full bg-pink-50 border border-pink-200 px-3 py-0.5 text-xs font-extrabold text-pink-700 tabular-nums">
                                    +{{ number_format($tx->quantity) }} {{ $tx->item?->unit?->abbreviation ?? 'pcs' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs font-bold text-slate-700">{{ $tx->user?->name ?? 'Sistem' }}</p>
                                <p class="text-xs text-slate-400">{{ $tx->notes ?: '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if ($tx->item)
                                    <a href="{{ route('items.stock-card', $tx->item) }}" class="inline-flex items-center rounded-lg border border-pink-200 bg-pink-50/70 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition">
                                        Kartu Stok
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada transaksi barang masuk yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
@endsection

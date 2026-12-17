@extends('layouts.app')

@section('title', 'Catat Barang Masuk')
@section('header_title', 'Catat Transaksi Barang Masuk')
@section('header_subtitle', 'Stok barang dan mutasi kartu stok akan bertambah secara otomatis saat disimpan')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('incoming-transactions.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Riwayat Barang Masuk
        </a>

        <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('incoming-transactions.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="transacted_date" class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Masuk <span class="text-rose-500">*</span></label>
                        <input id="transacted_date" name="transacted_date" type="date" value="{{ old('transacted_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="supplier_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Supplier <span class="text-rose-500">*</span></label>
                        <select id="supplier_id" name="supplier_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Supplier --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="item_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Barang <span class="text-rose-500">*</span></label>
                        <select id="item_id" name="item_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Barang --</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) old('item_id') === (string) $item->id)>
                                    [{{ $item->sku }}] {{ $item->name }} (Stok: {{ $item->stock }} {{ $item->unit?->abbreviation ?? 'pcs' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="quantity" class="block text-sm font-semibold text-slate-700 mb-1.5">Jumlah Masuk <span class="text-rose-500">*</span></label>
                        <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-slate-700 mb-1.5">Catatan / Nomor PO</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Misal: Penerimaan PO-2026-102 kondisi lengkap" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">{{ old('notes') }}</textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('incoming-transactions.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        Simpan &amp; Tambah Stok
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

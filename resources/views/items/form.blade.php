@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Barang' : 'Tambah Barang')
@section('header_title', $isEdit ? 'Ubah Data Barang' : 'Tambah Barang Baru')
@section('header_subtitle', 'Lengkapi kode, nama, kategori, satuan, stok, dan lokasi penyimpanan')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Master Data Barang
        </a>

        <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-bold mb-1">Periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $isEdit ? route('items.update', $item) : route('items.store') }}" class="space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="sku" class="block text-sm font-semibold text-slate-700 mb-1.5">Kode Barang <span class="text-rose-500">*</span></label>
                        <input id="sku" name="sku" type="text" value="{{ old('sku', $item->sku) }}" required placeholder="ELK-004" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Barang <span class="text-rose-500">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $item->name) }}" required placeholder="Nama barang lengkap" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="category_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                        <select id="category_id" name="category_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) old('category_id', $item->category_id) === (string) $cat->id)>{{ $cat->code }} — {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="unit_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Satuan <span class="text-rose-500">*</span></label>
                        <select id="unit_id" name="unit_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Satuan --</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $item->unit_id) === (string) $unit->id)>{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="stock" class="block text-sm font-semibold text-slate-700 mb-1.5">Stok Saat Ini <span class="text-rose-500">*</span></label>
                        <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $item->stock) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="min_stock" class="block text-sm font-semibold text-slate-700 mb-1.5">Stok Minimum <span class="text-rose-500">*</span></label>
                        <input id="min_stock" name="min_stock" type="number" min="0" value="{{ old('min_stock', $item->min_stock) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="location_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Lokasi / Gudang <span class="text-rose-500">*</span></label>
                        <select id="location_id" name="location_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="">-- Pilih Lokasi --</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected((string) old('location_id', $item->location_id) === (string) $loc->id)>{{ $loc->warehouse }} / {{ $loc->rack }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <a href="{{ route('items.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

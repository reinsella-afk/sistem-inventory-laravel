@extends('layouts.app')

@section('title', 'Ajukan Barang Keluar')
@section('header_title', 'Ajukan Permintaan Barang Keluar')
@section('header_subtitle', 'Permintaan akan dikirim ke Manajer untuk persetujuan sebelum diproses Petugas Gudang')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('outgoing-requests.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Daftar Barang Keluar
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

            <form method="POST" action="{{ route('outgoing-requests.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="requested_at" class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Permintaan <span class="text-rose-500">*</span></label>
                        <input id="requested_at" name="requested_at" type="date" value="{{ old('requested_at', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="quantity" class="block text-sm font-semibold text-slate-700 mb-1.5">Jumlah Diminta <span class="text-rose-500">*</span></label>
                        <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="item_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Pilih Barang <span class="text-rose-500">*</span></label>
                    <select id="item_id" name="item_id" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                        <option value="">-- Pilih Barang --</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) old('item_id') === (string) $item->id)>
                                [{{ $item->sku }}] {{ $item->name }} — Tersedia: {{ $item->stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="purpose" class="block text-sm font-semibold text-slate-700 mb-1.5">Keperluan / Keterangan <span class="text-rose-500">*</span></label>
                    <textarea id="purpose" name="purpose" rows="3" required placeholder="Jelaskan kebutuhan pengeluaran barang (misal: kebutuhan operasional divisi)" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">{{ old('purpose') }}</textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('outgoing-requests.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        Ajukan Permintaan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

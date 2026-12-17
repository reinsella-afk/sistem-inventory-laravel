@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Satuan' : 'Tambah Satuan')
@section('header_title', $isEdit ? 'Ubah Satuan Barang' : 'Tambah Satuan Barang')
@section('header_subtitle', 'Isi nama satuan dan singkatannya')

@section('content')
    <div class="max-w-lg">
        <a href="{{ route('units.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Satuan Barang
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

            <form method="POST" action="{{ $isEdit ? route('units.update', $unit) : route('units.store') }}" class="space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Satuan <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $unit->name) }}" required placeholder="Contoh: Pieces, Box, Kilogram" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label for="abbreviation" class="block text-sm font-semibold text-slate-700 mb-1.5">Singkatan <span class="text-rose-500">*</span></label>
                    <input id="abbreviation" name="abbreviation" type="text" value="{{ old('abbreviation', $unit->abbreviation) }}" required placeholder="Contoh: pcs, box, unit, liter, kg" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('units.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Satuan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Lokasi' : 'Tambah Lokasi')
@section('header_title', $isEdit ? 'Ubah Data Lokasi / Gudang' : 'Tambah Lokasi / Gudang Baru')
@section('header_subtitle', 'Isi nama gudang, kode rak, nama lokasi, dan kapasitas penyimpanan')

@section('content')
    <div class="max-w-xl">
        <a href="{{ route('locations.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Data Lokasi / Gudang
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

            <form method="POST" action="{{ $isEdit ? route('locations.update', $location) : route('locations.store') }}" class="space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="warehouse" class="block text-sm font-semibold text-slate-700 mb-1.5">Gudang <span class="text-rose-500">*</span></label>
                        <input id="warehouse" name="warehouse" type="text" value="{{ old('warehouse', $location->warehouse) }}" required placeholder="Contoh: Gudang Pusat" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="rack" class="block text-sm font-semibold text-slate-700 mb-1.5">Rak <span class="text-rose-500">*</span></label>
                        <input id="rack" name="rack" type="text" value="{{ old('rack', $location->rack) }}" required placeholder="Contoh: Rak A-01" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="location_name" class="block text-sm font-semibold text-slate-700 mb-1.5">Lokasi / Zona <span class="text-rose-500">*</span></label>
                        <input id="location_name" name="location_name" type="text" value="{{ old('location_name', $location->location_name) }}" required placeholder="Contoh: Zona Elektronik" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="capacity" class="block text-sm font-semibold text-slate-700 mb-1.5">Kapasitas (unit) <span class="text-rose-500">*</span></label>
                        <input id="capacity" name="capacity" type="number" min="1" value="{{ old('capacity', $location->capacity) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('locations.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lokasi' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

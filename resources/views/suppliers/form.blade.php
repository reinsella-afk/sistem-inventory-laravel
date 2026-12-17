@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Supplier' : 'Tambah Supplier')
@section('header_title', $isEdit ? 'Ubah Data Supplier' : 'Tambah Supplier Baru')
@section('header_subtitle', 'Lengkapi nama, nomor telepon, email, dan alamat supplier')

@section('content')
    <div class="max-w-xl">
        <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Data Supplier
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

            <form method="POST" action="{{ $isEdit ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Supplier <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $supplier->name) }}" required placeholder="PT / CV Pemasok" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-700 mb-1.5">Telepon <span class="text-rose-500">*</span></label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $supplier->phone) }}" required placeholder="021-5550192" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $supplier->email) }}" placeholder="sales@supplier.co.id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat</label>
                    <textarea id="address" name="address" rows="3" placeholder="Alamat lengkap kantor atau gudang supplier" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">{{ old('address', $supplier->address) }}</textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route('suppliers.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Supplier' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

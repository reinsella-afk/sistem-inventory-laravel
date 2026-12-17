@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('header_title', $isEdit ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru')
@section('header_subtitle', 'Lengkapi identitas pengguna, role akses, dan status akun')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-pink-600 mb-4">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Daftar Pengguna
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

            <form method="POST" action="{{ $isEdit ? route('users.update', $userRecord) : route('users.store') }}" class="space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $userRecord->name) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $userRecord->email) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="role" class="block text-sm font-semibold text-slate-700 mb-1.5">Role <span class="text-rose-500">*</span></label>
                        <select id="role" name="role" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            @foreach ($roles as $key => $label)
                                <option value="{{ $key }}" @selected(old('role', $userRecord->role) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="department" class="block text-sm font-semibold text-slate-700 mb-1.5">Departemen</label>
                        <input id="department" name="department" type="text" value="{{ old('department', $userRecord->department) }}" placeholder="Misal: Gudang Pusat" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="is_active" class="block text-sm font-semibold text-slate-700 mb-1.5">Status Akun <span class="text-rose-500">*</span></label>
                        <select id="is_active" name="is_active" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                            <option value="1" @selected((string) old('is_active', (int) $userRecord->is_active) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', (int) $userRecord->is_active) === '0')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-pink-100/70">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Kata Sandi @if (!$isEdit)<span class="text-rose-500">*</span>@endif
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            {{ $isEdit ? '' : 'required' }}
                            placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                            class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15"
                        >
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Konfirmasi Kata Sandi @if (!$isEdit)<span class="text-rose-500">*</span>@endif
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            {{ $isEdit ? '' : 'required' }}
                            placeholder="Ulangi kata sandi"
                            class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15"
                        >
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <a href="{{ route('users.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

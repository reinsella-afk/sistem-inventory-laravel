@extends('layouts.app')

@section('title', 'Pengaturan Sistem')
@section('header_title', 'Pengaturan Sistem')
@section('header_subtitle', 'Atur profil organisasi, batas stok minimum default, zona waktu, dan backup database')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Settings -->
        <div class="lg:col-span-2 rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm p-6 sm:p-8">
            <h2 class="text-lg font-extrabold text-slate-900 mb-1">Profil Organisasi &amp; Preferensi Sistem</h2>
            <p class="text-xs text-slate-400 mb-6">Perubahan akan diterapkan ke seluruh aplikasi dan dicatat di Audit Log</p>

            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('settings.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="org_name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Organisasi <span class="text-rose-500">*</span></label>
                        <input id="org_name" name="org_name" type="text" value="{{ old('org_name', $settings['org_name']) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="org_email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Organisasi <span class="text-rose-500">*</span></label>
                        <input id="org_email" name="org_email" type="email" value="{{ old('org_email', $settings['org_email']) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="org_phone" class="block text-sm font-semibold text-slate-700 mb-1.5">Telepon Organisasi <span class="text-rose-500">*</span></label>
                        <input id="org_phone" name="org_phone" type="text" value="{{ old('org_phone', $settings['org_phone']) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="default_min_stock" class="block text-sm font-semibold text-slate-700 mb-1.5">Batas Stok Minimum Default <span class="text-rose-500">*</span></label>
                        <input id="default_min_stock" name="default_min_stock" type="number" min="0" value="{{ old('default_min_stock', $settings['default_min_stock']) }}" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="org_address" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Organisasi <span class="text-rose-500">*</span></label>
                    <textarea id="org_address" name="org_address" rows="2" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">{{ old('org_address', $settings['org_address']) }}</textarea>
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-semibold text-slate-700 mb-1.5">Zona Waktu Sistem <span class="text-rose-500">*</span></label>
                    <select id="timezone" name="timezone" required class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
                        @foreach ($timezones as $tz => $label)
                            <option value="{{ $tz }}" @selected(old('timezone', $settings['timezone']) === $tz)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="rounded-xl bg-brand-gradient px-6 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        <!-- Database Backup Card -->
        <div class="rounded-3xl bg-white border border-orange-100/90 shadow-soft-warm p-6 flex flex-col justify-between">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-gradient-soft text-orange-600 mb-4">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900">Backup Database</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                    Unduh salinan cadangan basis data sistem inventory secara langsung. Setiap pengunduhan backup otomatis tercatat di Audit Log.
                </p>

                <div class="mt-5 space-y-2 rounded-2xl bg-[#FFFBF7] border border-orange-100 p-4 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Driver Database</span>
                        <span class="font-bold text-slate-700 uppercase">{{ $dbDriver }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Ukuran File</span>
                        <span class="font-bold text-slate-700 tabular-nums">
                            {{ $dbSizeBytes !== null ? number_format($dbSizeBytes / 1024, 1) . ' KB' : 'Snapshot JSON' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Zona Waktu Aktif</span>
                        <span class="font-bold text-slate-700">{{ $settings['timezone'] }}</span>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.backup') }}" class="mt-6">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-3 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh Backup Database</span>
                </button>
            </form>
        </div>
    </div>
@endsection

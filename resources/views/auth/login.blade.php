@extends('layouts.guest')

@section('title', 'Masuk ke Sistem')

@section('content')
    <div class="mb-6">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-gradient-soft px-3 py-1 text-xs font-semibold text-pink-700 border border-pink-100">
            <span class="h-1.5 w-1.5 rounded-full bg-brand-gradient"></span>
            Portal Autentikasi
        </span>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Selamat Datang Kembali</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk menggunakan email dan kata sandi akun inventory Anda.</p>
    </div>

    @if (session('status'))
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm text-emerald-800">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-800">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="font-semibold">Gagal masuk</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Email</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="nama@inventory.test"
                    class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 pl-11 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15 transition"
                >
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-semibold text-slate-700">Kata Sandi</label>
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-pink-600 hover:text-orange-500 transition-colors">
                    Lupa kata sandi?
                </a>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </span>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 pl-11 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#F472B6] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#F472B6]/15 transition"
                >
                <button
                    type="button"
                    id="toggle-password"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600"
                >
                    <svg id="eye-open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg id="eye-closed" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="remember"
                    {{ old('remember') ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-slate-300 text-pink-500 focus:ring-pink-400"
                >
                <span>Ingat sesi saya</span>
            </label>
        </div>

        <button
            type="submit"
            class="w-full mt-2 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-5 py-3 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 active:scale-[0.99] transition cursor-pointer"
        >
            <span>Masuk ke Dashboard</span>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
        </button>
    </form>

    @if (app()->isLocal())
        <div class="mt-6 pt-5 border-t border-pink-100/80">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Isi Cepat Akun Demo (Lokal)</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach ([
                    ['label' => 'Admin', 'email' => 'admin@inventory.test'],
                    ['label' => 'Manajer', 'email' => 'manajer@inventory.test'],
                    ['label' => 'Petugas Gudang', 'email' => 'gudang@inventory.test'],
                    ['label' => 'Pengguna', 'email' => 'pengguna@inventory.test'],
                ] as $demo)
                    <button
                        type="button"
                        data-demo-email="{{ $demo['email'] }}"
                        class="demo-fill-btn text-left rounded-xl border border-pink-100 bg-[#FFFBF7] px-3 py-2 text-xs hover:border-[#F472B6] hover:bg-pink-50/50 transition cursor-pointer"
                    >
                        <span class="block font-bold text-slate-700">{{ $demo['label'] }}</span>
                        <span class="block truncate text-[11px] text-slate-400">{{ $demo['email'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('toggle-password');
        const pwdInput = document.getElementById('password');
        const eyeOpen = document.getElementById('eye-open');
        const eyeClosed = document.getElementById('eye-closed');

        if (toggleBtn && pwdInput) {
            toggleBtn.addEventListener('click', () => {
                const isPassword = pwdInput.type === 'password';
                pwdInput.type = isPassword ? 'text' : 'password';
                eyeOpen.classList.toggle('hidden', isPassword);
                eyeClosed.classList.toggle('hidden', !isPassword);
            });
        }

        document.querySelectorAll('.demo-fill-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const emailInput = document.getElementById('email');
                if (emailInput && pwdInput) {
                    emailInput.value = btn.dataset.demoEmail || '';
                    pwdInput.value = 'Password123!';
                    emailInput.focus();
                }
            });
        });
    });
</script>
@endpush

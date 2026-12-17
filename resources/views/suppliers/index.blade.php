@extends('layouts.app')

@section('title', 'Data Supplier')
@section('header_title', 'Data Supplier')
@section('header_subtitle', 'Kelola daftar pemasok barang beserta informasi kontak dan alamat')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Supplier</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $suppliers->total() }} supplier terdaftar</p>
        </div>
        <a
            href="{{ route('suppliers.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Supplier</span>
        </a>
    </div>

    <form method="GET" action="{{ route('suppliers.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-6">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama, telepon, email, atau alamat supplier..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <select name="has_email" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Status Kontak Email</option>
                    <option value="yes" @selected($filters['has_email'] === 'yes')>Memiliki Email</option>
                    <option value="no" @selected($filters['has_email'] === 'no')>Tanpa Email</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['has_email'] !== '')
                    <a href="{{ route('suppliers.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Supplier</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Telepon</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Email</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Alamat</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 font-bold text-slate-800">{{ $supplier->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600 tabular-nums">{{ $supplier->phone }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $supplier->email ?: '-' }}</td>
                            <td class="px-6 py-4 text-slate-500">{{ $supplier->address ?: '-' }}</td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-1.5 text-xs font-bold text-orange-700 hover:bg-orange-100 transition">
                                    Ubah
                                </a>
                                <button
                                    type="button"
                                    data-delete-url="{{ route('suppliers.destroy', $supplier) }}"
                                    data-delete-label="{{ $supplier->name }}"
                                    class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada data supplier yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
@endsection

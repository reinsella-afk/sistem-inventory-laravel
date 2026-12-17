@extends('layouts.app')

@section('title', 'Kategori Barang')
@section('header_title', 'Kategori Barang')
@section('header_subtitle', 'Kelola kode, nama kategori, dan keterangan pengelompokan barang')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Kategori Barang</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $categories->total() }} kategori terdaftar</p>
        </div>
        <a
            href="{{ route('categories.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Kategori</span>
        </a>
    </div>

    <form method="GET" action="{{ route('categories.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-6">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode, nama kategori, atau keterangan..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <select name="usage" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Penggunaan</option>
                    <option value="used" @selected($filters['usage'] === 'used')>Memiliki Barang</option>
                    <option value="unused" @selected($filters['usage'] === 'unused')>Belum Digunakan</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['usage'] !== '')
                    <a href="{{ route('categories.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Kategori</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Keterangan</th>
                        <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-400">Jumlah Barang</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-pink-600">{{ $category->code }}</td>
                            <td class="px-6 py-4 font-bold text-slate-800">{{ $category->name }}</td>
                            <td class="px-6 py-4 text-slate-500">{{ $category->description ?: '-' }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex rounded-full bg-orange-50 border border-orange-200 px-2.5 py-0.5 text-xs font-bold text-orange-700 tabular-nums">
                                    {{ $category->items_count }} SKU
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('categories.edit', $category) }}" class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-1.5 text-xs font-bold text-orange-700 hover:bg-orange-100 transition">
                                    Ubah
                                </a>
                                <button
                                    type="button"
                                    data-delete-url="{{ route('categories.destroy', $category) }}"
                                    data-delete-label="[{{ $category->code }}] {{ $category->name }}"
                                    class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada kategori barang yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection

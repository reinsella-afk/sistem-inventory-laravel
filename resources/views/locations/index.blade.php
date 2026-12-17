@extends('layouts.app')

@section('title', 'Data Lokasi & Gudang')
@section('header_title', 'Data Lokasi / Gudang')
@section('header_subtitle', 'Kelola daftar gudang, rak penyimpanan, zona lokasi, dan kapasitas')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Lokasi & Rak Gudang</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $locations->total() }} lokasi penyimpanan</p>
        </div>
        <a
            href="{{ route('locations.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Lokasi</span>
        </a>
    </div>

    <form method="GET" action="{{ route('locations.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-6">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama gudang, kode rak, atau zona lokasi..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <select name="warehouse" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse }}" @selected($filters['warehouse'] === $warehouse)>{{ $warehouse }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['warehouse'] !== '')
                    <a href="{{ route('locations.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Gudang</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Rak</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi / Zona</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Kapasitas</th>
                        <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-400">Barang</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($locations as $location)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 font-bold text-slate-800">{{ $location->warehouse }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full bg-pink-50 border border-pink-200 px-2.5 py-0.5 text-xs font-bold text-pink-700">
                                    {{ $location->rack }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $location->location_name }}</td>
                            <td class="px-6 py-4 text-right font-bold text-slate-800 tabular-nums">{{ number_format($location->capacity) }} unit</td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex rounded-full bg-orange-50 border border-orange-200 px-2.5 py-0.5 text-xs font-bold text-orange-700 tabular-nums">
                                    {{ $location->items_count }} SKU
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('locations.edit', $location) }}" class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-1.5 text-xs font-bold text-orange-700 hover:bg-orange-100 transition">
                                    Ubah
                                </a>
                                <button
                                    type="button"
                                    data-delete-url="{{ route('locations.destroy', $location) }}"
                                    data-delete-label="{{ $location->displayLabel() }}"
                                    class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada data lokasi atau gudang yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($locations->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $locations->links() }}
            </div>
        @endif
    </div>
@endsection

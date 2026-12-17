@extends('layouts.app')

@section('title', 'Laporan Inventory')
@section('header_title', 'Laporan Inventory')
@section('header_subtitle', 'Filter jenis laporan & periode, lihat ringkasan total, ekspor Excel/CSV, atau cetak laporan')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">{{ $types[$type] ?? 'Laporan' }}</h2>
            <p class="text-sm text-slate-500 mt-0.5">Periode: {{ $dateFrom }} s/d {{ $dateTo }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('reports.export-excel', ['type' => $type, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-pink-200 bg-white px-4 py-2.5 text-xs font-bold text-pink-700 hover:bg-pink-50 transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Export Excel / CSV</span>
            </a>

            <a
                href="{{ route('reports.print', ['type' => $type, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                target="_blank"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-xs font-bold text-white shadow-soft-warm hover:opacity-95 transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak / PDF</span>
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="{{ route('reports.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-4">
                <label for="type" class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Jenis Laporan</label>
                <select id="type" name="type" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label for="date_from" class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Periode Awal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <label for="date_to" class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Periode Akhir</label>
                <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Tampilkan
                </button>
            </div>
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach ($summaryCards as $card)
            <div class="rounded-3xl bg-white border border-pink-100/90 p-5 shadow-soft-warm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Detail Table -->
    <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm overflow-hidden">
        <div class="px-6 py-4 border-b border-pink-100/80 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Rincian Data Laporan</h3>
            <span class="text-xs font-semibold text-slate-400">{{ count($rows) }} baris data</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-pink-100/80 text-sm">
                <thead class="bg-[#FFFBF7]">
                    <tr>
                        @foreach ($columns as $col)
                            <th class="px-5 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            @foreach ($row as $cell)
                                <td class="px-5 py-3.5 text-xs text-slate-700">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) }}" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada data laporan untuk filter dan periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

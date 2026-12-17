@extends('layouts.app')

@section('title', 'Stock Opname')
@section('header_title', 'Stock Opname')
@section('header_subtitle', 'Pencatatan hasil hitung fisik stok gudang, perhitungan selisih, dan persetujuan penyesuaian oleh Manajer')

@section('content')
    @php
        $canApprove = auth()->user()->hasAnyRole(['admin', 'manajer']);
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Pencatatan Stock Opname</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $opnames->total() }} catatan opname</p>
        </div>
        <a
            href="{{ route('stock-opnames.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Input Stock Opname</span>
        </a>
    </div>

    <form method="GET" action="{{ route('stock-opnames.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode opname, nama barang, atau catatan..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3.5 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="item_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) $filters['item_id'] === (string) $item->id)>{{ $item->sku }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['item_id'] !== '')
                    <a href="{{ route('stock-opnames.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode &amp; Tanggal</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Barang</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Sistem</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Fisik</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Selisih</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Catatan &amp; Status</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi Manajer</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($opnames as $opname)
                        @php
                            $unitAbbr = $opname->item?->unit?->abbreviation ?? 'pcs';
                            $diffClass = $opname->difference === 0
                                ? 'text-slate-600 bg-slate-100 border-slate-200'
                                : ($opname->difference > 0 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200');
                            $statusBadge = match ($opname->status) {
                                'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="font-bold text-slate-800 text-xs">{{ $opname->opname_code }}</p>
                                <p class="text-xs text-slate-400">{{ $opname->opname_date?->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400">Oleh: {{ $opname->recorder?->name ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $opname->item?->name ?? '-' }}</p>
                                <p class="text-xs font-semibold text-pink-600">{{ $opname->item?->sku ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-600 tabular-nums">
                                {{ number_format($opname->system_stock) }} {{ $unitAbbr }}
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-slate-900 tabular-nums">
                                {{ number_format($opname->physical_stock) }} {{ $unitAbbr }}
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-extrabold tabular-nums {{ $diffClass }}">
                                    {{ $opname->difference > 0 ? '+' : '' }}{{ number_format($opname->difference) }} {{ $unitAbbr }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $statusBadge }}">
                                    {{ $opname->statusLabel() }}
                                </span>
                                @if ($opname->notes)
                                    <p class="text-xs text-slate-500 mt-1">{{ $opname->notes }}</p>
                                @endif
                                @if ($opname->approver)
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Manajer: {{ $opname->approver->name }}
                                        @if ($opname->approval_notes)
                                            — {{ $opname->approval_notes }}
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                @if ($opname->status === 'pending' && $canApprove)
                                    <form method="POST" action="{{ route('stock-opnames.approve', $opname) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg bg-brand-gradient px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:opacity-95 transition cursor-pointer">
                                            Setujui &amp; Sesuaikan
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('stock-opnames.reject', $opname) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>
                                @elseif ($opname->item)
                                    <a href="{{ route('items.stock-card', $opname->item) }}" class="inline-flex items-center rounded-lg border border-pink-200 bg-pink-50/70 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition">
                                        Kartu Stok
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada catatan stock opname.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($opnames->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $opnames->links() }}
            </div>
        @endif
    </div>
@endsection

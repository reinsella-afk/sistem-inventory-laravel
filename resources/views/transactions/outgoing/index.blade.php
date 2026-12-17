@extends('layouts.app')

@section('title', 'Transaksi Barang Keluar')
@section('header_title', 'Transaksi & Permintaan Barang Keluar')
@section('header_subtitle', 'Alur persetujuan: Pengguna ajukan permintaan → Manajer setujui/tolak → Petugas Gudang proses pengeluaran')

@section('content')
    @php
        $user = auth()->user();
        $canApprove = $user->hasAnyRole(['admin', 'manajer']);
        $canProcess = $user->hasAnyRole(['admin', 'petugas_gudang']);
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Daftar Permintaan Barang Keluar</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $requests->total() }} permintaan tercatat</p>
        </div>
        <a
            href="{{ route('outgoing-requests.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white shadow-soft-warm hover:opacity-95 transition"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Ajukan Barang Keluar</span>
        </a>
    </div>

    <!-- Status Summary Pills -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-2xl bg-white border border-amber-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Menunggu Persetujuan</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-600 tabular-nums">{{ $statusCounts['pending'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-pink-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Siap Diproses Gudang</p>
            <p class="mt-1 text-2xl font-extrabold text-pink-600 tabular-nums">{{ $statusCounts['approved'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-emerald-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Selesai Dikeluarkan</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-600 tabular-nums">{{ $statusCounts['completed'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-rose-100 p-4 shadow-soft-warm">
            <p class="text-[11px] font-bold uppercase text-slate-400">Ditolak</p>
            <p class="mt-1 text-2xl font-extrabold text-rose-600 tabular-nums">{{ $statusCounts['rejected'] }}</p>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('outgoing-requests.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode permintaan, pemohon, barang, atau keperluan..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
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
                    <a href="{{ route('outgoing-requests.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Permintaan</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Barang &amp; Jumlah</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemohon</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Status &amp; Riwayat</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($requests as $req)
                        @php
                            $unitAbbr = $req->item?->unit?->abbreviation ?? 'pcs';
                            $badgeClass = match ($req->status) {
                                'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'approved' => 'bg-pink-50 text-pink-700 border-pink-200',
                                'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800 text-xs">{{ $req->request_code }}</p>
                                <p class="text-xs text-slate-400">{{ $req->requested_at?->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500 mt-1">{{ $req->purpose }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $req->item?->name ?? '-' }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-orange-50 border border-orange-200 px-2.5 py-0.5 text-xs font-bold text-orange-700 tabular-nums">
                                        Diminta: {{ number_format($req->quantity) }} {{ $unitAbbr }}
                                    </span>
                                    <span class="text-[11px] text-slate-400 tabular-nums">
                                        (Stok gudang: {{ number_format($req->item?->stock ?? 0) }} {{ $unitAbbr }})
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="text-xs font-bold text-slate-700">{{ $req->requester?->name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $req->requester?->department ?: $req->requester?->roleLabel() }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $badgeClass }}">
                                    {{ $req->statusLabel() }}
                                </span>
                                @if ($req->manager)
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        Manajer: <span class="font-semibold">{{ $req->manager->name }}</span>
                                        @if ($req->manager_notes)
                                            — {{ $req->manager_notes }}
                                        @endif
                                    </p>
                                @endif
                                @if ($req->warehouseOfficer)
                                    <p class="text-[11px] text-emerald-700 mt-0.5">
                                        Diproses: <span class="font-semibold">{{ $req->warehouseOfficer->name }}</span>
                                        @if ($req->transaction)
                                            ({{ $req->transaction->reference_code }})
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                @if ($req->status === 'pending' && $canApprove)
                                    <form method="POST" action="{{ route('outgoing-requests.approve', $req) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg bg-brand-gradient px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:opacity-95 transition cursor-pointer">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('outgoing-requests.reject', $req) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>
                                @elseif ($req->status === 'approved' && $canProcess)
                                    <form method="POST" action="{{ route('outgoing-requests.process', $req) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                                            Proses Pengeluaran
                                        </button>
                                    </form>
                                @elseif ($req->item)
                                    <a href="{{ route('items.stock-card', $req->item) }}" class="inline-flex items-center rounded-lg border border-pink-200 bg-pink-50/70 px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-100 transition">
                                        Kartu Stok
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada permintaan barang keluar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($requests->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Audit Log')
@section('header_title', 'Audit Log Sistem')
@section('header_subtitle', 'Riwayat aktivitas login, tambah, ubah, hapus, dan backup (hanya baca untuk Admin & Manajer)')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Jejak Audit Aktivitas</h2>
            <p class="text-sm text-slate-500 mt-0.5">Total {{ $logs->total() }} rekaman audit tersimpan</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-gradient-soft border border-pink-200 px-3 py-1 text-xs font-bold text-pink-700">
            Mode Hanya Baca (Read-Only)
        </span>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-6 rounded-3xl bg-white border border-pink-100/90 p-4 shadow-soft-warm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-3">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari deskripsi atau modul..." class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-4 py-2.5 text-sm focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <select name="user_id" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>{{ $u->name }} ({{ $u->roleLabel() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="action" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
                    <option value="">Semua Aksi</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" title="Dari tanggal" class="w-full rounded-xl border border-slate-200 bg-[#FFFBF7]/60 px-3 py-2.5 text-sm text-slate-700 focus:border-[#F472B6] focus:bg-white focus:outline-none">
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-brand-gradient px-4 py-2.5 text-sm font-bold text-white hover:opacity-95 transition cursor-pointer">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['user_id'] !== '' || $filters['action'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                    <a href="{{ route('audit-logs.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-50">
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
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Waktu</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengguna</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Objek</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Deskripsi Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($logs as $log)
                        @php
                            $actionBadge = match ($log->action) {
                                'login' => 'bg-pink-50 text-pink-700 border-pink-200',
                                'created' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'updated' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'deleted' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-[#FFFBF7]/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-500 tabular-nums">
                                <p class="font-semibold text-slate-700">{{ $log->created_at?->format('d M Y') }}</p>
                                <p>{{ $log->created_at?->format('H:i:s') }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="text-xs font-bold text-slate-800">{{ $log->user?->name ?? 'Sistem' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $log->user?->roleLabel() ?? '-' }} • {{ $log->ip_address ?: '-' }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $actionBadge }}">
                                    {{ strtoupper($log->action) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold text-slate-600">
                                {{ $log->auditable_type }} #{{ $log->auditable_id ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-700">
                                <p class="font-medium">{{ $log->description }}</p>
                                @if ($log->old_values || $log->new_values)
                                    <details class="mt-1 text-[11px] text-slate-400">
                                        <summary class="cursor-pointer text-pink-600 font-semibold">Lihat detail payload</summary>
                                        <div class="mt-1.5 rounded-xl bg-[#FFFBF7] border border-pink-100 p-2.5 space-y-1 font-mono text-[10px] text-slate-600">
                                            @if ($log->old_values)
                                                <div><span class="font-bold text-rose-600">Old:</span> {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</div>
                                            @endif
                                            @if ($log->new_values)
                                                <div><span class="font-bold text-emerald-600">New:</span> {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</div>
                                            @endif
                                        </div>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada rekaman audit log yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-pink-100/80 px-6 py-4 bg-[#FFFBF7]/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection

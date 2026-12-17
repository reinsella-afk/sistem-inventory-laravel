@extends('layouts.app')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard Inventory')
@section('header_subtitle', 'Pantau ringkasan stok, arus barang per periode, dan aktivitas terbaru')

@section('content')
    @php
        $user = auth()->user();
        $periodLabels = [
            '7d' => '7 Hari',
            '30d' => '30 Hari',
            '6m' => '6 Bulan',
            '12m' => '12 Bulan',
        ];
    @endphp

    <!-- Greeting & Role Action Bar -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">
                Halo, <span class="text-brand-gradient">{{ $user->name }}</span>
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $roleSummary['scopeNote'] }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($user->hasAnyRole(['admin', 'manajer']))
                <a
                    href="{{ route('dashboard.export') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-gradient px-4 py-2.5 text-xs font-bold text-white shadow-soft-warm hover:opacity-95 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor Ringkasan CSV</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-pink-100 bg-white px-3.5 py-2 text-xs font-semibold text-slate-500">
                    <svg class="h-4 w-4 text-pink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    Ekspor dibatasi untuk Admin & Manajer
                </span>
            @endif
        </div>
    </div>

    <!-- 4 Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
        <!-- Card 1: Total Barang -->
        <div class="rounded-3xl bg-white border border-pink-100/90 p-5 shadow-soft-warm relative overflow-hidden">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-brand-gradient opacity-10"></div>
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Barang</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($summary['totalItems']) }}</p>
                    <p class="mt-1.5 text-xs text-slate-500">
                        Total stok: <span class="font-bold text-slate-700 tabular-nums">{{ number_format($summary['totalUnits']) }}</span> unit
                    </p>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-gradient text-white shadow-soft-warm">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
            </div>
        </div>

        <!-- Card 2: Barang Masuk -->
        <div class="rounded-3xl bg-white border border-pink-100/90 p-5 shadow-soft-warm relative overflow-hidden">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-[#F472B6]/15"></div>
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Barang Masuk</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($summary['incomingThisMonth']) }}</p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="inline-flex items-center rounded-full bg-pink-50 px-2 py-0.5 text-[11px] font-bold text-pink-600">
                            {{ $summary['incomingTrend'] }}
                        </span>
                        <span>bulan ini</span>
                    </p>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-pink-100 text-[#EC4899]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </span>
            </div>
        </div>

        <!-- Card 3: Barang Keluar -->
        <div class="rounded-3xl bg-white border border-orange-100/90 p-5 shadow-soft-warm relative overflow-hidden">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-[#FB923C]/15"></div>
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Barang Keluar</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($summary['outgoingThisMonth']) }}</p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="inline-flex items-center rounded-full bg-orange-50 px-2 py-0.5 text-[11px] font-bold text-orange-600">
                            {{ $summary['outgoingTrend'] }}
                        </span>
                        <span>bulan ini</span>
                    </p>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-100 text-[#F97316]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                </span>
            </div>
        </div>

        <!-- Card 4: Stok Minimum -->
        <div class="rounded-3xl bg-white border border-rose-100/90 p-5 shadow-soft-warm relative overflow-hidden">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-rose-400/15"></div>
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Stok Minimum</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($summary['lowStockCount']) }}</p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                        @if ($summary['lowStockCount'] > 0)
                            <span class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                                Perlu Restok
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">
                                Stok Aman
                            </span>
                        @endif
                        <span>SKU di batas min.</span>
                    </p>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
        </div>
    </div>

    <!-- Middle Grid: Transaction Chart + Role Access & Low Stock Panel -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
        <!-- Grafik Transaksi per Periode -->
        <div class="xl:col-span-2 rounded-3xl bg-white border border-pink-100/90 p-6 shadow-soft-warm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Grafik Transaksi per Periode</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Perbandingan kuantitas Barang Masuk & Barang Keluar</p>
                </div>

                <!-- Period Filter Buttons -->
                <div class="inline-flex rounded-xl bg-[#FFFBF7] border border-pink-100 p-1" role="group" aria-label="Pilih periode grafik">
                    @foreach ($periodLabels as $key => $label)
                        <button
                            type="button"
                            data-period="{{ $key }}"
                            class="period-btn rounded-lg px-3 py-1.5 text-xs font-bold transition cursor-pointer {{ $period === $key ? 'bg-brand-gradient text-white shadow-xs' : 'text-slate-500 hover:text-pink-600' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Legend & Period Totals -->
            <div class="flex flex-wrap items-center gap-4 mb-4">
                <div class="flex items-center gap-2 rounded-xl bg-pink-50/70 border border-pink-100 px-3 py-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#F472B6]"></span>
                    <span class="text-xs font-semibold text-slate-600">Barang Masuk:</span>
                    <span id="chart-total-in" class="text-xs font-extrabold text-pink-700 tabular-nums">{{ number_format($chartSeries['totalIn']) }}</span>
                </div>
                <div class="flex items-center gap-2 rounded-xl bg-orange-50/70 border border-orange-100 px-3 py-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#FB923C]"></span>
                    <span class="text-xs font-semibold text-slate-600">Barang Keluar:</span>
                    <span id="chart-total-out" class="text-xs font-extrabold text-orange-700 tabular-nums">{{ number_format($chartSeries['totalOut']) }}</span>
                </div>
            </div>

            <div class="relative h-72 w-full">
                <canvas id="transactionsChart"></canvas>
            </div>
        </div>

        <!-- Right Side: Role Access Card & Low Stock Preview -->
        <div class="space-y-6">
            <!-- Role Access Card -->
            <div class="rounded-3xl bg-white border border-pink-100/90 p-6 shadow-soft-warm">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold text-slate-900">Hak Akses Role</h3>
                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $roleSummary['badgeClass'] }}">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-4">
                    Pembatasan akses aktif untuk akun Anda pada Tahap 1:
                </p>
                <ul class="space-y-2">
                    @foreach ($roleSummary['permissions'] as $perm)
                        <li class="flex items-center gap-2.5 text-xs font-medium text-slate-700">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-gradient-soft text-pink-600">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span>{{ $perm }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Low Stock Quick Preview -->
            <div class="rounded-3xl bg-white border border-orange-100/90 p-6 shadow-soft-warm">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold text-slate-900">Barang Stok Minimum</h3>
                    <span class="rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-bold text-orange-600">
                        {{ $summary['lowStockCount'] }} SKU
                    </span>
                </div>

                @if ($user->hasAnyRole(['admin', 'manajer', 'petugas_gudang']))
                    @if ($lowStockItems->isEmpty())
                        <p class="text-xs text-emerald-600 py-3">Seluruh stok barang aman di atas batas minimum.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($lowStockItems->take(4) as $item)
                                <div class="flex items-center justify-between rounded-2xl bg-[#FFFBF7] border border-orange-100/80 px-3.5 py-2.5">
                                    <div class="min-w-0 pr-2">
                                        <p class="truncate text-xs font-bold text-slate-800">{{ $item->name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $item->sku }} • Min {{ $item->min_stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700 tabular-nums">
                                        {{ $item->stock }} {{ $item->unit?->abbreviation ?? 'pcs' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="rounded-2xl bg-[#FFFBF7] border border-pink-100 p-3.5 text-xs text-slate-500">
                        Detail peringatan stok gudang hanya tersedia untuk <span class="font-semibold text-slate-700">Admin, Manajer, dan Petugas Gudang</span>.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tabel Aktivitas Terbaru -->
    <div class="rounded-3xl bg-white border border-pink-100/90 shadow-soft-warm overflow-hidden">
        <div class="px-6 py-5 border-b border-pink-100/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900">Aktivitas Terbaru</h3>
                <p class="text-xs text-slate-400 mt-0.5">Riwayat transaksi stok, peringatan minimum, dan aktivitas sistem terkini</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBF7] border border-pink-100 px-3 py-1 text-xs font-semibold text-slate-500">
                Menampilkan {{ $recentActivities->count() }} aktivitas terakhir
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-pink-100/80 text-sm">
                <thead class="bg-[#FFFBF7]">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Aktivitas</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengguna</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Jumlah / Info</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50 bg-white">
                    @forelse ($recentActivities as $activity)
                        @php
                            $typeMeta = match ($activity->activity_type) {
                                'masuk' => ['label' => 'Barang Masuk', 'class' => 'bg-pink-50 text-pink-700 border-pink-200'],
                                'keluar' => ['label' => 'Barang Keluar', 'class' => 'bg-orange-50 text-orange-700 border-orange-200'],
                                'stok_minimum' => ['label' => 'Stok Minimum', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                default => ['label' => 'Autentikasi', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                            };

                            $statusClass = match ($activity->status) {
                                'Selesai', 'Berhasil' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'Peringatan' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-orange-50 text-orange-700 border-orange-200',
                            };
                        @endphp
                        <tr class="hover:bg-[#FFFBF7]/80 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $activity->title }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">{{ $activity->description }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-gradient-soft text-[11px] font-bold text-pink-700">
                                        {{ $activity->user?->initials() ?? 'SY' }}
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-700">{{ $activity->user?->name ?? 'Sistem' }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $activity->user?->roleLabel() ?? 'Otomatis' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $typeMeta['class'] }}">
                                    {{ $typeMeta['label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-700 tabular-nums text-xs">
                                {{ $activity->quantity_badge ?? '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">
                                    {{ $activity->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-xs text-slate-400 tabular-nums">
                                {{ $activity->occurred_at?->diffForHumans() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada aktivitas terbaru yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('transactionsChart');
        if (!canvas || typeof window.Chart === 'undefined') return;

        const initialSeries = @json($chartSeries);
        const ctx = canvas.getContext('2d');

        const pinkGradient = ctx.createLinearGradient(0, 0, 0, 280);
        pinkGradient.addColorStop(0, 'rgba(244, 114, 182, 0.92)');
        pinkGradient.addColorStop(1, 'rgba(244, 114, 182, 0.35)');

        const orangeGradient = ctx.createLinearGradient(0, 0, 0, 280);
        orangeGradient.addColorStop(0, 'rgba(251, 146, 60, 0.92)');
        orangeGradient.addColorStop(1, 'rgba(251, 146, 60, 0.35)');

        const chart = new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: initialSeries.labels,
                datasets: [
                    {
                        label: 'Barang Masuk',
                        data: initialSeries.incoming,
                        backgroundColor: pinkGradient,
                        borderColor: '#F472B6',
                        borderWidth: 1.5,
                        borderRadius: 8,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Barang Keluar',
                        data: initialSeries.outgoing,
                        backgroundColor: orangeGradient,
                        borderColor: '#FB923C',
                        borderWidth: 1.5,
                        borderRadius: 8,
                        maxBarThickness: 28,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: '#1E293B',
                        padding: 12,
                        cornerRadius: 12,
                        titleFont: { weight: 'bold' },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#94A3B8',
                            font: { size: 11, weight: '600' },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(244, 114, 182, 0.10)',
                        },
                        ticks: {
                            precision: 0,
                            color: '#94A3B8',
                            font: { size: 11, weight: '600' },
                        },
                    },
                },
            },
        });

        const periodButtons = document.querySelectorAll('.period-btn');
        const totalInEl = document.getElementById('chart-total-in');
        const totalOutEl = document.getElementById('chart-total-out');
        const numberFormatter = new Intl.NumberFormat('id-ID');

        periodButtons.forEach((btn) => {
            btn.addEventListener('click', async () => {
                const period = btn.dataset.period;
                if (!period) return;

                periodButtons.forEach((other) => {
                    const isActive = other === btn;
                    other.classList.toggle('bg-brand-gradient', isActive);
                    other.classList.toggle('text-white', isActive);
                    other.classList.toggle('shadow-xs', isActive);
                    other.classList.toggle('text-slate-500', !isActive);
                });

                try {
                    const url = new URL('{{ route('dashboard.chart-data') }}', window.location.origin);
                    url.searchParams.set('period', period);

                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!response.ok) return;
                    const series = await response.json();

                    chart.data.labels = series.labels;
                    chart.data.datasets[0].data = series.incoming;
                    chart.data.datasets[1].data = series.outgoing;
                    chart.update();

                    if (totalInEl) totalInEl.textContent = numberFormatter.format(series.totalIn || 0);
                    if (totalOutEl) totalOutEl.textContent = numberFormatter.format(series.totalOut || 0);
                } catch (err) {
                    console.error('Gagal memperbarui grafik:', err);
                }
            });
        });
    });
</script>
@endpush

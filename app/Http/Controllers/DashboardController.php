<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const ALLOWED_PERIODS = ['7d', '30d', '6m', '12m'];

    public function index(Request $request): View
    {
        $period = $this->normalizePeriod($request->query('period', '30d'));
        $user = $request->user();

        $totalItems = Item::count();
        $totalUnits = (int) Item::sum('stock');

        $startOfMonth = now()->startOfMonth();
        $startOfPrevMonth = now()->subMonthNoOverflow()->startOfMonth();
        $endOfPrevMonth = now()->subMonthNoOverflow()->endOfMonth();

        $incomingThisMonth = (int) InventoryTransaction::where('type', 'in')
            ->where('transacted_at', '>=', $startOfMonth)
            ->sum('quantity');
        $incomingPrevMonth = (int) InventoryTransaction::where('type', 'in')
            ->whereBetween('transacted_at', [$startOfPrevMonth, $endOfPrevMonth])
            ->sum('quantity');

        $outgoingThisMonth = (int) InventoryTransaction::where('type', 'out')
            ->where('transacted_at', '>=', $startOfMonth)
            ->sum('quantity');
        $outgoingPrevMonth = (int) InventoryTransaction::where('type', 'out')
            ->whereBetween('transacted_at', [$startOfPrevMonth, $endOfPrevMonth])
            ->sum('quantity');

        $lowStockItems = Item::with(['category', 'unit'])->lowStock()->orderBy('stock')->get();
        $lowStockCount = $lowStockItems->count();

        $chartSeries = $this->buildChartSeries($period);

        $recentActivities = ActivityLog::with('user')
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get();

        return view('dashboard.index', [
            'period' => $period,
            'summary' => [
                'totalItems' => $totalItems,
                'totalUnits' => $totalUnits,
                'incomingThisMonth' => $incomingThisMonth,
                'incomingTrend' => $this->percentDelta($incomingThisMonth, $incomingPrevMonth),
                'outgoingThisMonth' => $outgoingThisMonth,
                'outgoingTrend' => $this->percentDelta($outgoingThisMonth, $outgoingPrevMonth),
                'lowStockCount' => $lowStockCount,
            ],
            'lowStockItems' => $lowStockItems,
            'chartSeries' => $chartSeries,
            'recentActivities' => $recentActivities,
            'roleSummary' => $this->roleAccessSummary($user),
        ]);
    }

    public function chartData(Request $request): JsonResponse
    {
        $period = $this->normalizePeriod($request->query('period', '30d'));

        return response()->json($this->buildChartSeries($period));
    }

    public function lowStockAlerts(): JsonResponse
    {
        $items = Item::with(['category', 'unit'])
            ->lowStock()
            ->orderBy('stock')
            ->get()
            ->map(fn (Item $item): array => [
                'id' => $item->id,
                'sku' => $item->sku,
                'name' => $item->name,
                'category' => $item->category?->name ?? '-',
                'unit' => $item->unit?->abbreviation ?? 'pcs',
                'stock' => $item->stock,
                'min_stock' => $item->min_stock,
            ]);

        return response()->json([
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    public function exportSummary(): StreamedResponse
    {
        $filename = 'ringkasan-aktivitas-inventory-' . now()->format('Ymd-His') . '.csv';
        $activities = ActivityLog::with('user')
            ->orderByDesc('occurred_at')
            ->limit(50)
            ->get();

        return response()->streamDownload(function () use ($activities): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar terbaca rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu', 'Pengguna', 'Role', 'Tipe', 'Aktivitas', 'Keterangan', 'Jumlah', 'Status']);

            foreach ($activities as $activity) {
                fputcsv($handle, [
                    $activity->occurred_at?->format('Y-m-d H:i:s'),
                    $activity->user?->name ?? 'Sistem',
                    $activity->user?->roleLabel() ?? '-',
                    $activity->activity_type,
                    $activity->title,
                    $activity->description,
                    $activity->quantity_badge ?? '-',
                    $activity->status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function normalizePeriod(?string $period): string
    {
        return in_array($period, self::ALLOWED_PERIODS, true) ? $period : '30d';
    }

    /**
     * @return array{period: string, labels: list<string>, incoming: list<int>, outgoing: list<int>, totalIn: int, totalOut: int}
     */
    private function buildChartSeries(string $period): array
    {
        $now = CarbonImmutable::now();

        if ($period === '7d' || $period === '30d') {
            $days = $period === '7d' ? 7 : 30;
            $start = $now->subDays($days - 1)->startOfDay();
            $transactions = InventoryTransaction::where('transacted_at', '>=', $start)->get();

            $buckets = [];
            for ($i = 0; $i < $days; $i++) {
                $date = $start->addDays($i);
                $key = $date->format('Y-m-d');
                $buckets[$key] = [
                    'label' => $days === 7 ? $date->translatedFormat('D, d M') : $date->format('d M'),
                    'in' => 0,
                    'out' => 0,
                ];
            }

            foreach ($transactions as $tx) {
                $key = $tx->transacted_at->format('Y-m-d');
                if (isset($buckets[$key])) {
                    $buckets[$key][$tx->type] += (int) $tx->quantity;
                }
            }

            return $this->finalizeSeries($period, $buckets);
        }

        $months = $period === '6m' ? 6 : 12;
        $start = $now->subMonths($months - 1)->startOfMonth();
        $transactions = InventoryTransaction::where('transacted_at', '>=', $start)->get();

        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $date = $start->addMonths($i);
            $key = $date->format('Y-m');
            $buckets[$key] = [
                'label' => $date->translatedFormat('M Y'),
                'in' => 0,
                'out' => 0,
            ];
        }

        foreach ($transactions as $tx) {
            $key = $tx->transacted_at->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key][$tx->type] += (int) $tx->quantity;
            }
        }

        return $this->finalizeSeries($period, $buckets);
    }

    /**
     * @param  array<string, array{label: string, in: int, out: int}>  $buckets
     * @return array{period: string, labels: list<string>, incoming: list<int>, outgoing: list<int>, totalIn: int, totalOut: int}
     */
    private function finalizeSeries(string $period, array $buckets): array
    {
        $collection = Collection::make($buckets);
        $incoming = $collection->pluck('in')->values()->all();
        $outgoing = $collection->pluck('out')->values()->all();

        return [
            'period' => $period,
            'labels' => $collection->pluck('label')->values()->all(),
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'totalIn' => array_sum($incoming),
            'totalOut' => array_sum($outgoing),
        ];
    }

    private function percentDelta(int $current, int $previous): string
    {
        if ($previous === 0) {
            return $current > 0 ? '+100%' : '0%';
        }

        $delta = (int) round((($current - $previous) / $previous) * 100);

        return ($delta >= 0 ? '+' : '') . $delta . '%';
    }

    /**
     * @return array{badgeClass: string, permissions: list<string>, scopeNote: string}
     */
    private function roleAccessSummary(User $user): array
    {
        return match ($user->role) {
            User::ROLE_ADMIN => [
                'badgeClass' => 'bg-pink-100 text-pink-700 border-pink-200',
                'scopeNote' => 'Akses penuh seluruh modul sistem, ekspor laporan, dan pengaturan peran.',
                'permissions' => ['Ringkasan Dashboard', 'Ekspor Ringkasan CSV', 'Pantau Stok Minimum', 'Manajemen Role (Tahap Lanjutan)'],
            ],
            User::ROLE_MANAJER => [
                'badgeClass' => 'bg-orange-100 text-orange-700 border-orange-200',
                'scopeNote' => 'Akses analitik dashboard, persetujuan operasional, dan ekspor ringkasan.',
                'permissions' => ['Ringkasan Dashboard', 'Ekspor Ringkasan CSV', 'Pantau Stok Minimum', 'Laporan Analitik (Tahap Lanjutan)'],
            ],
            User::ROLE_PETUGAS_GUDANG => [
                'badgeClass' => 'bg-rose-100 text-rose-700 border-rose-200',
                'scopeNote' => 'Akses operasional gudang, monitoring stok minimum, dan riwayat keluar-masuk.',
                'permissions' => ['Ringkasan Dashboard', 'Pantau Stok Minimum', 'Transaksi Gudang (Tahap Lanjutan)'],
            ],
            default => [
                'badgeClass' => 'bg-amber-100 text-amber-800 border-amber-200',
                'scopeNote' => 'Akses baca ringkasan dashboard dan aktivitas umum (tanpa ekspor & peringatan gudang).',
                'permissions' => ['Ringkasan Dashboard (Baca)', 'Grafik Transaksi', 'Aktivitas Terbaru'],
            ],
        };
    }
}

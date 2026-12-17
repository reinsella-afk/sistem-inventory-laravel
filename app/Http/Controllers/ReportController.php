<?php

namespace App\Http\Controllers;

use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const TYPES = [
        'incoming' => 'Laporan Barang Masuk',
        'outgoing' => 'Laporan Barang Keluar',
        'stock' => 'Laporan Stok Barang',
        'opname' => 'Laporan Stock Opname',
    ];

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);

        return view('reports.index', $report);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $report = $this->buildReport($request);
        $type = $report['type'];
        $filename = "laporan-{$type}-" . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [self::TYPES[$report['type']] ?? 'Laporan']);
            fputcsv($handle, ['Periode', $report['dateFrom'] . ' s/d ' . $report['dateTo']]);
            fputcsv($handle, []);
            fputcsv($handle, $report['columns']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printView(Request $request): View
    {
        $report = $this->buildReport($request);

        return view('reports.print', $report);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(Request $request): array
    {
        $type = (string) $request->query('type', 'incoming');
        if (! array_key_exists($type, self::TYPES)) {
            $type = 'incoming';
        }

        $dateFrom = (string) $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->query('date_to', now()->toDateString());

        if ($type === 'incoming' || $type === 'outgoing') {
            $txType = $type === 'incoming' ? 'in' : 'out';
            $records = InventoryTransaction::with(['item.unit', 'supplier', 'user'])
                ->where('type', $txType)
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('transacted_at', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('transacted_at', '<=', $dateTo))
                ->orderByDesc('transacted_at')
                ->get();

            $columns = $type === 'incoming'
                ? ['Tanggal', 'Kode Referensi', 'Kode SKU', 'Nama Barang', 'Supplier', 'Jumlah', 'Petugas', 'Catatan']
                : ['Tanggal', 'Kode Referensi', 'Kode SKU', 'Nama Barang', 'Jumlah', 'Petugas', 'Status', 'Catatan'];

            $rows = $records->map(function (InventoryTransaction $tx) use ($type): array {
                $unit = $tx->item?->unit?->abbreviation ?? 'pcs';
                if ($type === 'incoming') {
                    return [
                        $tx->transacted_at?->format('Y-m-d H:i') ?? '-',
                        $tx->reference_code,
                        $tx->item?->sku ?? '-',
                        $tx->item?->name ?? '-',
                        $tx->supplier?->name ?? '-',
                        $tx->quantity . ' ' . $unit,
                        $tx->user?->name ?? 'Sistem',
                        $tx->notes ?? '-',
                    ];
                }

                return [
                    $tx->transacted_at?->format('Y-m-d H:i') ?? '-',
                    $tx->reference_code,
                    $tx->item?->sku ?? '-',
                    $tx->item?->name ?? '-',
                    $tx->quantity . ' ' . $unit,
                    $tx->user?->name ?? 'Sistem',
                    $tx->status,
                    $tx->notes ?? '-',
                ];
            });

            $summaryCards = [
                ['label' => 'Total Transaksi', 'value' => number_format($records->count())],
                ['label' => 'Total Kuantitas', 'value' => number_format((int) $records->sum('quantity')) . ' unit'],
                ['label' => 'SKU Terlibat', 'value' => number_format($records->pluck('item_id')->unique()->count())],
            ];
        } elseif ($type === 'stock') {
            $items = Item::with(['category', 'unit', 'location'])
                ->orderBy('name')
                ->get();

            $columns = ['Kode SKU', 'Nama Barang', 'Kategori', 'Lokasi', 'Stok Tersedia', 'Stok Minimum', 'Status'];
            $rows = $items->map(function (Item $item): array {
                $unit = $item->unit?->abbreviation ?? 'pcs';
                return [
                    $item->sku,
                    $item->name,
                    $item->category?->name ?? '-',
                    $item->location?->displayLabel() ?? '-',
                    $item->stock . ' ' . $unit,
                    $item->min_stock . ' ' . $unit,
                    $item->isLowStock() ? 'Menipis' : 'Aman',
                ];
            });

            $lowCount = $items->filter(fn (Item $item): bool => $item->isLowStock())->count();
            $summaryCards = [
                ['label' => 'Total SKU', 'value' => number_format($items->count())],
                ['label' => 'Total Unit Tersedia', 'value' => number_format((int) $items->sum('stock'))],
                ['label' => 'SKU Stok Menipis', 'value' => number_format($lowCount)],
            ];
        } else {
            $opnames = StockOpname::with(['item.unit', 'recorder', 'approver'])
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('opname_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('opname_date', '<=', $dateTo))
                ->orderByDesc('opname_date')
                ->get();

            $columns = ['Tanggal', 'Kode Opname', 'Barang', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Status', 'Petugas', 'Disetujui Oleh'];
            $rows = $opnames->map(function (StockOpname $opname): array {
                $unit = $opname->item?->unit?->abbreviation ?? 'pcs';
                $diff = ($opname->difference > 0 ? '+' : '') . $opname->difference . ' ' . $unit;
                return [
                    $opname->opname_date?->format('Y-m-d') ?? '-',
                    $opname->opname_code,
                    $opname->item?->name ?? '-',
                    $opname->system_stock . ' ' . $unit,
                    $opname->physical_stock . ' ' . $unit,
                    $diff,
                    $opname->statusLabel(),
                    $opname->recorder?->name ?? '-',
                    $opname->approver?->name ?? '-',
                ];
            });

            $summaryCards = [
                ['label' => 'Total Catatan Opname', 'value' => number_format($opnames->count())],
                ['label' => 'Sudah Disetujui', 'value' => number_format($opnames->where('status', StockOpname::STATUS_APPROVED)->count())],
                ['label' => 'Menunggu Persetujuan', 'value' => number_format($opnames->where('status', StockOpname::STATUS_PENDING)->count())],
            ];
        }

        return [
            'type' => $type,
            'types' => self::TYPES,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'columns' => $columns,
            'rows' => $rows instanceof Collection ? $rows->values()->all() : $rows,
            'summaryCards' => $summaryCards,
        ];
    }
}

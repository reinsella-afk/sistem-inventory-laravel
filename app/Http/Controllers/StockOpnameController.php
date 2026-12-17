<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $itemId = (string) $request->query('item_id', '');

        $opnames = StockOpname::with(['item.unit', 'recorder', 'approver'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('opname_code', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('item', fn ($iq) => $iq
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->when($statusFilter !== '' && array_key_exists($statusFilter, StockOpname::STATUSES), function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($itemId !== '', fn ($query) => $query->where('item_id', $itemId))
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('stock.opnames.index', [
            'opnames' => $opnames,
            'statuses' => StockOpname::STATUSES,
            'items' => Item::with('unit')->orderBy('name')->get(),
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
                'item_id' => $itemId,
            ],
        ]);
    }

    public function create(): View
    {
        return view('stock.opnames.create', [
            'items' => Item::with(['unit', 'location'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opname_date' => ['required', 'date'],
            'item_id' => ['required', 'exists:items,id'],
            'physical_stock' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'opname_date.required' => 'Tanggal stock opname wajib diisi.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'physical_stock.required' => 'Stok fisik wajib diisi.',
            'physical_stock.integer' => 'Stok fisik harus berupa angka bulat.',
            'physical_stock.min' => 'Stok fisik tidak boleh negatif.',
        ]);

        $item = Item::with('unit')->findOrFail($validated['item_id']);
        $systemStock = (int) $item->stock;
        $physicalStock = (int) $validated['physical_stock'];
        $difference = $physicalStock - $systemStock;
        $opnameCode = 'OPN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(3));

        $opname = StockOpname::create([
            'opname_code' => $opnameCode,
            'item_id' => $item->id,
            'recorded_by' => $request->user()->id,
            'opname_date' => $validated['opname_date'],
            'system_stock' => $systemStock,
            'physical_stock' => $physicalStock,
            'difference' => $difference,
            'notes' => $validated['notes'],
            'status' => StockOpname::STATUS_PENDING,
        ]);

        $unitAbbr = $item->unit?->abbreviation ?? 'pcs';
        $diffText = ($difference >= 0 ? '+' : '') . $difference;

        AuditLogger::record(
            'created',
            $opname,
            "Mencatat stock opname {$opnameCode}: [{$item->sku}] {$item->name} (Sistem {$systemStock}, Fisik {$physicalStock}, Selisih {$diffText} {$unitAbbr})",
            null,
            $opname->only(['id', 'opname_code', 'item_id', 'opname_date', 'system_stock', 'physical_stock', 'difference', 'status'])
        );

        NotificationService::notifyRoles(
            [User::ROLE_ADMIN, User::ROLE_MANAJER],
            \App\Models\InventoryNotification::TYPE_STOCK_OPNAME,
            "Stock Opname Baru ({$opnameCode})",
            "Hasil opname [{$item->sku}] {$item->name} (selisih {$diffText} {$unitAbbr}) menunggu persetujuan penyesuaian.",
            route('stock-opnames.index')
        );

        return redirect()
            ->route('stock-opnames.index')
            ->with('status', "Stock opname {$opnameCode} berhasil dicatat dan menunggu persetujuan penyesuaian oleh Manajer.");
    }

    public function approve(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== StockOpname::STATUS_PENDING) {
            return back()->with('error', 'Hanya stock opname berstatus Menunggu Persetujuan yang dapat disetujui.');
        }

        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $manager = $request->user();

        $updated = DB::transaction(function () use ($stockOpname, $validated, $manager): array {
            $lockedOpname = StockOpname::lockForUpdate()->findOrFail($stockOpname->id);
            $item = Item::with('unit')->lockForUpdate()->findOrFail($lockedOpname->item_id);

            $oldItemStock = (int) $item->stock;
            $newItemStock = (int) $lockedOpname->physical_stock;
            $effectiveDelta = $newItemStock - $oldItemStock;

            $oldValues = [
                'status' => $lockedOpname->status,
                'item_stock' => $oldItemStock,
            ];

            $item->update(['stock' => $newItemStock]);

            $now = now();
            $lockedOpname->update([
                'status' => StockOpname::STATUS_APPROVED,
                'approved_by' => $manager->id,
                'approval_notes' => ($validated['approval_notes'] ?? null) ?: 'Penyesuaian stok fisik disetujui oleh Manajer.',
                'approved_at' => $now,
            ]);

            $unitAbbr = $item->unit?->abbreviation ?? 'pcs';

            if ($effectiveDelta !== 0) {
                $txType = $effectiveDelta > 0 ? 'in' : 'out';
                $absQty = abs($effectiveDelta);
                $refCode = 'OPN-ADJ-' . $now->format('YmdHis') . '-' . Str::upper(Str::random(3));

                InventoryTransaction::create([
                    'item_id' => $item->id,
                    'user_id' => $manager->id,
                    'type' => $txType,
                    'quantity' => $absQty,
                    'reference_code' => $refCode,
                    'status' => 'Penyesuaian Opname',
                    'notes' => "Penyesuaian {$lockedOpname->opname_code}: {$lockedOpname->notes}",
                    'transacted_at' => $now,
                ]);

                ActivityLog::create([
                    'user_id' => $manager->id,
                    'activity_type' => $txType === 'in' ? 'masuk' : 'keluar',
                    'title' => "Penyesuaian Stock Opname: {$item->name}",
                    'description' => "Persetujuan {$lockedOpname->opname_code} oleh {$manager->name}",
                    'quantity_badge' => ($effectiveDelta > 0 ? '+' : '-') . "{$absQty} {$unitAbbr}",
                    'status' => 'Selesai',
                    'occurred_at' => $now,
                ]);
            }

            AuditLogger::record(
                'updated',
                $lockedOpname,
                "Menyetujui stock opname {$lockedOpname->opname_code}: stok [{$item->sku}] {$item->name} disesuaikan dari {$oldItemStock} menjadi {$newItemStock} {$unitAbbr}",
                $oldValues,
                [
                    'status' => StockOpname::STATUS_APPROVED,
                    'approved_by' => $manager->id,
                    'item_stock' => $newItemStock,
                    'difference' => $lockedOpname->difference,
                ]
            );

            return [$item, $lockedOpname];
        });

        /** @var Item $updatedItem */
        [$updatedItem, $opnameRecord] = $updated;
        $unitAbbr = $updatedItem->unit?->abbreviation ?? 'pcs';

        NotificationService::notifyLowStockIfNeeded($updatedItem);

        return redirect()
            ->route('stock-opnames.index')
            ->with('status', "Stock opname {$opnameRecord->opname_code} disetujui. Stok {$updatedItem->name} diperbarui menjadi {$updatedItem->stock} {$unitAbbr}.");
    }

    public function reject(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== StockOpname::STATUS_PENDING) {
            return back()->with('error', 'Hanya stock opname berstatus Menunggu Persetujuan yang dapat ditolak.');
        }

        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $manager = $request->user();
        $oldValues = $stockOpname->only(['status', 'approved_by', 'approval_notes', 'approved_at']);

        $stockOpname->update([
            'status' => StockOpname::STATUS_REJECTED,
            'approved_by' => $manager->id,
            'approval_notes' => ($validated['approval_notes'] ?? null) ?: 'Penyesuaian ditolak oleh Manajer.',
            'approved_at' => now(),
        ]);

        AuditLogger::record(
            'updated',
            $stockOpname,
            "Menolak penyesuaian stock opname {$stockOpname->opname_code}",
            $oldValues,
            $stockOpname->fresh()->only(['status', 'approved_by', 'approval_notes', 'approved_at'])
        );

        return redirect()
            ->route('stock-opnames.index')
            ->with('status', "Penyesuaian stock opname {$stockOpname->opname_code} telah ditolak (stok sistem tidak diubah).");
    }
}

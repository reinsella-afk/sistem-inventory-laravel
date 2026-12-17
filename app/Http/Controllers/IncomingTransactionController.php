<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IncomingTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $supplierId = (string) $request->query('supplier_id', '');
        $itemId = (string) $request->query('item_id', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $transactions = InventoryTransaction::with(['item.unit', 'supplier', 'user'])
            ->where('type', 'in')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('reference_code', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('item', fn ($iq) => $iq
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($supplierId !== '', fn ($query) => $query->where('supplier_id', $supplierId))
            ->when($itemId !== '', fn ($query) => $query->where('item_id', $itemId))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('transacted_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('transacted_at', '<=', $dateTo))
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('transactions.incoming.index', [
            'transactions' => $transactions,
            'suppliers' => Supplier::orderBy('name')->get(),
            'items' => Item::with('unit')->orderBy('name')->get(),
            'filters' => [
                'q' => $search,
                'supplier_id' => $supplierId,
                'item_id' => $itemId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function create(): View
    {
        return view('transactions.incoming.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'items' => Item::with(['unit', 'category'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transacted_date' => ['required', 'date'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'transacted_date.required' => 'Tanggal transaksi wajib diisi.',
            'transacted_date.date' => 'Format tanggal tidak valid.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak valid.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'quantity.required' => 'Jumlah barang masuk wajib diisi.',
            'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'quantity.min' => 'Jumlah barang masuk minimal 1.',
        ]);

        $actor = $request->user();
        $supplier = Supplier::findOrFail($validated['supplier_id']);

        $result = DB::transaction(function () use ($validated, $actor, $supplier): array {
            $item = Item::with('unit')->lockForUpdate()->findOrFail($validated['item_id']);
            $oldStock = (int) $item->stock;
            $qty = (int) $validated['quantity'];
            $newStock = $oldStock + $qty;

            $item->update(['stock' => $newStock]);

            $referenceCode = 'TRX-IN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
            $transactedAt = Carbon::parse($validated['transacted_date'])->setTimeFromTimeString(now()->format('H:i:s'));

            $transaction = InventoryTransaction::create([
                'item_id' => $item->id,
                'user_id' => $actor->id,
                'supplier_id' => $supplier->id,
                'type' => 'in',
                'quantity' => $qty,
                'reference_code' => $referenceCode,
                'status' => 'Selesai',
                'notes' => $validated['notes'] ?: "Barang masuk dari {$supplier->name}",
                'transacted_at' => $transactedAt,
            ]);

            $unitAbbr = $item->unit?->abbreviation ?? 'pcs';

            ActivityLog::create([
                'user_id' => $actor->id,
                'activity_type' => 'masuk',
                'title' => "Penerimaan {$item->name}",
                'description' => "Barang masuk dari {$supplier->name} ({$referenceCode})",
                'quantity_badge' => "+{$qty} {$unitAbbr}",
                'status' => 'Selesai',
                'occurred_at' => $transactedAt,
            ]);

            AuditLogger::record(
                'created',
                $transaction,
                "Transaksi barang masuk {$referenceCode}: [{$item->sku}] {$item->name} (+{$qty} {$unitAbbr}) dari {$supplier->name}",
                ['item_stock' => $oldStock],
                [
                    'reference_code' => $referenceCode,
                    'item_id' => $item->id,
                    'supplier_id' => $supplier->id,
                    'quantity' => $qty,
                    'item_stock' => $newStock,
                ]
            );

            return [$item, $transaction];
        });

        /** @var Item $updatedItem */
        [$updatedItem, $createdTx] = $result;
        $unitAbbr = $updatedItem->unit?->abbreviation ?? 'pcs';

        NotificationService::notifyRoles(
            [User::ROLE_ADMIN, User::ROLE_MANAJER, User::ROLE_PETUGAS_GUDANG],
            \App\Models\InventoryNotification::TYPE_TRANSACTION_IN,
            "Barang Masuk: {$updatedItem->name}",
            "{$actor->name} mencatat {$createdTx->reference_code} (+{$createdTx->quantity} {$unitAbbr}) dari {$supplier->name}.",
            route('incoming-transactions.index')
        );

        return redirect()
            ->route('incoming-transactions.index')
            ->with('status', "Transaksi {$createdTx->reference_code} berhasil dicatat. Stok {$updatedItem->name} bertambah menjadi {$updatedItem->stock} {$unitAbbr}.");
    }
}

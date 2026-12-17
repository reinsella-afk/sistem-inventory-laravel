<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\OutgoingRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OutgoingRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $itemId = (string) $request->query('item_id', '');

        $query = OutgoingRequest::with(['item.unit', 'requester', 'manager', 'warehouseOfficer', 'transaction'])
            ->when($user->hasRole(User::ROLE_PENGGUNA), fn ($q) => $q->where('requester_id', $user->id))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('request_code', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhereHas('item', fn ($iq) => $iq
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"))
                        ->orWhereHas('requester', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($statusFilter !== '' && array_key_exists($statusFilter, OutgoingRequest::STATUSES), function ($q) use ($statusFilter): void {
                $q->where('status', $statusFilter);
            })
            ->when($itemId !== '', fn ($q) => $q->where('item_id', $itemId));

        $requests = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $baseCountQuery = OutgoingRequest::query()
            ->when($user->hasRole(User::ROLE_PENGGUNA), fn ($q) => $q->where('requester_id', $user->id));

        $statusCounts = [
            'pending' => (clone $baseCountQuery)->where('status', OutgoingRequest::STATUS_PENDING)->count(),
            'approved' => (clone $baseCountQuery)->where('status', OutgoingRequest::STATUS_APPROVED)->count(),
            'completed' => (clone $baseCountQuery)->where('status', OutgoingRequest::STATUS_COMPLETED)->count(),
            'rejected' => (clone $baseCountQuery)->where('status', OutgoingRequest::STATUS_REJECTED)->count(),
        ];

        return view('transactions.outgoing.index', [
            'requests' => $requests,
            'statuses' => OutgoingRequest::STATUSES,
            'statusCounts' => $statusCounts,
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
        return view('transactions.outgoing.create', [
            'items' => Item::with(['unit', 'category'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'requested_at' => ['required', 'date'],
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:500'],
        ], [
            'requested_at.required' => 'Tanggal permintaan wajib diisi.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'quantity.required' => 'Jumlah permintaan wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah permintaan minimal 1.',
            'purpose.required' => 'Keperluan/alasan permintaan wajib diisi.',
        ]);

        $item = Item::with('unit')->findOrFail($validated['item_id']);
        $user = $request->user();
        $requestCode = 'REQ-OUT-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(3));

        $outgoingRequest = OutgoingRequest::create([
            'request_code' => $requestCode,
            'item_id' => $item->id,
            'requester_id' => $user->id,
            'quantity' => (int) $validated['quantity'],
            'requested_at' => $validated['requested_at'],
            'purpose' => $validated['purpose'],
            'status' => OutgoingRequest::STATUS_PENDING,
        ]);

        $unitAbbr = $item->unit?->abbreviation ?? 'pcs';

        AuditLogger::record(
            'created',
            $outgoingRequest,
            "Mengajukan permintaan barang keluar {$requestCode}: [{$item->sku}] {$item->name} ({$outgoingRequest->quantity} {$unitAbbr})",
            null,
            $outgoingRequest->only(['id', 'request_code', 'item_id', 'requester_id', 'quantity', 'requested_at', 'purpose', 'status'])
        );

        NotificationService::notifyRoles(
            [User::ROLE_ADMIN, User::ROLE_MANAJER],
            \App\Models\InventoryNotification::TYPE_OUTGOING_REQUEST,
            "Permintaan Barang Keluar Baru ({$requestCode})",
            "{$user->name} mengajukan pengeluaran {$outgoingRequest->quantity} {$unitAbbr} {$item->name}.",
            route('outgoing-requests.index')
        );

        return redirect()
            ->route('outgoing-requests.index')
            ->with('status', "Permintaan {$requestCode} berhasil diajukan dan menunggu persetujuan Manajer.");
    }

    public function approve(Request $request, OutgoingRequest $outgoingRequest): RedirectResponse
    {
        if ($outgoingRequest->status !== OutgoingRequest::STATUS_PENDING) {
            return back()->with('error', 'Hanya permintaan berstatus Menunggu Persetujuan yang dapat disetujui.');
        }

        $validated = $request->validate([
            'manager_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldValues = $outgoingRequest->only(['status', 'manager_id', 'manager_notes', 'reviewed_at']);
        $manager = $request->user();

        $outgoingRequest->update([
            'status' => OutgoingRequest::STATUS_APPROVED,
            'manager_id' => $manager->id,
            'manager_notes' => ($validated['manager_notes'] ?? null) ?: 'Disetujui untuk diproses oleh gudang.',
            'reviewed_at' => now(),
        ]);

        AuditLogger::record(
            'updated',
            $outgoingRequest,
            "Menyetujui permintaan barang keluar {$outgoingRequest->request_code}",
            $oldValues,
            $outgoingRequest->fresh()->only(['status', 'manager_id', 'manager_notes', 'reviewed_at'])
        );

        NotificationService::notifyUser(
            $outgoingRequest->requester_id,
            \App\Models\InventoryNotification::TYPE_OUTGOING_REQUEST,
            "Permintaan {$outgoingRequest->request_code} Disetujui",
            "Permintaan Anda telah disetujui oleh {$manager->name} dan diteruskan ke gudang.",
            route('outgoing-requests.index')
        );

        NotificationService::notifyRoles(
            [User::ROLE_PETUGAS_GUDANG],
            \App\Models\InventoryNotification::TYPE_OUTGOING_REQUEST,
            "Siap Diproses: {$outgoingRequest->request_code}",
            "Permintaan {$outgoingRequest->request_code} disetujui Manajer dan siap diproses keluar.",
            route('outgoing-requests.index')
        );

        return redirect()
            ->route('outgoing-requests.index')
            ->with('status', "Permintaan {$outgoingRequest->request_code} disetujui. Menunggu proses pengeluaran oleh Petugas Gudang.");
    }

    public function reject(Request $request, OutgoingRequest $outgoingRequest): RedirectResponse
    {
        if ($outgoingRequest->status !== OutgoingRequest::STATUS_PENDING) {
            return back()->with('error', 'Hanya permintaan berstatus Menunggu Persetujuan yang dapat ditolak.');
        }

        $validated = $request->validate([
            'manager_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldValues = $outgoingRequest->only(['status', 'manager_id', 'manager_notes', 'reviewed_at']);
        $manager = $request->user();

        $outgoingRequest->update([
            'status' => OutgoingRequest::STATUS_REJECTED,
            'manager_id' => $manager->id,
            'manager_notes' => ($validated['manager_notes'] ?? null) ?: 'Permintaan ditolak oleh Manajer.',
            'reviewed_at' => now(),
        ]);

        AuditLogger::record(
            'updated',
            $outgoingRequest,
            "Menolak permintaan barang keluar {$outgoingRequest->request_code}",
            $oldValues,
            $outgoingRequest->fresh()->only(['status', 'manager_id', 'manager_notes', 'reviewed_at'])
        );

        NotificationService::notifyUser(
            $outgoingRequest->requester_id,
            \App\Models\InventoryNotification::TYPE_OUTGOING_REQUEST,
            "Permintaan {$outgoingRequest->request_code} Ditolak",
            "Permintaan Anda ditolak oleh {$manager->name}: {$outgoingRequest->manager_notes}",
            route('outgoing-requests.index')
        );

        return redirect()
            ->route('outgoing-requests.index')
            ->with('status', "Permintaan {$outgoingRequest->request_code} telah ditolak.");
    }

    public function process(Request $request, OutgoingRequest $outgoingRequest): RedirectResponse
    {
        if ($outgoingRequest->status !== OutgoingRequest::STATUS_APPROVED) {
            return back()->with('error', 'Permintaan hanya dapat diproses setelah disetujui oleh Manajer.');
        }

        $officer = $request->user();

        try {
            $result = DB::transaction(function () use ($outgoingRequest, $officer): array {
                $lockedRequest = OutgoingRequest::lockForUpdate()->findOrFail($outgoingRequest->id);
                if ($lockedRequest->status !== OutgoingRequest::STATUS_APPROVED) {
                    throw new \RuntimeException('Status permintaan sudah berubah dan tidak dapat diproses.');
                }

                $item = Item::with('unit')->lockForUpdate()->findOrFail($lockedRequest->item_id);
                $oldStock = (int) $item->stock;
                $qty = (int) $lockedRequest->quantity;

                if ($oldStock < $qty) {
                    $unitAbbr = $item->unit?->abbreviation ?? 'pcs';
                    throw new \RuntimeException("Stok {$item->name} tidak mencukupi (tersedia {$oldStock} {$unitAbbr}, diminta {$qty} {$unitAbbr}).");
                }

                $newStock = $oldStock - $qty;
                $item->update(['stock' => $newStock]);

                $referenceCode = 'TRX-OUT-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
                $now = now();

                $transaction = InventoryTransaction::create([
                    'item_id' => $item->id,
                    'user_id' => $officer->id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'reference_code' => $referenceCode,
                    'status' => 'Selesai',
                    'notes' => "Realisasi {$lockedRequest->request_code}: {$lockedRequest->purpose}",
                    'transacted_at' => $now,
                ]);

                $oldRequestValues = $lockedRequest->only(['status', 'warehouse_officer_id', 'processed_at', 'inventory_transaction_id', 'item_stock']);
                $oldRequestValues['item_stock'] = $oldStock;

                $lockedRequest->update([
                    'status' => OutgoingRequest::STATUS_COMPLETED,
                    'warehouse_officer_id' => $officer->id,
                    'processed_at' => $now,
                    'inventory_transaction_id' => $transaction->id,
                ]);

                $unitAbbr = $item->unit?->abbreviation ?? 'pcs';

                ActivityLog::create([
                    'user_id' => $officer->id,
                    'activity_type' => 'keluar',
                    'title' => "Pengeluaran {$item->name}",
                    'description' => "Realisasi permintaan {$lockedRequest->request_code} ({$referenceCode})",
                    'quantity_badge' => "-{$qty} {$unitAbbr}",
                    'status' => 'Selesai',
                    'occurred_at' => $now,
                ]);

                if ($item->isLowStock()) {
                    ActivityLog::create([
                        'user_id' => $officer->id,
                        'activity_type' => 'stok_minimum',
                        'title' => "Peringatan Stok Minimum: {$item->name}",
                        'description' => "Sisa stok {$newStock} {$unitAbbr} mencapai/di bawah batas minimum {$item->min_stock} {$unitAbbr}",
                        'quantity_badge' => "{$newStock} / {$item->min_stock} {$unitAbbr}",
                        'status' => 'Peringatan',
                        'occurred_at' => $now,
                    ]);
                }

                AuditLogger::record(
                    'updated',
                    $lockedRequest,
                    "Memproses pengeluaran barang {$lockedRequest->request_code} -> {$referenceCode}: [{$item->sku}] {$item->name} (-{$qty} {$unitAbbr})",
                    $oldRequestValues,
                    [
                        'status' => OutgoingRequest::STATUS_COMPLETED,
                        'warehouse_officer_id' => $officer->id,
                        'inventory_transaction_id' => $transaction->id,
                        'reference_code' => $referenceCode,
                        'item_stock' => $newStock,
                    ]
                );

                return [$item, $transaction];
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        /** @var Item $updatedItem */
        [$updatedItem, $tx] = $result;
        $unitAbbr = $updatedItem->unit?->abbreviation ?? 'pcs';

        NotificationService::notifyUser(
            $outgoingRequest->requester_id,
            \App\Models\InventoryNotification::TYPE_TRANSACTION_OUT,
            "Barang Keluar Diproses ({$tx->reference_code})",
            "Permintaan {$outgoingRequest->request_code} ({$tx->quantity} {$unitAbbr} {$updatedItem->name}) selesai dikeluarkan.",
            route('outgoing-requests.index')
        );

        NotificationService::notifyLowStockIfNeeded($updatedItem);

        return redirect()
            ->route('outgoing-requests.index')
            ->with('status', "Pengeluaran {$outgoingRequest->request_code} selesai diproses ({$tx->reference_code}). Sisa stok {$updatedItem->name}: {$updatedItem->stock} {$unitAbbr}.");
    }
}

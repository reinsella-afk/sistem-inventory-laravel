<?php

namespace Database\Seeders;

use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\OutgoingRequest;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class Phase3DemoSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = Supplier::orderBy('id')->get();
        if ($suppliers->isNotEmpty()) {
            InventoryTransaction::where('type', 'in')
                ->whereNull('supplier_id')
                ->get()
                ->each(function (InventoryTransaction $tx, int $idx) use ($suppliers): void {
                    $tx->update(['supplier_id' => $suppliers[$idx % $suppliers->count()]->id]);
                });
        }

        if (OutgoingRequest::query()->exists() || StockOpname::query()->exists()) {
            return;
        }

        $manajer = User::where('email', 'manajer@inventory.test')->first();
        $gudang = User::where('email', 'gudang@inventory.test')->first();
        $pengguna = User::where('email', 'pengguna@inventory.test')->first();

        $hvs = Item::where('sku', 'ATK-001')->first();
        $kardus = Item::where('sku', 'KMS-001')->first();
        $laptop = Item::where('sku', 'ELK-001')->first();
        $tinta = Item::where('sku', 'ATK-002')->first();

        $now = CarbonImmutable::now();

        if ($pengguna && $manajer && $gudang && $hvs && $kardus && $laptop && $tinta) {
            OutgoingRequest::create([
                'request_code' => 'REQ-OUT-2026001',
                'item_id' => $hvs->id,
                'requester_id' => $pengguna->id,
                'quantity' => 15,
                'requested_at' => $now->toDateString(),
                'purpose' => 'Kebutuhan cetak dokumen administrasi bulanan',
                'status' => OutgoingRequest::STATUS_PENDING,
            ]);

            OutgoingRequest::create([
                'request_code' => 'REQ-OUT-2026002',
                'item_id' => $kardus->id,
                'requester_id' => $pengguna->id,
                'quantity' => 30,
                'requested_at' => $now->subDay()->toDateString(),
                'purpose' => 'Pengiriman paket operasional ke cabang',
                'status' => OutgoingRequest::STATUS_APPROVED,
                'manager_id' => $manajer->id,
                'manager_notes' => 'Disetujui sesuai jadwal distribusi minggu ini.',
                'reviewed_at' => $now->subHours(10),
            ]);

            $completedTx = InventoryTransaction::where('type', 'out')->latest('transacted_at')->first();
            OutgoingRequest::create([
                'request_code' => 'REQ-OUT-2026003',
                'item_id' => $laptop->id,
                'requester_id' => $pengguna->id,
                'quantity' => 2,
                'requested_at' => $now->subDays(3)->toDateString(),
                'purpose' => 'Perangkat kerja tim onboarding baru',
                'status' => OutgoingRequest::STATUS_COMPLETED,
                'manager_id' => $manajer->id,
                'manager_notes' => 'Disetujui oleh manajer.',
                'reviewed_at' => $now->subDays(3)->addHours(2),
                'warehouse_officer_id' => $gudang->id,
                'processed_at' => $now->subDays(2),
                'inventory_transaction_id' => $completedTx?->id,
            ]);

            OutgoingRequest::create([
                'request_code' => 'REQ-OUT-2026004',
                'item_id' => $tinta->id,
                'requester_id' => $pengguna->id,
                'quantity' => 20,
                'requested_at' => $now->subDays(4)->toDateString(),
                'purpose' => 'Permintaan stok cadangan printer',
                'status' => OutgoingRequest::STATUS_REJECTED,
                'manager_id' => $manajer->id,
                'manager_notes' => 'Ditolak sementara karena stok tinta sedang menipis.',
                'reviewed_at' => $now->subDays(4)->addHours(3),
            ]);
        }

        if ($gudang && $manajer && $hvs && $kardus && $tinta) {
            StockOpname::create([
                'opname_code' => 'OPN-2026001',
                'item_id' => $kardus->id,
                'recorded_by' => $gudang->id,
                'opname_date' => $now->toDateString(),
                'system_stock' => $kardus->stock,
                'physical_stock' => max(0, $kardus->stock - 4),
                'difference' => -4,
                'notes' => 'Ditemukan 4 kardus rusak akibat lembap di rak bawah.',
                'status' => StockOpname::STATUS_PENDING,
            ]);

            StockOpname::create([
                'opname_code' => 'OPN-2026002',
                'item_id' => $hvs->id,
                'recorded_by' => $gudang->id,
                'opname_date' => $now->subDays(5)->toDateString(),
                'system_stock' => 182,
                'physical_stock' => 185,
                'difference' => 3,
                'notes' => 'Penyesuaian hasil hitung fisik akhir pekan.',
                'status' => StockOpname::STATUS_APPROVED,
                'approved_by' => $manajer->id,
                'approval_notes' => 'Sesuai hasil verifikasi ulang gudang.',
                'approved_at' => $now->subDays(4),
            ]);
        }
    }
}

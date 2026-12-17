<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\OutgoingRequest;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3TransactionsAndStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_incoming_transaction_increases_stock_records_mutation_and_audit_log(): void
    {
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();
        $supplier = Supplier::firstOrFail();
        $item = Item::where('sku', 'ELK-001')->firstOrFail();
        $initialStock = (int) $item->stock;

        $this->actingAs($pengguna)->get(route('incoming-transactions.index'))->assertForbidden();
        $this->actingAs($pengguna)->post(route('incoming-transactions.store'), [])->assertForbidden();

        $this->actingAs($gudang)
            ->post(route('incoming-transactions.store'), [
                'transacted_date' => now()->toDateString(),
                'supplier_id' => $supplier->id,
                'item_id' => $item->id,
                'quantity' => 12,
                'notes' => 'Pengadaan tambahan Q4',
            ])
            ->assertRedirect(route('incoming-transactions.index'));

        $item->refresh();
        $this->assertSame($initialStock + 12, (int) $item->stock);

        $tx = InventoryTransaction::where('item_id', $item->id)
            ->where('type', 'in')
            ->where('quantity', 12)
            ->latest('id')
            ->first();
        $this->assertNotNull($tx);
        $this->assertSame($supplier->id, (int) $tx->supplier_id);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'InventoryTransaction',
            'auditable_id' => $tx->id,
            'action' => 'created',
        ]);

        // Kartu stok menampilkan mutasi terbaru
        $this->actingAs($gudang)
            ->get(route('items.stock-card', $item))
            ->assertOk()
            ->assertSee($tx->reference_code);
    }

    public function test_outgoing_request_workflow_submit_approve_reject_and_process_with_stock_check(): void
    {
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();

        $item = Item::where('sku', 'ATK-001')->firstOrFail();
        $initialStock = (int) $item->stock;

        // 1. Pengguna mengajukan permintaan barang keluar
        $this->actingAs($pengguna)
            ->post(route('outgoing-requests.store'), [
                'requested_at' => now()->toDateString(),
                'item_id' => $item->id,
                'quantity' => 10,
                'purpose' => 'Cetak dokumen audit',
            ])
            ->assertRedirect(route('outgoing-requests.index'));

        $req = OutgoingRequest::latest('id')->firstOrFail();
        $this->assertSame(OutgoingRequest::STATUS_PENDING, $req->status);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'OutgoingRequest',
            'auditable_id' => $req->id,
            'action' => 'created',
        ]);

        // Petugas gudang tidak bisa menyetujui, dan tidak bisa memproses sebelum disetujui manajer
        $this->actingAs($gudang)->post(route('outgoing-requests.approve', $req))->assertForbidden();
        $this->actingAs($gudang)->post(route('outgoing-requests.process', $req))->assertSessionHas('error');

        // Pengguna tidak bisa approve atau process
        $this->actingAs($pengguna)->post(route('outgoing-requests.approve', $req))->assertForbidden();
        $this->actingAs($pengguna)->post(route('outgoing-requests.process', $req))->assertForbidden();

        // 2. Manajer menyetujui permintaan
        $this->actingAs($manajer)
            ->post(route('outgoing-requests.approve', $req), [
                'manager_notes' => 'Disetujui sesuai kebutuhan.',
            ])
            ->assertRedirect(route('outgoing-requests.index'));

        $req->refresh();
        $this->assertSame(OutgoingRequest::STATUS_APPROVED, $req->status);

        // 3. Petugas gudang memproses pengeluaran -> stok berkurang & mutasi tercatat
        $this->actingAs($gudang)
            ->post(route('outgoing-requests.process', $req))
            ->assertRedirect(route('outgoing-requests.index'));

        $req->refresh();
        $item->refresh();
        $this->assertSame(OutgoingRequest::STATUS_COMPLETED, $req->status);
        $this->assertNotNull($req->inventory_transaction_id);
        $this->assertSame($initialStock - 10, (int) $item->stock);

        $this->assertDatabaseHas('inventory_transactions', [
            'id' => $req->inventory_transaction_id,
            'type' => 'out',
            'quantity' => 10,
        ]);

        // 4. Permintaan melebihi stok gagal diproses oleh petugas gudang
        $this->actingAs($pengguna)->post(route('outgoing-requests.store'), [
            'requested_at' => now()->toDateString(),
            'item_id' => $item->id,
            'quantity' => $item->stock + 500,
            'purpose' => 'Permintaan berlebih',
        ])->assertRedirect(route('outgoing-requests.index'));

        $overReq = OutgoingRequest::latest('id')->firstOrFail();
        $this->actingAs($manajer)->post(route('outgoing-requests.approve', $overReq))->assertRedirect();
        $this->actingAs($gudang)->post(route('outgoing-requests.process', $overReq))->assertSessionHas('error');

        $overReq->refresh();
        $this->assertSame(OutgoingRequest::STATUS_APPROVED, $overReq->status);

        // 5. Manajer menolak permintaan
        $this->actingAs($pengguna)->post(route('outgoing-requests.store'), [
            'requested_at' => now()->toDateString(),
            'item_id' => $item->id,
            'quantity' => 3,
            'purpose' => 'Permintaan uji tolak',
        ]);
        $rejectReq = OutgoingRequest::latest('id')->firstOrFail();
        $this->actingAs($manajer)->post(route('outgoing-requests.reject', $rejectReq))->assertRedirect();
        $this->assertSame(OutgoingRequest::STATUS_REJECTED, $rejectReq->fresh()->status);
    }

    public function test_stock_management_page_displays_safe_and_low_stock_statuses(): void
    {
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $this->actingAs($pengguna)
            ->get(route('stock.index', ['status' => 'low']))
            ->assertOk()
            ->assertSee('Manajemen Stok')
            ->assertSee('Barcode Scanner Wireless')
            ->assertSee('Menipis');

        $this->actingAs($pengguna)
            ->get(route('stock.index', ['status' => 'safe']))
            ->assertOk()
            ->assertSee('Aman');
    }

    public function test_stock_opname_calculates_difference_and_manager_approval_updates_stock_and_audit(): void
    {
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $item = Item::where('sku', 'KMS-003')->firstOrFail();
        $systemStock = (int) $item->stock;
        $physicalStock = $systemStock + 5;

        // Pengguna tidak boleh mengakses stock opname
        $this->actingAs($pengguna)->get(route('stock-opnames.index'))->assertForbidden();

        // Petugas gudang input stok fisik -> selisih dihitung otomatis (+5)
        $this->actingAs($gudang)
            ->post(route('stock-opnames.store'), [
                'opname_date' => now()->toDateString(),
                'item_id' => $item->id,
                'physical_stock' => $physicalStock,
                'notes' => 'Ditemukan 5 roll tambahan di rak atas.',
            ])
            ->assertRedirect(route('stock-opnames.index'));

        $opname = StockOpname::latest('id')->firstOrFail();
        $this->assertSame($systemStock, (int) $opname->system_stock);
        $this->assertSame($physicalStock, (int) $opname->physical_stock);
        $this->assertSame(5, (int) $opname->difference);
        $this->assertSame(StockOpname::STATUS_PENDING, $opname->status);

        // Petugas gudang tidak bisa menyetujui opname
        $this->actingAs($gudang)->post(route('stock-opnames.approve', $opname))->assertForbidden();

        // Manajer menyetujui penyesuaian -> stok item diperbarui & tercatat di audit_logs
        $this->actingAs($manajer)
            ->post(route('stock-opnames.approve', $opname), [
                'approval_notes' => 'Terverifikasi oleh manajer.',
            ])
            ->assertRedirect(route('stock-opnames.index'));

        $opname->refresh();
        $item->refresh();

        $this->assertSame(StockOpname::STATUS_APPROVED, $opname->status);
        $this->assertSame($physicalStock, (int) $item->stock);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'StockOpname',
            'auditable_id' => $opname->id,
            'action' => 'updated',
        ]);
        $this->assertDatabaseHas('inventory_transactions', [
            'item_id' => $item->id,
            'status' => 'Penyesuaian Opname',
            'quantity' => 5,
        ]);

        // Uji penolakan opname oleh manajer tidak mengubah stok
        $this->actingAs($gudang)->post(route('stock-opnames.store'), [
            'opname_date' => now()->toDateString(),
            'item_id' => $item->id,
            'physical_stock' => 1,
            'notes' => 'Salah hitung sementara',
        ]);
        $rejectedOpname = StockOpname::latest('id')->firstOrFail();
        $this->actingAs($manajer)->post(route('stock-opnames.reject', $rejectedOpname))->assertRedirect();

        $this->assertSame(StockOpname::STATUS_REJECTED, $rejectedOpname->fresh()->status);
        $this->assertSame($physicalStock, (int) $item->fresh()->stock);
    }
}

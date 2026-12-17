<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\Location;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Item::query()->exists()) {
            return;
        }

        $admin = User::where('email', 'admin@inventory.test')->first();
        $manajer = User::where('email', 'manajer@inventory.test')->first();
        $gudang = User::where('email', 'gudang@inventory.test')->first();
        $pengguna = User::where('email', 'pengguna@inventory.test')->first();

        $actors = array_values(array_filter([$gudang, $manajer, $admin, $pengguna]));

        $categories = Category::pluck('id', 'name');
        $units = Unit::pluck('id', 'abbreviation');
        $locations = Location::pluck('id', 'rack');

        $itemsData = [
            ['sku' => 'ELK-001', 'name' => 'Laptop Kerja Pro 14"', 'cat' => 'Elektronik', 'unit' => 'unit', 'rack' => 'Rak A-01', 'stock' => 42, 'min_stock' => 10],
            ['sku' => 'ELK-002', 'name' => 'Monitor LED 24" IPS', 'cat' => 'Elektronik', 'unit' => 'unit', 'rack' => 'Rak A-01', 'stock' => 28, 'min_stock' => 12],
            ['sku' => 'ELK-003', 'name' => 'Barcode Scanner Wireless', 'cat' => 'Perangkat Gudang', 'unit' => 'unit', 'rack' => 'Rak A-01', 'stock' => 6, 'min_stock' => 8],
            ['sku' => 'ATK-001', 'name' => 'Kertas HVS A4 80gsm', 'cat' => 'Alat Tulis', 'unit' => 'rim', 'rack' => 'Rak B-02', 'stock' => 185, 'min_stock' => 40],
            ['sku' => 'ATK-002', 'name' => 'Tinta Printer Hitam Original', 'cat' => 'Alat Tulis', 'unit' => 'botol', 'rack' => 'Rak B-02', 'stock' => 9, 'min_stock' => 15],
            ['sku' => 'KMS-001', 'name' => 'Kardus Packing Medium 40x30', 'cat' => 'Kemasan', 'unit' => 'pcs', 'rack' => 'Rak C-01', 'stock' => 420, 'min_stock' => 100],
            ['sku' => 'KMS-002', 'name' => 'Lakban Bening Heavy Duty', 'cat' => 'Kemasan', 'unit' => 'roll', 'rack' => 'Rak C-01', 'stock' => 18, 'min_stock' => 25],
            ['sku' => 'KMS-003', 'name' => 'Bubble Wrap 125cm x 50m', 'cat' => 'Kemasan', 'unit' => 'roll', 'rack' => 'Rak C-01', 'stock' => 34, 'min_stock' => 10],
            ['sku' => 'GDG-001', 'name' => 'Pallet Plastik Heavy Load', 'cat' => 'Perlengkapan Gudang', 'unit' => 'pcs', 'rack' => 'Rak D-03', 'stock' => 56, 'min_stock' => 15],
            ['sku' => 'GDG-002', 'name' => 'Label Thermal 100x150mm', 'cat' => 'Perlengkapan Gudang', 'unit' => 'roll', 'rack' => 'Rak D-03', 'stock' => 12, 'min_stock' => 15],
            ['sku' => 'FRN-001', 'name' => 'Kursi Ergonomis Kantor', 'cat' => 'Furnitur', 'unit' => 'unit', 'rack' => 'Rak E-01', 'stock' => 24, 'min_stock' => 6],
            ['sku' => 'K3L-001', 'name' => 'Rompi Safety Gudang Reflektif', 'cat' => 'Keselamatan Kerja', 'unit' => 'pcs', 'rack' => 'Rak E-01', 'stock' => 48, 'min_stock' => 20],
        ];

        $items = [];
        foreach ($itemsData as $data) {
            $items[] = Item::create([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'category_id' => $categories[$data['cat']] ?? null,
                'unit_id' => $units[$data['unit']] ?? null,
                'location_id' => $locations[$data['rack']] ?? null,
                'stock' => $data['stock'],
                'min_stock' => $data['min_stock'],
            ]);
        }

        $now = CarbonImmutable::now();
        $txCounter = 1001;

        $monthlySeries = [
            ['monthsAgo' => 11, 'in' => [45, 32], 'out' => [28, 22]],
            ['monthsAgo' => 10, 'in' => [52, 40], 'out' => [35, 29]],
            ['monthsAgo' => 9,  'in' => [48, 36], 'out' => [41, 25]],
            ['monthsAgo' => 8,  'in' => [65, 44], 'out' => [38, 34]],
            ['monthsAgo' => 7,  'in' => [58, 39], 'out' => [46, 31]],
            ['monthsAgo' => 6,  'in' => [72, 48], 'out' => [50, 39]],
            ['monthsAgo' => 5,  'in' => [64, 52], 'out' => [44, 37]],
            ['monthsAgo' => 4,  'in' => [80, 46], 'out' => [56, 42]],
            ['monthsAgo' => 3,  'in' => [75, 55], 'out' => [61, 44]],
            ['monthsAgo' => 2,  'in' => [88, 60], 'out' => [63, 49]],
            ['monthsAgo' => 1,  'in' => [92, 66], 'out' => [71, 52]],
        ];

        foreach ($monthlySeries as $idx => $entry) {
            $baseDate = $now->subMonths($entry['monthsAgo'])->startOfMonth()->addDays(8);
            foreach ($entry['in'] as $j => $qty) {
                $item = $items[($idx + $j) % count($items)];
                $actor = $actors[($idx + $j) % count($actors)];
                InventoryTransaction::create([
                    'item_id' => $item->id,
                    'user_id' => $actor->id,
                    'type' => 'in',
                    'quantity' => $qty,
                    'reference_code' => 'TRX-IN-' . ($txCounter++),
                    'status' => 'Selesai',
                    'notes' => 'Restok berkala dari pemasok utama',
                    'transacted_at' => $baseDate->addDays($j * 9)->setTime(10 + $j, 15),
                ]);
            }
            foreach ($entry['out'] as $j => $qty) {
                $item = $items[($idx + $j + 3) % count($items)];
                $actor = $actors[($idx + $j + 1) % count($actors)];
                InventoryTransaction::create([
                    'item_id' => $item->id,
                    'user_id' => $actor->id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'reference_code' => 'TRX-OUT-' . ($txCounter++),
                    'status' => 'Selesai',
                    'notes' => 'Distribusi ke unit operasional',
                    'transacted_at' => $baseDate->addDays($j * 10 + 3)->setTime(14 + $j, 30),
                ]);
            }
        }

        $recentDays = [
            ['daysAgo' => 13, 'type' => 'in',  'itemIdx' => 3, 'qty' => 60, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 11, 'type' => 'out', 'itemIdx' => 5, 'qty' => 45, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 9,  'type' => 'in',  'itemIdx' => 7, 'qty' => 24, 'actor' => $manajer, 'status' => 'Selesai'],
            ['daysAgo' => 6,  'type' => 'in',  'itemIdx' => 5, 'qty' => 120,'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 6,  'type' => 'out', 'itemIdx' => 6, 'qty' => 18, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 5,  'type' => 'in',  'itemIdx' => 0, 'qty' => 14, 'actor' => $manajer, 'status' => 'Selesai'],
            ['daysAgo' => 4,  'type' => 'out', 'itemIdx' => 3, 'qty' => 32, 'actor' => $pengguna,'status' => 'Selesai'],
            ['daysAgo' => 3,  'type' => 'in',  'itemIdx' => 8, 'qty' => 20, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 3,  'type' => 'out', 'itemIdx' => 9, 'qty' => 14, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 2,  'type' => 'in',  'itemIdx' => 1, 'qty' => 16, 'actor' => $admin,   'status' => 'Selesai'],
            ['daysAgo' => 2,  'type' => 'out', 'itemIdx' => 4, 'qty' => 9,  'actor' => $pengguna,'status' => 'Selesai'],
            ['daysAgo' => 1,  'type' => 'in',  'itemIdx' => 11,'qty' => 30, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 1,  'type' => 'out', 'itemIdx' => 2, 'qty' => 5,  'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 0,  'type' => 'in',  'itemIdx' => 3, 'qty' => 40, 'actor' => $gudang,  'status' => 'Selesai'],
            ['daysAgo' => 0,  'type' => 'out', 'itemIdx' => 5, 'qty' => 25, 'actor' => $manajer, 'status' => 'Diproses'],
        ];

        foreach ($recentDays as $i => $row) {
            $item = $items[$row['itemIdx']];
            $actor = $row['actor'] ?? $actors[0];
            $prefix = $row['type'] === 'in' ? 'TRX-IN-' : 'TRX-OUT-';

            InventoryTransaction::create([
                'item_id' => $item->id,
                'user_id' => $actor->id,
                'type' => $row['type'],
                'quantity' => $row['qty'],
                'reference_code' => $prefix . ($txCounter++),
                'status' => $row['status'],
                'notes' => $row['type'] === 'in'
                    ? 'Penerimaan barang ke gudang utama'
                    : 'Pengeluaran barang untuk kebutuhan divisi',
                'transacted_at' => $now->subDays($row['daysAgo'])->setTime(9 + ($i % 7), 10 + ($i * 4) % 45),
            ]);
        }

        $activities = [
            [
                'user_id' => $manajer?->id,
                'activity_type' => 'keluar',
                'title' => 'Pengiriman Kardus Packing Medium 40x30',
                'description' => 'Permintaan pengepakan divisi logistik & distribusi',
                'quantity_badge' => '-25 pcs',
                'status' => 'Diproses',
                'occurred_at' => $now->subMinutes(22),
            ],
            [
                'user_id' => $gudang?->id,
                'activity_type' => 'masuk',
                'title' => 'Penerimaan Kertas HVS A4 80gsm',
                'description' => 'Barang masuk dari CV Paperindo Jaya Abadi (PO-2026-089)',
                'quantity_badge' => '+40 rim',
                'status' => 'Selesai',
                'occurred_at' => $now->subHours(2),
            ],
            [
                'user_id' => $gudang?->id,
                'activity_type' => 'stok_minimum',
                'title' => 'Peringatan Stok Minimum: Barcode Scanner Wireless',
                'description' => 'Sisa stok 6 unit di bawah batas minimum 8 unit',
                'quantity_badge' => '6 / 8 unit',
                'status' => 'Peringatan',
                'occurred_at' => $now->subHours(5),
            ],
            [
                'user_id' => $pengguna?->id,
                'activity_type' => 'keluar',
                'title' => 'Pengambilan Tinta Printer Hitam Original',
                'description' => 'Pengeluaran stok untuk kebutuhan cetak administrasi',
                'quantity_badge' => '-9 botol',
                'status' => 'Selesai',
                'occurred_at' => $now->subDay()->setTime(15, 40),
            ],
            [
                'user_id' => $admin?->id,
                'activity_type' => 'masuk',
                'title' => 'Penerimaan Monitor LED 24" IPS',
                'description' => 'Penambahan aset perangkat kerja ruang operasional',
                'quantity_badge' => '+16 unit',
                'status' => 'Selesai',
                'occurred_at' => $now->subDays(2)->setTime(11, 20),
            ],
            [
                'user_id' => $gudang?->id,
                'activity_type' => 'stok_minimum',
                'title' => 'Peringatan Stok Minimum: Lakban Bening Heavy Duty',
                'description' => 'Sisa stok 18 roll di bawah batas minimum 25 roll',
                'quantity_badge' => '18 / 25 roll',
                'status' => 'Peringatan',
                'occurred_at' => $now->subDays(2)->setTime(9, 10),
            ],
            [
                'user_id' => $manajer?->id,
                'activity_type' => 'autentikasi',
                'title' => 'Audit Ringkasan Stok Bulanan',
                'description' => 'Verifikasi laporan persediaan oleh Manajer Operasional',
                'quantity_badge' => 'Terverifikasi',
                'status' => 'Berhasil',
                'occurred_at' => $now->subDays(3)->setTime(16, 5),
            ],
        ];

        foreach ($activities as $activity) {
            ActivityLog::create($activity);
        }
    }
}

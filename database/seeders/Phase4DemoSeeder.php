<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\InventoryNotification;
use App\Models\Item;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;

class Phase4DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SystemSetting::DEFAULTS as $key => $value) {
            SystemSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        if (! InventoryNotification::query()->exists()) {
            $lowItems = Item::with('unit')->lowStock()->get();
            foreach ($lowItems as $item) {
                NotificationService::notifyLowStockIfNeeded($item);
            }

            NotificationService::notifyRoles(
                [User::ROLE_ADMIN, User::ROLE_MANAJER, User::ROLE_PETUGAS_GUDANG],
                InventoryNotification::TYPE_TRANSACTION_IN,
                'Transaksi Barang Masuk Tercatat',
                'Penerimaan Kertas HVS A4 80gsm (+40 rim) dari CV Paperindo Jaya Abadi telah masuk ke stok.',
                route('incoming-transactions.index')
            );

            $pengguna = User::where('email', 'pengguna@inventory.test')->first();
            if ($pengguna) {
                NotificationService::notifyUser(
                    $pengguna->id,
                    InventoryNotification::TYPE_OUTGOING_REQUEST,
                    'Permintaan Barang Keluar Disetujui',
                    'Permintaan REQ-OUT-2026002 telah disetujui Manajer dan siap diproses gudang.',
                    route('outgoing-requests.index')
                );
            }
        }

        if (! AuditLog::query()->exists()) {
            $admin = User::where('email', 'admin@inventory.test')->first();
            $manajer = User::where('email', 'manajer@inventory.test')->first();
            $gudang = User::where('email', 'gudang@inventory.test')->first();

            if ($admin) {
                AuditLog::create([
                    'user_id' => $admin->id,
                    'action' => 'login',
                    'auditable_type' => 'User',
                    'auditable_id' => $admin->id,
                    'description' => "Login berhasil: {$admin->name} ({$admin->roleLabel()})",
                    'new_values' => ['email' => $admin->email, 'role' => $admin->role],
                    'ip_address' => '127.0.0.1',
                ]);
            }

            if ($manajer) {
                AuditLog::create([
                    'user_id' => $manajer->id,
                    'action' => 'updated',
                    'auditable_type' => 'OutgoingRequest',
                    'auditable_id' => 2,
                    'description' => 'Menyetujui permintaan barang keluar REQ-OUT-2026002',
                    'old_values' => ['status' => 'pending'],
                    'new_values' => ['status' => 'approved'],
                    'ip_address' => '127.0.0.1',
                ]);
            }

            if ($gudang) {
                AuditLog::create([
                    'user_id' => $gudang->id,
                    'action' => 'created',
                    'auditable_type' => 'StockOpname',
                    'auditable_id' => 1,
                    'description' => 'Mencatat stock opname OPN-2026001 untuk Kardus Packing Medium 40x30',
                    'new_values' => ['difference' => -4, 'status' => 'pending'],
                    'ip_address' => '127.0.0.1',
                ]);
            }
        }
    }
}

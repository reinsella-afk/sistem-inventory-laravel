<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InventoryNotification;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4ReportsSettingsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_reports_module_supports_all_types_export_print_and_role_restrictions(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $this->actingAs($gudang)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('reports.index'))->assertForbidden();

        foreach (['incoming', 'outgoing', 'stock', 'opname'] as $type) {
            $this->actingAs($manajer)
                ->get(route('reports.index', [
                    'type' => $type,
                    'date_from' => now()->subMonth()->toDateString(),
                    'date_to' => now()->toDateString(),
                ]))
                ->assertOk()
                ->assertSee('Rincian Data Laporan');
        }

        $this->actingAs($admin)
            ->get(route('reports.export-excel', ['type' => 'stock']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($manajer)
            ->get(route('reports.print', ['type' => 'incoming']))
            ->assertOk()
            ->assertSee('Laporan Barang Masuk');
    }

    public function test_notifications_can_be_viewed_and_marked_as_read_per_user(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $adminNotif = InventoryNotification::where('user_id', $admin->id)
            ->where('is_read', false)
            ->firstOrFail();

        // Pengguna tidak boleh menandai notifikasi milik Admin
        $this->actingAs($pengguna)
            ->post(route('notifications.read', $adminNotif))
            ->assertForbidden();

        // Admin menandai satu notifikasi dibaca
        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($adminNotif->title);

        $this->actingAs($admin)
            ->post(route('notifications.read', $adminNotif))
            ->assertRedirect();

        $this->assertTrue($adminNotif->fresh()->is_read);

        // Admin menandai semua notifikasi dibaca
        $this->actingAs($admin)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(
            0,
            InventoryNotification::where('user_id', $admin->id)->where('is_read', false)->count()
        );
    }

    public function test_system_settings_update_and_database_backup_are_restricted_to_admin(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();

        $this->actingAs($manajer)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($manajer)->put(route('settings.update'), [])->assertForbidden();
        $this->actingAs($manajer)->post(route('settings.backup'))->assertForbidden();

        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'org_name' => 'BloomStock Nusantara',
                'org_email' => 'ops@bloomstock.id',
                'org_phone' => '021-7778899',
                'org_address' => 'Jl. Asia Afrika No. 88',
                'default_min_stock' => 15,
                'timezone' => 'Asia/Makassar',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('BloomStock Nusantara', SystemSetting::getValue('org_name'));
        $this->assertSame('15', SystemSetting::getValue('default_min_stock'));
        $this->assertSame('Asia/Makassar', SystemSetting::getValue('timezone'));

        // Halaman tambah barang menggunakan default_min_stock terbaru
        $this->actingAs($admin)
            ->get(route('items.create'))
            ->assertOk()
            ->assertSee('value="15"', false);

        // Unduh backup database (pada test env SQLite :memory:, menghasilkan snapshot JSON)
        $this->actingAs($admin)
            ->post(route('settings.backup'))
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup',
            'user_id' => $admin->id,
        ]);
    }

    public function test_audit_log_is_read_only_for_admin_and_manager_with_filters(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        // Petugas Gudang & Pengguna tidak boleh melihat Audit Log
        $this->actingAs($gudang)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('audit-logs.index'))->assertForbidden();

        // Logout agar tidak terkena middleware guest saat menguji login
        $this->post(route('logout'));

        // Login mencatat audit log dengan action = 'login'
        $this->post(route('login.attempt'), [
            'email' => $manajer->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $manajer->id,
            'action' => 'login',
        ]);

        // Filter berdasarkan pengguna, aksi, dan tanggal
        $this->actingAs($admin)
            ->get(route('audit-logs.index', [
                'user_id' => $manajer->id,
                'action' => 'login',
                'date_from' => now()->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Jejak Audit Aktivitas')
            ->assertSee('Login berhasil: Nadia Kusuma');
    }
}

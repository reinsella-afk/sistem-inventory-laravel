<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_management_is_restricted_to_admin_and_logs_audit_entries(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $this->actingAs($manajer)->get(route('users.index'))->assertForbidden();
        $this->actingAs($gudang)->get(route('users.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('users.index'))->assertForbidden();

        // Search & filter
        $this->actingAs($admin)
            ->get(route('users.index', ['q' => 'Nadia', 'role' => 'manajer', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Nadia Kusuma')
            ->assertDontSee('Bagas Wijaya');

        // Validation failure
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => '',
                'email' => 'admin@inventory.test',
                'role' => 'invalid_role',
                'is_active' => '1',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        // Create
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Staff Baru',
                'email' => 'staff.baru@inventory.test',
                'role' => User::ROLE_PETUGAS_GUDANG,
                'department' => 'Gudang Barat',
                'is_active' => '1',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::where('email', 'staff.baru@inventory.test')->firstOrFail();
        $createLog = AuditLog::where('auditable_type', 'User')
            ->where('auditable_id', $created->id)
            ->where('action', 'created')
            ->first();
        $this->assertNotNull($createLog);
        $this->assertArrayNotHasKey('password', $createLog->new_values ?? []);

        // Update
        $this->actingAs($admin)
            ->put(route('users.update', $created), [
                'name' => 'Staff Baru Updated',
                'email' => 'staff.baru@inventory.test',
                'role' => User::ROLE_MANAJER,
                'department' => 'Operasional',
                'is_active' => '0',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'User',
            'auditable_id' => $created->id,
            'action' => 'updated',
        ]);

        // Admin cannot delete self
        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Delete created user
        $this->actingAs($admin)
            ->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'User',
            'auditable_id' => $created->id,
            'action' => 'deleted',
        ]);
    }

    public function test_items_crud_stock_card_search_filter_and_role_permissions(): void
    {
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        $category = Category::firstOrFail();
        $unit = Unit::firstOrFail();
        $location = Location::firstOrFail();

        // Pengguna can read catalog and stock card, but cannot mutate
        $this->actingAs($pengguna)->get(route('items.index'))->assertOk();
        $firstItem = Item::firstOrFail();
        $this->actingAs($pengguna)->get(route('items.stock-card', $firstItem))->assertOk();
        $this->actingAs($pengguna)->get(route('items.create'))->assertForbidden();
        $this->actingAs($pengguna)->post(route('items.store'), [])->assertForbidden();

        // Search & low stock filter
        $this->actingAs($gudang)
            ->get(route('items.index', ['stock_status' => 'low']))
            ->assertOk()
            ->assertSee('Barcode Scanner Wireless');

        // Create item
        $this->actingAs($gudang)
            ->post(route('items.store'), [
                'sku' => 'TST-900',
                'name' => 'Timbangan Digital 50kg',
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'location_id' => $location->id,
                'stock' => 15,
                'min_stock' => 5,
            ])
            ->assertRedirect(route('items.index'));

        $item = Item::where('sku', 'TST-900')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'Item',
            'auditable_id' => $item->id,
            'action' => 'created',
        ]);

        // Update item
        $this->actingAs($gudang)
            ->put(route('items.update', $item), [
                'sku' => 'TST-900',
                'name' => 'Timbangan Digital 100kg',
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'location_id' => $location->id,
                'stock' => 20,
                'min_stock' => 5,
            ])
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('items', ['id' => $item->id, 'name' => 'Timbangan Digital 100kg', 'stock' => 20]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'Item',
            'auditable_id' => $item->id,
            'action' => 'updated',
        ]);

        // Stock card view with filter
        $this->actingAs($gudang)
            ->get(route('items.stock-card', ['item' => $firstItem, 'type' => 'in']))
            ->assertOk()
            ->assertSee('Riwayat Kartu Stok')
            ->assertSee($firstItem->sku);

        // Delete item
        $this->actingAs($gudang)
            ->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'Item',
            'auditable_id' => $item->id,
            'action' => 'deleted',
        ]);
    }

    public function test_categories_units_suppliers_and_locations_crud_and_audit_logs(): void
    {
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        // Pengguna cannot access master setup modules
        $this->actingAs($pengguna)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('units.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('locations.index'))->assertForbidden();

        // Categories CRUD + delete protection
        $usedCategory = Category::has('items')->firstOrFail();
        $this->actingAs($manajer)
            ->delete(route('categories.destroy', $usedCategory))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $usedCategory->id]);

        $this->actingAs($manajer)->post(route('categories.store'), [
            'code' => 'CAT-NEW',
            'name' => 'Kategori Uji',
            'description' => 'Keterangan uji',
        ])->assertRedirect(route('categories.index'));
        $cat = Category::where('code', 'CAT-NEW')->firstOrFail();
        $this->actingAs($manajer)->put(route('categories.update', $cat), [
            'code' => 'CAT-NEW',
            'name' => 'Kategori Uji Revisi',
            'description' => 'Revisi',
        ])->assertRedirect(route('categories.index'));
        $this->actingAs($manajer)->delete(route('categories.destroy', $cat))->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Category', 'auditable_id' => $cat->id, 'action' => 'deleted']);

        // Units CRUD
        $this->actingAs($manajer)->post(route('units.store'), [
            'name' => 'Lusin',
            'abbreviation' => 'lsn',
        ])->assertRedirect(route('units.index'));
        $unit = Unit::where('abbreviation', 'lsn')->firstOrFail();
        $this->actingAs($manajer)->put(route('units.update', $unit), [
            'name' => 'Lusin Baru',
            'abbreviation' => 'lsn',
        ])->assertRedirect(route('units.index'));
        $this->actingAs($manajer)->delete(route('units.destroy', $unit))->assertRedirect(route('units.index'));
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Unit', 'auditable_id' => $unit->id, 'action' => 'deleted']);

        // Suppliers CRUD
        $this->actingAs($manajer)->post(route('suppliers.store'), [
            'name' => 'PT Pemasok Uji',
            'phone' => '021-9988776',
            'email' => 'uji@pemasok.test',
            'address' => 'Jl. Merdeka No. 1',
        ])->assertRedirect(route('suppliers.index'));
        $supplier = Supplier::where('name', 'PT Pemasok Uji')->firstOrFail();
        $this->actingAs($manajer)->put(route('suppliers.update', $supplier), [
            'name' => 'PT Pemasok Uji Updated',
            'phone' => '021-9988777',
            'email' => 'uji@pemasok.test',
            'address' => 'Jl. Merdeka No. 2',
        ])->assertRedirect(route('suppliers.index'));
        $this->actingAs($manajer)->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Supplier', 'auditable_id' => $supplier->id, 'action' => 'deleted']);

        // Locations CRUD
        $this->actingAs($manajer)->post(route('locations.store'), [
            'warehouse' => 'Gudang Uji',
            'rack' => 'Rak Z-99',
            'location_name' => 'Zona Tes',
            'capacity' => 250,
        ])->assertRedirect(route('locations.index'));
        $location = Location::where('rack', 'Rak Z-99')->firstOrFail();
        $this->actingAs($manajer)->put(route('locations.update', $location), [
            'warehouse' => 'Gudang Uji',
            'rack' => 'Rak Z-99',
            'location_name' => 'Zona Tes Baru',
            'capacity' => 300,
        ])->assertRedirect(route('locations.index'));
        $this->actingAs($manajer)->delete(route('locations.destroy', $location))->assertRedirect(route('locations.index'));
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Location', 'auditable_id' => $location->id, 'action' => 'deleted']);
    }
}

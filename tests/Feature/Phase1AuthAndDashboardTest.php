<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class Phase1AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_root_and_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_and_forgot_password_pages_render_properly(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat Datang Kembali')
            ->assertSee('Lupa kata sandi?');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi?');
    }

    public function test_all_four_seeded_roles_can_login_and_view_dashboard(): void
    {
        $accounts = [
            ['email' => 'admin@inventory.test', 'role' => User::ROLE_ADMIN, 'label' => 'Admin'],
            ['email' => 'manajer@inventory.test', 'role' => User::ROLE_MANAJER, 'label' => 'Manajer'],
            ['email' => 'gudang@inventory.test', 'role' => User::ROLE_PETUGAS_GUDANG, 'label' => 'Petugas Gudang'],
            ['email' => 'pengguna@inventory.test', 'role' => User::ROLE_PENGGUNA, 'label' => 'Pengguna'],
        ];

        foreach ($accounts as $account) {
            $response = $this->post(route('login.attempt'), [
                'email' => $account['email'],
                'password' => 'Password123!',
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticated();

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Total Barang')
                ->assertSee('Barang Masuk')
                ->assertSee('Barang Keluar')
                ->assertSee('Stok Minimum')
                ->assertSee('Grafik Transaksi per Periode')
                ->assertSee('Aktivitas Terbaru')
                ->assertSee('Konfirmasi Keluar')
                ->assertSee($account['label']);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }

        $this->assertDatabaseHas('activity_logs', [
            'activity_type' => 'autentikasi',
            'title' => 'Login ke Sistem Inventory',
        ]);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $this->post(route('login.attempt'), [
            'email' => 'admin@inventory.test',
            'password' => 'WrongPassword!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_access_dashboard(): void
    {
        $user = User::where('email', 'pengguna@inventory.test')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_forgot_and_reset_password_flow_updates_password(): void
    {
        $user = User::where('email', 'manajer@inventory.test')->firstOrFail();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur Ulang Kata Sandi');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }

    public function test_dashboard_chart_data_returns_expected_period_buckets(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('dashboard.chart-data', ['period' => '7d']))
            ->assertOk()
            ->assertJsonCount(7, 'labels')
            ->assertJsonStructure(['period', 'labels', 'incoming', 'outgoing', 'totalIn', 'totalOut']);

        $this->actingAs($admin)
            ->getJson(route('dashboard.chart-data', ['period' => '12m']))
            ->assertOk()
            ->assertJsonCount(12, 'labels');
    }

    public function test_role_based_access_restrictions_are_enforced(): void
    {
        $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
        $manajer = User::where('email', 'manajer@inventory.test')->firstOrFail();
        $gudang = User::where('email', 'gudang@inventory.test')->firstOrFail();
        $pengguna = User::where('email', 'pengguna@inventory.test')->firstOrFail();

        // Export summary: only Admin & Manajer
        $this->actingAs($admin)->get(route('dashboard.export'))->assertOk();
        $this->actingAs($manajer)->get(route('dashboard.export'))->assertOk();
        $this->actingAs($gudang)->get(route('dashboard.export'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('dashboard.export'))->assertForbidden();

        // Low stock alerts: Admin, Manajer, Petugas Gudang (Pengguna forbidden)
        $this->actingAs($admin)->getJson(route('dashboard.low-stock'))->assertOk();
        $this->actingAs($manajer)->getJson(route('dashboard.low-stock'))->assertOk();
        $this->actingAs($gudang)->getJson(route('dashboard.low-stock'))->assertOk();
        $this->actingAs($pengguna)->getJson(route('dashboard.low-stock'))->assertForbidden();
    }
}

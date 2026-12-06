<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Penduduk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SingleLoginMultiRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_is_unified_without_role_tabs_or_labels(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('NIK / Email')
            ->assertSee('PIN / Kata Sandi')
            ->assertDontSee('data-role-tab')
            ->assertDontSee('Kepala Desa')
            ->assertDontSee('Staf Desa')
            ->assertDontSee('Database Admin');
    }

    public function test_1_admin_authenticates_exclusively_from_admin_database(): void
    {
        $this->assertDatabaseHas('admins', [
            'email' => 'admin@desa.com',
            'role'  => 'admin',
        ], 'mysql_admin');

        $this->assertDatabaseMissing('users', ['role' => 'admin']);

        $this->post(route('login.post'), [
            'identifier' => 'admin@desa.com',
            'secret'     => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
        $this->assertGuest('web');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Administrator');

        $this->get(route('login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_2_staf_desa_authenticates_from_main_database(): void
    {
        $this->post(route('login.post'), [
            'identifier' => 'stafdesa@desa.com',
            'secret'     => 'password123',
        ])->assertRedirect(route('staf.dashboard'));

        $this->assertAuthenticated('web');
        $this->assertGuest('admin');
        $this->get(route('staf.dashboard'))->assertOk()->assertSee('Staf Desa Karombo');
        $this->get(route('login'))->assertRedirect(route('staf.dashboard'));
    }

    public function test_3_kepala_desa_authenticates_from_main_database(): void
    {
        $this->post(route('login.post'), [
            'identifier' => 'kades@desa.com',
            'secret'     => 'password123',
        ])->assertRedirect(route('kades.dashboard'));

        $this->assertAuthenticated('web');
        $this->assertGuest('admin');
        $this->get(route('kades.dashboard'))->assertOk()->assertSee('Kepala Desa Karombo');
        $this->get(route('login'))->assertRedirect(route('kades.dashboard'));
    }

    public function test_4_and_11_warga_login_via_nik_pin_and_create_pin_flow_works(): void
    {
        Penduduk::create([
            'no_nik'       => '5201099988770001',
            'nama'         => 'Warga Uji Single Login',
            'tempat_lahir' => 'Dompu',
            'tgl_lahir'    => '1993-03-15',
            'status_warga' => 'Aktif',
        ]);

        // Buat PIN (aliran existing tetap berjalan)
        $this->post(route('pin.verify-identity.post'), [
            'nik'           => '5201099988770001',
            'tanggal_lahir' => '1993-03-15',
        ])->assertRedirect(route('pin.create'));

        $this->post(route('pin.save'), [
            'pin'              => '739204',
            'pin_confirmation' => '739204',
        ])->assertRedirect(route('login.masyarakat'));

        // Login 1 pintu via NIK 16 digit + PIN 6 digit
        $this->post(route('login.post'), [
            'identifier' => '5201099988770001',
            'secret'     => '739204',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated('web');
        $this->assertGuest('admin');
        $this->get(route('dashboard'))->assertOk()->assertSee('Warga Uji Single Login');
        $this->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_5_admin_cannot_login_using_main_database_credentials(): void
    {
        User::create([
            'name'     => 'Fake Admin In Main DB',
            'email'    => 'fakeadmin@desa.com',
            'password' => Hash::make('rahasia123'),
            'role'     => 'admin',
        ]);

        $this->post(route('login.post'), [
            'identifier' => 'fakeadmin@desa.com',
            'secret'     => 'rahasia123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest('admin');
        $this->assertGuest('web');
    }

    public function test_6_warga_cannot_login_using_email_and_password(): void
    {
        User::create([
            'name'     => 'Warga Uji Email',
            'email'    => '5201099988770099@desa.com',
            'password' => Hash::make('rahasia123'),
            'role'     => 'masyarakat',
        ]);

        $this->post(route('login.post'), [
            'identifier' => '5201099988770099@desa.com',
            'secret'     => 'rahasia123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest('admin');
        $this->assertGuest('web');
    }

    public function test_7_and_8_cross_role_access_isolation_and_logout_behavior(): void
    {
        // Guest langsung ke dashboard masing-masing role diarahkan ke /login netral
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('staf.dashboard'))->assertRedirect(route('login'));
        $this->get(route('kades.dashboard'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // Admin tidak bisa masuk ke Staf Desa, Kades, maupun Warga
        $admin = AdminUser::where('email', 'admin@desa.com')->firstOrFail();
        $this->actingAs($admin, 'admin')->get(route('staf.dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin, 'admin')->get(route('kades.dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin, 'admin')->get(route('pengajuan.index'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin, 'admin')->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));

        // Logout Admin membersihkan guard admin
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest('admin');
        $this->assertGuest('web');

        // Staf Desa tidak bisa masuk ke Admin atau Kades
        $staf = User::where('email', 'stafdesa@desa.com')->firstOrFail();
        $this->actingAs($staf, 'web')->get(route('admin.dashboard'))->assertRedirect(route('staf.dashboard'));
        $this->actingAs($staf, 'web')->get(route('kades.dashboard'))->assertRedirect(route('staf.dashboard'));
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest('web');

        // Kades tidak bisa masuk ke Admin atau Staf Desa
        $kades = User::where('email', 'kades@desa.com')->firstOrFail();
        $this->actingAs($kades, 'web')->get(route('admin.dashboard'))->assertRedirect(route('kades.dashboard'));
        $this->actingAs($kades, 'web')->get(route('staf.dashboard'))->assertRedirect(route('kades.dashboard'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_valid_sso_login_authenticates_tenant_directly_into_admin_dashboard(): void
    {
        $secret = (string) config('services.tenant_sso.secret');
        $token = '2|Xp81B_tenant_token';
        $email = 'desa.sukamaju@gmail.com';
        $name = 'Asep Supriatna';
        $tenant = 'sukamaju';
        $ts = (string) now()->timestamp;

        $sig = hash_hmac('sha256', implode('|', [$token, $email, $name, $tenant, $ts]), $secret);

        $response = $this->get(route('sso.login', [
            'token'    => $token,
            'email'    => $email,
            'name'     => $name,
            'tenant'   => $tenant,
            'remember' => '1',
            'ts'       => $ts,
            'sig'      => $sig,
        ]));

        $response->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticated('admin');

        $admin = AdminUser::where('email', $email)->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertSame($name, $admin->name);
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $this->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee($name);
    }

    public function test_invalid_signature_or_expired_timestamp_is_rejected(): void
    {
        $secret = (string) config('services.tenant_sso.secret');
        $token = '2|Xp81B_tenant_token';
        $email = 'desa.sukamaju@gmail.com';
        $name = 'Asep Supriatna';
        $tenant = 'sukamaju';

        // Tampered signature
        $freshTs = (string) now()->timestamp;
        $this->get(route('sso.login', [
            'token'  => $token,
            'email'  => $email,
            'name'   => $name,
            'tenant' => $tenant,
            'ts'     => $freshTs,
            'sig'    => str_repeat('a', 64),
        ]))->assertRedirect(route('login'));
        $this->assertGuest();

        // Expired timestamp (> 5 minutes ago)
        $expiredTs = (string) (now()->timestamp - 600);
        $expiredSig = hash_hmac('sha256', implode('|', [$token, $email, $name, $tenant, $expiredTs]), $secret);
        $this->get(route('sso.login', [
            'token'  => $token,
            'email'  => $email,
            'name'   => $name,
            'tenant' => $tenant,
            'ts'     => $expiredTs,
            'sig'    => $expiredSig,
        ]))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sso_login_ignores_portal_intended_url_and_also_works_via_root_query(): void
    {
        $secret = (string) config('services.tenant_sso.secret');
        $token = '3|TokenTest';
        $email = 'tenant.baru@desa.id';
        $name = 'Admin Baru';
        $tenant = 'karombo';
        $ts = (string) now()->timestamp;
        $sig = hash_hmac('sha256', implode('|', [$token, $email, $name, $tenant, $ts]), $secret);

        // Even if url.intended in session points to portal '/', /sso-login goes straight to /admin/dashboard
        $this->withSession(['url.intended' => '/'])
            ->get(route('sso.login', compact('token', 'email', 'name', 'tenant', 'ts', 'sig')))
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticated('admin');
        auth('admin')->logout();

        // Even if external portal sent query params to root '/', it logs straight into /admin/dashboard
        $this->get(route('portal', compact('token', 'email', 'name', 'tenant', 'ts', 'sig')))
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticated('admin');
    }
}

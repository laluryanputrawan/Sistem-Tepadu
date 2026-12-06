<?php

namespace Tests;

use App\Models\AdminUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Koneksi database yang dibungkus transaksi & direstorasi oleh RefreshDatabase.
     *
     * @var array<int, string>
     */
    protected $connectionsToTransact = [
        'sqlite',
        'mysql_admin',
    ];

    /**
     * Simulasikan isolasi guard seperti login asli serta kembalikan default guard sesuai tipe model.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $guard ??= ($user instanceof AdminUser ? 'admin' : 'web');

        $this->app['auth']->guard('web')->logout();
        $this->app['auth']->guard('admin')->logout();
        $this->app['auth']->shouldUse($guard);

        return parent::actingAs($user, $guard);
    }
}

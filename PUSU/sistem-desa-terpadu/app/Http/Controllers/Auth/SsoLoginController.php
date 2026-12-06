<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SsoLoginController extends Controller
{
    /**
     * Terima handoff SSO terverifikasi dari portal PESE saat tenant berhasil login,
     * lalu langsung masuk ke Dashboard sesuai role dalam status sudah login.
     */
    public function login(Request $request): RedirectResponse
    {
        $token = trim((string) $request->query('token', ''));
        $email = trim((string) $request->query('email', ''));
        $name = trim((string) $request->query('name', ''));
        $tenant = trim((string) $request->query('tenant', ''));
        $ts = (string) $request->query('ts', '');
        $sig = strtolower(trim((string) $request->query('sig', '')));
        $remember = $request->query('remember') === '1';

        $secret = (string) config('services.tenant_sso.secret', '');

        if ($token === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !ctype_digit($ts) || $sig === '' || $secret === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Parameter autentikasi SSO tidak valid. Silakan login secara manual.',
            ]);
        }

        // Batasi masa berlaku signature maksimal 5 menit (300 detik)
        if (abs(now()->timestamp - (int) $ts) > 300) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi pengalihan SSO telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $payloadToSign = implode('|', [$token, $email, $name, $tenant, $ts]);
        $expectedSig = hash_hmac('sha256', $payloadToSign, $secret);

        if (!hash_equals($expectedSig, $sig)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Tanda tangan autentikasi SSO tidak valid.',
            ]);
        }

        // Jika email terdaftar sebagai Staf Desa atau Kepala Desa di database utama, login lewat guard web.
        $staffUser = User::where('email', $email)
            ->whereIn('role', ['staf_desa', 'kepala_desa'])
            ->first();

        if ($staffUser) {
            if ($name !== '' && $staffUser->name !== $name) {
                $staffUser->update(['name' => $name]);
            }

            if (Auth::guard('admin')->check()) {
                Auth::guard('admin')->logout();
            }

            Auth::guard('web')->login($staffUser, $remember);
            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            return $staffUser->role === 'kepala_desa'
                ? redirect(route('kades.dashboard', absolute: false))
                : redirect(route('staf.dashboard', absolute: false));
        }

        // Selain itu, autentikasi Admin hanya ke Database Admin terpisah (mysql_admin).
        $admin = AdminUser::firstOrCreate(
            ['email' => $email],
            [
                'name'     => $name !== '' ? $name : 'Administrator Desa',
                'password' => Hash::make(Str::random(32)),
                'role'     => 'admin',
            ]
        );

        if ($name !== '' && $admin->name !== $name) {
            $admin->update(['name' => $name]);
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        Auth::guard('admin')->login($admin, $remember);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect(route('admin.dashboard', absolute: false));
    }
}

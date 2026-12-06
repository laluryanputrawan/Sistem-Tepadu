<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private MasyarakatLoginController $masyarakatLoginController,
    ) {
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAlreadyAuthenticated()) {
            return $redirect;
        }

        return view('auth.login');
    }

    /**
     * Autentikasi 1 pintu otomatis:
     * - 16 digit angka (atau field nik+pin) -> jalur Warga (Penduduk di Database Utama)
     * - Alamat email -> cek Database Admin (mysql_admin) terlebih dahulu, lalu Database Utama (staf_desa / kepala_desa)
     */
    public function store(Request $request): RedirectResponse
    {
        $identifier = trim((string) ($request->input('identifier') ?? $request->input('nik') ?? $request->input('email') ?? ''));
        $secret = (string) ($request->input('secret') ?? $request->input('pin') ?? $request->input('password') ?? '');

        if ($identifier === '' || $secret === '') {
            throw ValidationException::withMessages([
                'identifier' => 'NIK / Email dan PIN / Kata Sandi wajib diisi.',
            ]);
        }

        // Jalur 1: NIK 16 digit -> hanya Warga dengan PIN 6 digit di Database Utama
        if (preg_match('/^\d{16}$/', $identifier)) {
            $request->merge([
                'nik'        => $identifier,
                'pin'        => $secret,
                'identifier' => $identifier,
            ]);

            return $this->masyarakatLoginController->attemptWargaLogin($request);
        }

        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'identifier' => 'Masukkan 16 digit NIK atau alamat email yang valid.',
            ])->withInput(['identifier' => $identifier]);
        }

        $email = Str::lower($identifier);
        $throttleKey = Str::transliterate('unified|' . $email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Jalur 2: Cek Database Admin (mysql_admin) terlebih dahulu.
        $admin = AdminUser::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($admin) {
            if ($admin->role !== 'admin' || !Hash::check($secret, $admin->password)) {
                RateLimiter::hit($throttleKey);
                return back()->withErrors([
                    'identifier' => 'Email atau kata sandi tidak sesuai.',
                ])->withInput(['identifier' => $email]);
            }

            RateLimiter::clear($throttleKey);

            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
            }

            Auth::guard('admin')->login($admin, $request->boolean('remember'));
            $request->session()->regenerate();

            return $this->redirectToIntendedOrDefault($request, route('admin.dashboard', [], false));
        }

        // Jalur 3: Cek Database Utama (hanya role staf_desa atau kepala_desa; role admin/masyarakat ditolak).
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user || !in_array($user->role, ['staf_desa', 'kepala_desa'], true) || !Hash::check($secret, $user->password)) {
            RateLimiter::hit($throttleKey);
            return back()->withErrors([
                'identifier' => 'NIK / Email atau PIN / Kata Sandi tidak sesuai.',
            ])->withInput(['identifier' => $email]);
        }

        RateLimiter::clear($throttleKey);

        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $defaultRoute = $user->role === 'kepala_desa'
            ? route('kades.dashboard', [], false)
            : route('staf.dashboard', [], false);

        return $this->redirectToIntendedOrDefault($request, $defaultRoute);
    }

    private function redirectToIntendedOrDefault(Request $request, string $defaultRoute): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');
        if ($intended) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '/';
            if ($path !== '/' && !str_starts_with($path, '/login') && $path !== '/petugas') {
                return redirect()->to($intended);
            }
        }

        return redirect()->to($defaultRoute);
    }

    private function redirectIfAlreadyAuthenticated(): ?RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('web')->check()) {
            return match (Auth::guard('web')->user()?->role) {
                'staf_desa'   => redirect()->route('staf.dashboard'),
                'kepala_desa' => redirect()->route('kades.dashboard'),
                default       => redirect()->route('dashboard'),
            };
        }

        return null;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

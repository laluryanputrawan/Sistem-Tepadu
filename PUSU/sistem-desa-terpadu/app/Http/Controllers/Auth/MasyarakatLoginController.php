<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MasyarakatLoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function showLoginForm(): RedirectResponse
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

        return redirect()->route('login');
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->attemptWargaLogin($request);
    }

    /**
     * Autentikasi Warga menggunakan NIK 16 digit + PIN 6 digit pada Database Utama.
     */
    public function attemptWargaLogin(Request $request): RedirectResponse
    {
        $request->validate([
            'nik' => 'required|digits:16',
            'pin' => 'required|digits:6',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits'   => 'NIK harus terdiri dari 16 digit angka.',
            'pin.required' => 'PIN wajib diisi.',
            'pin.digits'   => 'PIN harus terdiri dari 6 digit angka.',
        ]);

        $penduduk = Penduduk::where('no_nik', $request->nik)->first();

        $nikInput = $request->input('nik');
        if (!$penduduk) {
            return back()->withErrors([
                'nik' => 'NIK tidak terdaftar dalam data kependudukan desa.',
            ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
        }

        if (!$penduduk->isAktif()) {
            if ($penduduk->isPindah()) {
                return back()->withErrors([
                    'nik' => 'Akun Anda berstatus PINDAH keluar wilayah desa dan tidak lagi aktif untuk pengajuan surat. Hubungi Kantor Desa jika ada kekeliruan.',
                ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
            }

            return back()->withErrors([
                'nik' => 'Status kependudukan Anda tidak aktif (' . ($penduduk->status_warga ?? '-') . '). Hubungi Kantor Desa.',
            ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
        }

        if ($penduduk->locked_until && now()->lt($penduduk->locked_until)) {
            $sisaMenit = (int) now()->diffInMinutes($penduduk->locked_until) + 1;
            return back()->withErrors([
                'pin' => "Akun sementara dikunci karena terlalu banyak percobaan login yang gagal. Coba lagi dalam {$sisaMenit} menit atau hubungi Kantor Desa.",
            ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
        }

        if (!$penduduk->pin) {
            return back()->withErrors([
                'pin' => 'Anda belum membuat PIN. Silakan buat PIN terlebih dahulu menggunakan NIK dan Tanggal Lahir Anda.',
            ])->with('no_pin', true)->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
        }

        if (!Hash::check($request->pin, $penduduk->pin)) {
            $attempts = $penduduk->login_attempts + 1;
            $penduduk->login_attempts = $attempts;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $penduduk->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                $penduduk->save();

                return back()->withErrors([
                    'pin' => 'Terlalu banyak percobaan PIN yang salah. Akun dikunci selama ' . self::LOCK_MINUTES . ' menit. Hubungi Kantor Desa jika lupa PIN.',
                ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
            }

            $sisa = self::MAX_ATTEMPTS - $attempts;
            $penduduk->save();

            return back()->withErrors([
                'pin' => "PIN salah. Sisa percobaan: {$sisa} kali sebelum akun dikunci sementara.",
            ])->withInput(['nik' => $nikInput, 'identifier' => $nikInput]);
        }

        $penduduk->login_attempts = 0;
        $penduduk->locked_until   = null;
        $penduduk->save();

        $user = User::where('id_penduduk', $penduduk->id_penduduk)->first();

        if (!$user) {
            $user = User::create([
                'name'        => $penduduk->nama,
                'email'       => $penduduk->no_nik . '@desa.com',
                'password'    => Hash::make($penduduk->no_nik . '_secure_token'),
                'role'        => 'masyarakat',
                'id_penduduk' => $penduduk->id_penduduk,
            ]);
        }

        // Pastikan tidak ada session admin aktif yang bertabrakan.
        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MasyarakatLoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('dashboard');
        }

        return view('auth.login-masyarakat');
    }

    public function login(Request $request)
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

        if (!$penduduk) {
            return back()->withErrors([
                'nik' => 'NIK tidak terdaftar dalam data kependudukan desa.',
            ])->withInput($request->only('nik'));
        }

        if (!$penduduk->isAktif()) {
            if ($penduduk->isPindah()) {
                return back()->withErrors([
                    'nik' => 'Akun Anda berstatus PINDAH keluar wilayah desa dan tidak lagi aktif untuk pengajuan surat. Hubungi Admin Desa jika ada kekeliruan.',
                ])->withInput($request->only('nik'));
            }

            return back()->withErrors([
                'nik' => 'Status kependudukan Anda tidak aktif (' . ($penduduk->status_warga ?? '-') . '). Hubungi Admin Desa.',
            ])->withInput($request->only('nik'));
        }

        if ($penduduk->locked_until && now()->lt($penduduk->locked_until)) {
            $sisaMenit = (int) now()->diffInMinutes($penduduk->locked_until) + 1;
            return back()->withErrors([
                'pin' => "Akun sementara dikunci karena terlalu banyak percobaan login yang gagal. Coba lagi dalam {$sisaMenit} menit atau hubungi Kantor Desa.",
            ])->withInput($request->only('nik'));
        }

        if (!$penduduk->pin) {
            return back()->withErrors([
                'pin' => 'Anda belum membuat PIN. Silakan buat PIN terlebih dahulu menggunakan NIK dan Tanggal Lahir Anda.',
            ])->with('no_pin', true)->withInput($request->only('nik'));
        }

        if (!Hash::check($request->pin, $penduduk->pin)) {
            $attempts = $penduduk->login_attempts + 1;
            $penduduk->login_attempts = $attempts;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $penduduk->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                $penduduk->save();

                return back()->withErrors([
                    'pin' => "Terlalu banyak percobaan PIN yang salah. Akun dikunci selama " . self::LOCK_MINUTES . " menit. Hubungi Kantor Desa jika lupa PIN.",
                ])->withInput($request->only('nik'));
            }

            $sisa = self::MAX_ATTEMPTS - $attempts;
            $penduduk->save();

            return back()->withErrors([
                'pin' => "PIN salah. Sisa percobaan: {$sisa} kali sebelum akun dikunci sementara.",
            ])->withInput($request->only('nik'));
        }

        $penduduk->login_attempts = 0;
        $penduduk->locked_until   = null;
        $penduduk->save();

        $user = User::where('id_penduduk', $penduduk->id_penduduk)->first();

        if (!$user) {
            $user = User::create([
                'name'        => $penduduk->nama,
                'email'       => $penduduk->no_nik . '@desa.com',
                'password'    => bcrypt($penduduk->no_nik . '_secure_token'),
                'role'        => 'masyarakat',
                'id_penduduk' => $penduduk->id_penduduk,
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

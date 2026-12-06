<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Penduduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class MasyarakatPinController extends Controller
{
    private const MAX_VERIFY_ATTEMPTS = 3;
    private const VERIFY_LOCK_MINUTES = 60;

    public function showVerifyIdentity()
    {
        return view('auth.pin.verify-identity');
    }

    public function verifyIdentity(Request $request)
    {
        $request->validate([
            'nik'           => 'required|digits:16',
            'tanggal_lahir' => 'required|date',
        ], [
            'nik.required'           => 'NIK wajib diisi.',
            'nik.digits'             => 'NIK harus terdiri dari 16 digit angka.',
            'tanggal_lahir.required' => 'Tanggal Lahir wajib diisi.',
            'tanggal_lahir.date'     => 'Format Tanggal Lahir tidak valid.',
        ]);

        $ipKey        = 'pin_verify_fail_' . md5($request->ip() . '_' . $request->nik);
        $failAttempts = Cache::get($ipKey, 0);

        if ($failAttempts >= self::MAX_VERIFY_ATTEMPTS) {
            return back()->withErrors([
                'nik' => 'Terlalu banyak percobaan verifikasi yang gagal. Untuk keamanan, fitur ini dibekukan selama 1 jam atau hubungi Kantor Desa.',
            ])->withInput($request->only('nik'));
        }

        $penduduk = Penduduk::where('no_nik', $request->nik)
            ->whereDate('tgl_lahir', $request->tanggal_lahir)
            ->first();

        if (!$penduduk) {
            Cache::put($ipKey, $failAttempts + 1, now()->addMinutes(self::VERIFY_LOCK_MINUTES));
            $sisa = self::MAX_VERIFY_ATTEMPTS - ($failAttempts + 1);

            if ($sisa <= 0) {
                return back()->withErrors([
                    'nik' => 'Verifikasi gagal 3 kali. Akses pembuatan PIN untuk NIK ini diblokir selama 1 jam. Hubungi Kantor Desa.',
                ]);
            }

            return back()->withErrors([
                'nik' => "NIK dan Tanggal Lahir tidak cocok dengan data kependudukan desa. Sisa percobaan: {$sisa} kali.",
            ])->withInput($request->only('nik'));
        }

        Cache::forget($ipKey);

        session([
            'pin_verified_nik'           => $penduduk->no_nik,
            'pin_verified_penduduk_id'   => $penduduk->id_penduduk,
            'pin_verified_expires_at'    => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('pin.create');
    }

    public function showCreatePin()
    {
        $nik       = session('pin_verified_nik');
        $expiresAt = session('pin_verified_expires_at');

        if (!$nik || !$expiresAt || now()->timestamp > $expiresAt) {
            session()->forget(['pin_verified_nik', 'pin_verified_penduduk_id', 'pin_verified_expires_at']);
            return redirect()->route('pin.verify-identity')
                ->withErrors(['nik' => 'Sesi verifikasi sudah kedaluwarsa. Silakan verifikasi identitas Anda kembali.']);
        }

        $penduduk     = Penduduk::where('no_nik', $nik)->first();
        $pinSudahAda  = $penduduk && !empty($penduduk->pin);

        return view('auth.pin.create', [
            'pinSudahAda' => $pinSudahAda,
            'nama'        => $penduduk?->nama,
        ]);
    }

    public function savePin(Request $request)
    {
        $nik       = session('pin_verified_nik');
        $expiresAt = session('pin_verified_expires_at');

        if (!$nik || !$expiresAt || now()->timestamp > $expiresAt) {
            session()->forget(['pin_verified_nik', 'pin_verified_penduduk_id', 'pin_verified_expires_at']);
            return redirect()->route('pin.verify-identity')
                ->withErrors(['nik' => 'Sesi verifikasi sudah kedaluwarsa. Silakan verifikasi identitas Anda kembali.']);
        }

        $penduduk = Penduduk::where('no_nik', $nik)->firstOrFail();

        $pinSudahAda = !empty($penduduk->pin);

        $rules = [
            'pin' => ['required', 'digits:6', 'confirmed', 'not_in:123456,654321,000000,111111,222222,333333,444444,555555,666666,777777,888888,999999'],
        ];
        $messages = [
            'pin.required'  => 'PIN wajib diisi.',
            'pin.digits'    => 'PIN harus terdiri dari tepat 6 digit angka.',
            'pin.confirmed' => 'Konfirmasi PIN tidak cocok.',
            'pin.not_in'    => 'PIN terlalu mudah ditebak. Gunakan kombinasi angka yang lebih aman.',
        ];

        if ($pinSudahAda) {
            $rules['pin_lama']            = ['required', 'digits:6'];
            $messages['pin_lama.required'] = 'PIN lama wajib diisi untuk mengubah PIN.';
            $messages['pin_lama.digits']   = 'PIN lama harus terdiri dari 6 digit angka.';
        }

        $request->validate($rules, $messages);

        if ($pinSudahAda && !Hash::check($request->pin_lama, $penduduk->pin)) {
            return back()->withErrors([
                'pin_lama' => 'PIN lama yang Anda masukkan salah. Hubungi Kantor Desa Karombo jika lupa PIN lama Anda.',
            ]);
        }

        if ($pinSudahAda && Hash::check($request->pin, $penduduk->pin)) {
            return back()->withErrors([
                'pin' => 'PIN baru tidak boleh sama dengan PIN lama Anda.',
            ]);
        }

        if ($penduduk->tgl_lahir) {
            $tglDigits = \Carbon\Carbon::parse($penduduk->tgl_lahir)->format('dmy');
            $tglDigitsRev = \Carbon\Carbon::parse($penduduk->tgl_lahir)->format('ymd');
            if ($request->pin === $tglDigits || $request->pin === $tglDigitsRev) {
                return back()->withErrors([
                    'pin' => 'Jangan gunakan tanggal lahir Anda sebagai PIN demi keamanan akun.',
                ]);
            }
        }

        $penduduk->pin            = Hash::make($request->pin);
        $penduduk->login_attempts = 0;
        $penduduk->locked_until   = null;
        $penduduk->save();

        session()->forget(['pin_verified_nik', 'pin_verified_penduduk_id', 'pin_verified_expires_at']);

        return redirect()->route('login.masyarakat')
            ->with('success', $pinSudahAda ? 'PIN Anda berhasil diubah! Silakan masuk dengan PIN baru Anda.' : 'PIN Anda berhasil dibuat! Silakan masuk menggunakan NIK dan PIN Anda.');
    }
}

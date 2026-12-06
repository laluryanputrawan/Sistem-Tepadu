<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('role', 'masyarakat')
            ->with('penduduk')
            ->latest('id_user')
            ->paginate(10);

        return view('admin.users.index', compact('users'));
    }

    public function linkPenduduk(Request $request, string $id)
    {
        $request->validate([
            'nik'  => 'required|string|size:16',
            'nama' => 'required|string|max:150',
        ]);

        $user = User::findOrFail($id);

        $penduduk = Penduduk::where('no_nik', $request->nik)->first();

        if (!$penduduk) {
            $penduduk = Penduduk::create([
                'no_nik'          => $request->nik,
                'nama'            => $request->nama,
                'tempat_lahir'    => '-',
                'tgl_lahir'       => '1970-01-01',
                'jenis_kelamin'   => 'Laki-laki',
                'agama'           => 'Islam',
                'pekerjaan'       => '-',
                'alamat'          => '-',
                'kewarganegaraan' => 'WNI',
                'status_warga'    => 'Aktif',
            ]);
        }

        $alreadyLinked = User::where('id_penduduk', $penduduk->id_penduduk)
            ->where('id_user', '!=', $user->id_user)
            ->exists();

        if ($alreadyLinked) {
            return back()->with('error', 'NIK tersebut sudah tertaut dengan pengguna lain.');
        }

        $user->id_penduduk = $penduduk->id_penduduk;
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'Data pengguna ' . $user->name . ' berhasil ditautkan dengan NIK ' . $penduduk->no_nik);
    }

    public function destroy(string $id)
    {
        User::findOrFail($id)->delete();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}

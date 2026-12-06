<?php

namespace App\Http\Controllers\DataWarga\Concerns;

use App\Repositories\ResidentRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesLiveDuplicateCheck
{
    protected function handleLiveDuplicateCheck(Request $request, ResidentRepository $residentRepo): JsonResponse
    {
        $nik = trim((string) $request->query('no_nik', ''));
        $noKk = trim((string) $request->query('no_kk', ''));
        $nama = trim((string) $request->query('nama', ''));
        $excludeId = $request->query('id') !== null && $request->query('id') !== ''
            ? (int) $request->query('id')
            : null;

        $response = [
            'nik'  => ['exists' => false, 'color' => '', 'message' => ''],
            'kk'   => ['exists' => false, 'color' => '', 'message' => ''],
            'nama' => ['exists' => false, 'color' => '', 'message' => ''],
        ];

        if ($nik !== '') {
            $existingNik = $residentRepo->findByNik($nik);
            if ($existingNik && ($excludeId === null || (int) $existingNik['id'] !== $excludeId)) {
                $response['nik'] = [
                    'exists'  => true,
                    'color'   => 'red',
                    'message' => '❌ <strong>NIK GANDA (DIBLOKIR):</strong> NIK <code>' . e($nik) . '</code> sudah terdaftar atas nama <strong>' . e($existingNik['nama']) . '</strong> (Dusun ' . e($existingNik['dusun'] ?? '-') . '). Data tidak bisa ditambahkan!',
                ];
            }
        }

        if ($noKk !== '') {
            $kkMembers = $residentRepo->getKkMembers($noKk, $excludeId);
            if (!empty($kkMembers)) {
                $memberNames = array_map(
                    fn ($m) => e($m['nama']) . ' (' . e($m['status_dalam_keluarga'] ?? '-') . ')',
                    array_slice($kkMembers, 0, 4)
                );
                $response['kk'] = [
                    'exists'  => true,
                    'color'   => 'green',
                    'message' => '✅ <strong>TERHUBUNG KARTU KELUARGA:</strong> No. KK cocok dengan <strong>' . count($kkMembers) . ' anggota keluarga</strong> (' . implode(', ', $memberNames) . ').',
                ];
            }
        }

        if ($nama !== '') {
            $sameNames = $residentRepo->getSameNameResidents($nama, $excludeId);
            if (!empty($sameNames)) {
                $first = $sameNames[0];
                $nikLabel = !empty($first['no_nik']) ? 'NIK ' . e($first['no_nik']) : 'Tanpa NIK';
                $dusunLabel = !empty($first['dusun']) ? 'Dusun ' . e($first['dusun']) : '-';
                $response['nama'] = [
                    'exists'  => true,
                    'color'   => 'yellow',
                    'message' => "⚠️ <strong>PERINGATAN NAMA SAMA:</strong> Terdapat <strong>" . count($sameNames) . " warga</strong> bernama '<strong>" . e($nama) . "</strong>' ({$nikLabel}, {$dusunLabel}). Pastikan bukan data ganda.",
                ];
            }
        }

        return response()->json($response);
    }
}

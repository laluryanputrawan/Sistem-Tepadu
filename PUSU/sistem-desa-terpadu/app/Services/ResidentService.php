<?php

namespace App\Services;

use App\Repositories\ResidentRepository;
use App\Validators\ResidentValidator;
use Exception;

class ResidentService
{
    public function __construct(private ResidentRepository $residentRepo)
    {
    }

    public function syncMassData(array $payload): int
    {
        if (empty($payload)) {
            throw new Exception('Payload JSON kosong atau tidak valid.');
        }

        $sanitizedPayload = [];
        foreach ($payload as $item) {
            $sanitized = ResidentValidator::sanitizePayload($item);
            if (!empty($sanitized['nama'])) {
                $sanitizedPayload[] = $sanitized;
            }
        }

        if (empty($sanitizedPayload)) {
            throw new Exception('Tidak ada baris data valid untuk disinkronkan.');
        }

        return $this->residentRepo->batchSync($sanitizedPayload);
    }

    public function syncSingleData(array $row): bool
    {
        $sanitized = ResidentValidator::sanitizePayload($row);
        if (empty($sanitized['nama'])) {
            throw new Exception('Data single row tidak valid. Nama wajib diisi.');
        }

        return $this->residentRepo->syncSingleRecord($sanitized);
    }

    public function addResident(array $postData): int
    {
        $sanitized = ResidentValidator::sanitizePayload($postData);
        if (empty($sanitized['nama'])) {
            throw new Exception('Nama penduduk wajib diisi.');
        }

        if (empty($sanitized['jumlah_jiwa'])) {
            $sanitized['jumlah_jiwa'] = 1;
        }

        return $this->residentRepo->add($sanitized);
    }

    public function processSaveResident(array $postData, ?int $idUpdate = null): array
    {
        $nik = trim((string) ($postData['no_nik'] ?? ''));
        $noKk = trim((string) ($postData['no_kk'] ?? ''));
        $nama = trim((string) ($postData['nama'] ?? ''));

        if (empty($nama)) {
            throw new Exception('Nama penduduk wajib diisi.');
        }

        if (!empty($nik)) {
            $existingNik = $this->residentRepo->findByNik($nik);
            if ($existingNik && ($idUpdate === null || (int) $existingNik['id'] !== (int) $idUpdate)) {
                throw new Exception('❌ <strong>PERINGATAN NIK GANDA (TIDAK DAPAT DITAMBAH):</strong> NIK <code>' . e($nik) . '</code> sudah terdaftar di database atas nama <strong>' . e($existingNik['nama']) . '</strong> (Dusun ' . e($existingNik['dusun'] ?? '-') . '). Penginputan dibatalkan!');
            }
        }

        if ($idUpdate === null) {
            $postData['no_urut'] = $this->residentRepo->getNextNoUrut();
            $postData['jumlah_jiwa'] = 1;
            $savedId = $this->addResident($postData);
            $isUpdate = false;
        } else {
            $this->updateResident($idUpdate, $postData);
            $savedId = $idUpdate;
            $isUpdate = true;
        }

        $kkNotice = '';
        if (!empty($noKk)) {
            $kkMembers = $this->residentRepo->getKkMembers($noKk, $savedId);
            if (!empty($kkMembers)) {
                $memberNames = array_map(
                    fn ($m) => e($m['nama']) . ' (' . e($m['status_dalam_keluarga'] ?? '-') . ')',
                    array_slice($kkMembers, 0, 5)
                );
                $countOther = count($kkMembers);
                $kkNotice = ' <br>📌 <strong>Informasi Kartu Keluarga:</strong> No. KK <code>' . e($noKk) . "</code> terhubung dengan {$countOther} anggota keluarga lain di database (" . implode(', ', $memberNames) . ').';
            }
        }

        $sameNameNotice = '';
        $sameNameResidents = $this->residentRepo->getSameNameResidents($nama, $savedId);
        if (!empty($sameNameResidents)) {
            $countSame = count($sameNameResidents);
            $firstMatch = $sameNameResidents[0];
            $nikInfo = !empty($firstMatch['no_nik']) ? 'NIK ' . e($firstMatch['no_nik']) : 'Tanpa NIK';
            $dusunInfo = !empty($firstMatch['dusun']) ? 'Dusun ' . e($firstMatch['dusun']) : '-';
            $sameNameNotice = " <br>⚠️ <strong>Catatan Peringatan Nama Sama:</strong> Ditemukan {$countSame} warga lain dengan nama '<strong>" . e($nama) . "</strong>' di database ({$nikInfo}, {$dusunInfo}). Data berhasil disimpan, mohon pastikan data tidak tertukar.";
        }

        $actionText = $isUpdate ? 'diperbarui' : 'ditambahkan';
        if (!empty($sameNameNotice)) {
            return [
                'status_type' => 'warning',
                'message'     => '⚠️ <strong>Data Warga Berhasil ' . strtoupper($actionText) . '!</strong> Data <strong>' . e($nama) . '</strong> telah tersimpan.' . $sameNameNotice . $kkNotice,
            ];
        }

        return [
            'status_type' => 'success',
            'message'     => '✅ <strong>Data Warga Berhasil ' . strtoupper($actionText) . '!</strong> Data <strong>' . e($nama) . '</strong> telah tersimpan dengan aman.' . $kkNotice,
        ];
    }

    public function updateResident(int $id, array $postData): bool
    {
        $existing = $this->residentRepo->findById($id);
        if (!$existing) {
            throw new Exception('Data penduduk tidak ditemukan.');
        }

        $sanitized = ResidentValidator::sanitizePayload($postData);
        if (empty($sanitized['nama'])) {
            throw new Exception('Nama penduduk wajib diisi.');
        }

        return $this->residentRepo->update($id, $sanitized, $existing['no_kk'] ?? '');
    }

    public function deleteResident(int $id): bool
    {
        return $this->residentRepo->delete($id);
    }

    public function deleteAllResidents(): bool
    {
        return $this->residentRepo->deleteAll();
    }
}

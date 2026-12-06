<?php

namespace App\Services;

use App\Repositories\ResidentRepository;
use App\Validators\ResidentValidator;
use Exception;

class ResidentService
{
    private ResidentRepository $residentRepo;

    public function __construct()
    {
        $this->residentRepo = new ResidentRepository();
    }

    /**
     * Mass Sync JSON Payload into Database using Chunk Bulk Upsert
     */
    public function syncMassData(array $payload): int
    {
        if (empty($payload)) {
            throw new Exception("Payload JSON kosong atau tidak valid.");
        }

        $sanitizedPayload = [];
        foreach ($payload as $item) {
            $sanitized = ResidentValidator::sanitizePayload($item);
            if (!empty($sanitized['nama'])) {
                $sanitizedPayload[] = $sanitized;
            }
        }

        if (empty($sanitizedPayload)) {
            throw new Exception("Tidak ada baris data valid untuk disinkronkan.");
        }

        return $this->residentRepo->batchSync($sanitizedPayload);
    }

    /**
     * Sync single row record into Database
     */
    public function syncSingleData(array $row): bool
    {
        $sanitized = ResidentValidator::sanitizePayload($row);
        if (empty($sanitized['nama'])) {
            throw new Exception("Data single row tidak valid. Nama wajib diisi.");
        }

        return $this->residentRepo->syncSingleRecord($sanitized);
    }

    /**
     * Add new resident record
     */
    public function addResident(array $postData): int
    {
        $sanitized = ResidentValidator::sanitizePayload($postData);
        if (empty($sanitized['nama'])) {
            throw new Exception("Nama penduduk wajib diisi.");
        }

        // Set default jumlah_jiwa = 1 if adding single
        if (empty($sanitized['jumlah_jiwa'])) {
            $sanitized['jumlah_jiwa'] = 1;
        }

        return $this->residentRepo->add($sanitized);
    }

    /**
     * Process add or update with standardized Anti-Duplicate Rules:
     * - NIK duplicate: RED error / Blocked
     * - No KK match: GREEN success + KK Family Info
     * - Nama duplicate: AMBER/YELLOW success + Duplicate Name Warning
     */
    public function processSaveResident(array $postData, ?int $idUpdate = null): array
    {
        $nik  = trim($postData['no_nik'] ?? '');
        $noKk = trim($postData['no_kk'] ?? '');
        $nama = trim($postData['nama'] ?? '');

        if (empty($nama)) {
            throw new Exception("Nama penduduk wajib diisi.");
        }

        // 1. NIK CHECK (RED / MERAH - Ditolak/Tidak Bisa Ditambah)
        if (!empty($nik)) {
            $existingNik = $this->residentRepo->findByNik($nik);
            if ($existingNik && ($idUpdate === null || (int)$existingNik['id'] !== (int)$idUpdate)) {
                throw new Exception("❌ <strong>PERINGATAN NIK GANDA (TIDAK DAPAT DITAMBAH):</strong> NIK <code>{$nik}</code> sudah terdaftar di database atas nama <strong>" . htmlspecialchars($existingNik['nama']) . "</strong> (Dusun " . htmlspecialchars($existingNik['dusun']) . "). Penginputan dibatalkan!");
            }
        }

        // Save record (add or update)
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

        // 2. CHECK NO KK (GREEN / HIJAU - Berhasil Ditambah + Informasi Anggota KK)
        $kkNotice = '';
        if (!empty($noKk)) {
            $kkMembers = $this->residentRepo->getKkMembers($noKk, $savedId);
            if (!empty($kkMembers)) {
                $memberNames = array_map(fn($m) => htmlspecialchars($m['nama']) . " (" . htmlspecialchars($m['status_dalam_keluarga']) . ")", array_slice($kkMembers, 0, 5));
                $countOther = count($kkMembers);
                $kkNotice = " <br>📌 <strong>Informasi Kartu Keluarga:</strong> No. KK <code>{$noKk}</code> terhubung dengan {$countOther} anggota keluarga lain di database (" . implode(', ', $memberNames) . ").";
            }
        }

        // 3. CHECK NAMA SAMA (YELLOW/AMBER / KUNING - Berhasil Ditambah + Peringatan Nama Sama)
        $sameNameNotice = '';
        $sameNameResidents = $this->residentRepo->getSameNameResidents($nama, $savedId);
        if (!empty($sameNameResidents)) {
            $countSame = count($sameNameResidents);
            $firstMatch = $sameNameResidents[0];
            $nikInfo = !empty($firstMatch['no_nik']) ? "NIK " . htmlspecialchars($firstMatch['no_nik']) : "Tanpa NIK";
            $dusunInfo = !empty($firstMatch['dusun']) ? "Dusun " . htmlspecialchars($firstMatch['dusun']) : "-";
            $sameNameNotice = " <br>⚠️ <strong>Catatan Peringatan Nama Sama:</strong> Ditemukan {$countSame} warga lain dengan nama '<strong>" . htmlspecialchars($nama) . "</strong>' di database ({$nikInfo}, {$dusunInfo}). Data berhasil disimpan, mohon pastikan data tidak tertukar.";
        }

        // Return status type: 'warning' (amber/yellow warning), 'success' (green success)
        $actionText = $isUpdate ? "diperbarui" : "ditambahkan";
        if (!empty($sameNameNotice)) {
            return [
                'status_type' => 'warning', // Amber / Yellow
                'message'     => "⚠️ <strong>Data Warga Berhasil " . strtoupper($actionText) . "!</strong> Data <strong>" . htmlspecialchars($nama) . "</strong> telah tersimpan." . $sameNameNotice . $kkNotice
            ];
        } else {
            return [
                'status_type' => 'success', // Green / Hijau
                'message'     => "✅ <strong>Data Warga Berhasil " . strtoupper($actionText) . "!</strong> Data <strong>" . htmlspecialchars($nama) . "</strong> telah tersimpan dengan aman." . $kkNotice
            ];
        }
    }

    /**
     * Update resident record
     */
    public function updateResident(int $id, array $postData): bool
    {
        $existing = $this->residentRepo->findById($id);
        if (!$existing) {
            throw new Exception("Data penduduk tidak ditemukan.");
        }

        $sanitized = ResidentValidator::sanitizePayload($postData);
        if (empty($sanitized['nama'])) {
            throw new Exception("Nama penduduk wajib diisi.");
        }

        return $this->residentRepo->update($id, $sanitized, $existing['no_kk'] ?? '');
    }

    /**
     * Delete resident record
     */
    public function deleteResident(int $id): bool
    {
        return $this->residentRepo->delete($id);
    }

    /**
     * Delete all resident records
     */
    public function deleteAllResidents(): bool
    {
        return $this->residentRepo->deleteAll();
    }
}

<?php

namespace App\Repositories;

use Config\Database;
use PDO;
use Exception;

class ResidentRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->ensureTableExists();
    }

    /**
     * Ensure table schema and indexes exist
     */
    private function ensureTableExists(): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS data_penduduk (
                id INT AUTO_INCREMENT PRIMARY KEY,
                no_urut INT NULL,
                no_kk VARCHAR(30) NULL,
                jumlah_jiwa INT NULL,
                nama VARCHAR(100) NOT NULL,
                tempat_lahir VARCHAR(150) NULL,
                no_nik VARCHAR(20) UNIQUE NULL,
                umur INT,
                tgl_lahir DATE,
                agama VARCHAR(50) NULL,
                pendidikan VARCHAR(150) NULL,
                golongan_darah VARCHAR(5) NULL,
                status_perkawinan VARCHAR(50) NULL,
                tanggal_perkawinan DATE NULL,
                kewarganegaraan VARCHAR(50) DEFAULT 'WNI',
                no_paspor VARCHAR(50) NULL,
                no_kitap VARCHAR(50) NULL,
                ayah VARCHAR(255) NULL,
                ibu VARCHAR(255) NULL,
                status_dalam_keluarga VARCHAR(50),
                jenis_kelamin ENUM('Laki-laki', 'Perempuan'),
                pekerjaan VARCHAR(100),
                dusun VARCHAR(100),
                desa VARCHAR(100),
                kecamatan VARCHAR(100),
                INDEX idx_no_urut (no_urut),
                INDEX idx_no_kk (no_kk),
                INDEX idx_nama (nama),
                INDEX idx_nama_tgl (nama, tgl_lahir),
                INDEX idx_jk (jenis_kelamin),
                INDEX idx_dusun (dusun),
                INDEX idx_desa (desa)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL;
        $this->pdo->exec($sql);
    }

    /**
     * Get next auto-incremented no_urut
     */
    public function getNextNoUrut(): int
    {
        $max = (int)$this->pdo->query("SELECT MAX(no_urut) FROM data_penduduk")->fetchColumn();
        return $max > 0 ? $max + 1 : 1;
    }

    /**
     * Get database PDO instance for transactions
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Get total overall database statistics
     */
    public function getOverallStats(): array
    {
        $totalRecord  = (int)$this->pdo->query("SELECT COUNT(*) FROM data_penduduk")->fetchColumn();
        $totalKk      = (int)$this->pdo->query("SELECT COUNT(DISTINCT no_kk) FROM data_penduduk WHERE no_kk IS NOT NULL AND no_kk != ''")->fetchColumn();
        $totalLaki    = (int)$this->pdo->query("SELECT COUNT(*) FROM data_penduduk WHERE jenis_kelamin = 'Laki-laki'")->fetchColumn();
        $totalPerem   = (int)$this->pdo->query("SELECT COUNT(*) FROM data_penduduk WHERE jenis_kelamin = 'Perempuan'")->fetchColumn();

        return [
            'total_record'    => $totalRecord,
            'total_kk'        => $totalKk,
            'total_laki'      => $totalLaki,
            'total_perempuan' => $totalPerem,
        ];
    }

    /**
     * Get statistics breakdown per Dusun (Total, Laki-laki, Perempuan)
     */
    public function getStatsByDusun(): array
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(dusun, ''), 'Lainnya / Belum Diisi') as dusun_name,
                    COUNT(*) as total_warga,
                    SUM(CASE WHEN jenis_kelamin = 'Laki-laki' THEN 1 ELSE 0 END) as total_laki,
                    SUM(CASE WHEN jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan
                FROM data_penduduk
                GROUP BY dusun_name
                ORDER BY total_warga DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get statistics breakdown per Pekerjaan
     */
    public function getStatsByPekerjaan(int $limit = 20): array
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(pekerjaan, ''), 'BELUM/TIDAK BEKERJA') as nama_pekerjaan,
                    COUNT(*) as total,
                    SUM(CASE WHEN jenis_kelamin = 'Laki-laki' THEN 1 ELSE 0 END) as total_laki,
                    SUM(CASE WHEN jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan
                FROM data_penduduk
                GROUP BY nama_pekerjaan
                ORDER BY total DESC
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get statistics breakdown per Tingkat Pendidikan
     */
    public function getStatsByPendidikan(): array
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(pendidikan, ''), 'BELUM / LAINNYA') as nama_pendidikan,
                    COUNT(*) as total
                FROM data_penduduk
                GROUP BY nama_pendidikan
                ORDER BY total DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get statistics breakdown per Status Perkawinan
     */
    public function getStatsByStatusPerkawinan(): array
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(status_perkawinan, ''), 'LAINNYA') as status_kawin,
                    COUNT(*) as total
                FROM data_penduduk
                WHERE status_perkawinan IS NOT NULL AND status_perkawinan != '' AND status_perkawinan != '-'
                GROUP BY status_kawin
                ORDER BY total DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get statistics breakdown per Status Hubungan dalam Keluarga
     */
    public function getStatsByStatusKeluarga(): array
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(status_dalam_keluarga, ''), 'LAINNYA') as status_keluarga,
                    COUNT(*) as total
                FROM data_penduduk
                GROUP BY status_keluarga
                ORDER BY total DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get statistics breakdown per Kelompok Usia / Umur
     */
    public function getStatsByAgeGroups(): array
    {
        $sql = "SELECT 
                    SUM(CASE WHEN (TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) BETWEEN 0 AND 5) OR umur BETWEEN 0 AND 5 THEN 1 ELSE 0 END) as balita,
                    SUM(CASE WHEN (TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) BETWEEN 6 AND 12) OR umur BETWEEN 6 AND 12 THEN 1 ELSE 0 END) as anak,
                    SUM(CASE WHEN (TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) BETWEEN 13 AND 17) OR umur BETWEEN 13 AND 17 THEN 1 ELSE 0 END) as remaja,
                    SUM(CASE WHEN (TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) BETWEEN 18 AND 59) OR umur BETWEEN 18 AND 59 THEN 1 ELSE 0 END) as dewasa,
                    SUM(CASE WHEN (TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) >= 60) OR umur >= 60 THEN 1 ELSE 0 END) as lansia
                FROM data_penduduk";
        $stmt = $this->pdo->query($sql);
        $res = $stmt->fetch();
        return [
            'balita'  => (int)($res['balita'] ?? 0),
            'anak'    => (int)($res['anak'] ?? 0),
            'remaja'  => (int)($res['remaja'] ?? 0),
            'dewasa'  => (int)($res['dewasa'] ?? 0),
            'lansia'  => (int)($res['lansia'] ?? 0),
        ];
    }

    /**
     * Fetch existing NIK mapping for fast comparison
     */
    public function getDbNikMap(array $nikList): array
    {
        $dbNikMap = [];
        $nikList = array_values(array_unique(array_filter($nikList)));

        if (empty($nikList)) {
            return $dbNikMap;
        }

        // Chunk NIK query if larger than 1000
        $chunks = array_chunk($nikList, 1000);
        foreach ($chunks as $chunk) {
            $inNik = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $this->pdo->prepare("SELECT * FROM data_penduduk WHERE no_nik IN ($inNik)");
            $stmt->execute($chunk);
            while ($row = $stmt->fetch()) {
                $dbNikMap[$row['no_nik']] = $row;
            }
        }

        return $dbNikMap;
    }

    /**
     * Find single resident by NIK
     */
    public function findByNik(?string $nik): ?array
    {
        if (empty($nik)) {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM data_penduduk WHERE no_nik = ? LIMIT 1");
        $stmt->execute([$nik]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Get other family members sharing the same No. KK
     */
    public function getKkMembers(string $noKk, ?int $excludeId = null): array
    {
        if (empty($noKk)) {
            return [];
        }
        $sql = "SELECT id, nama, status_dalam_keluarga, dusun FROM data_penduduk WHERE no_kk = ? " . ($excludeId ? "AND id != " . (int)$excludeId : "") . " ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$noKk]);
        return $stmt->fetchAll();
    }

    /**
     * Get existing residents with the same name
     */
    public function getSameNameResidents(string $nama, ?int $excludeId = null): array
    {
        if (empty($nama)) {
            return [];
        }
        $sql = "SELECT id, nama, no_nik, no_kk, dusun, tgl_lahir FROM data_penduduk WHERE LOWER(nama) = LOWER(?) " . ($excludeId ? "AND id != " . (int)$excludeId : "") . " ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([trim($nama)]);
        return $stmt->fetchAll();
    }

    /**
     * Check fallback match by Nama and Tgl Lahir for records without NIK
     */
    public function findByNamaAndTgl(string $nama, ?string $tglLahir): ?array
    {
        if (empty($nama) || empty($tglLahir)) {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM data_penduduk WHERE nama = ? AND tgl_lahir = ? AND tgl_lahir IS NOT NULL LIMIT 1");
        $stmt->execute([$nama, $tglLahir]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Bulk Sync / Batch Upsert Records into Database for High Speed Performance
     */
    public function batchSync(array $records, int $chunkSize = 250): int
    {
        if (empty($records)) {
            return 0;
        }

        $processed = 0;
        $this->pdo->beginTransaction();

        try {
            $recordsWithNik = [];
            $recordsWithoutNik = [];

            foreach ($records as $record) {
                if (empty($record['nama'])) {
                    continue;
                }
                $nik = !empty($record['no_nik']) ? trim($record['no_nik']) : null;
                if ($nik) {
                    $record['no_nik'] = $nik;
                    $recordsWithNik[] = $record;
                } else {
                    $recordsWithoutNik[] = $record;
                }
            }

            // 1. Process Records WITH NIK using Multi-row Batch INSERT ON DUPLICATE KEY UPDATE
            if (!empty($recordsWithNik)) {
                $chunks = array_chunk($recordsWithNik, $chunkSize);
                foreach ($chunks as $chunk) {
                    $placeholders = [];
                    $values = [];

                    foreach ($chunk as $row) {
                        $placeholders[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        $values[] = $row['no_urut'] ?? null;
                        $values[] = $row['no_kk'] ?? null;
                        $values[] = $row['jumlah_jiwa'] ?? null;
                        $values[] = $row['nama'] ?? null;
                        $values[] = $row['tempat_lahir'] ?? null;
                        $values[] = $row['no_nik'];
                        $values[] = $row['umur'] ?? null;
                        $values[] = $row['tgl_lahir'] ?? null;
                        $values[] = $row['agama'] ?? null;
                        $values[] = $row['pendidikan'] ?? null;
                        $values[] = $row['golongan_darah'] ?? null;
                        $values[] = $row['status_perkawinan'] ?? null;
                        $values[] = $row['tanggal_perkawinan'] ?? null;
                        $values[] = $row['kewarganegaraan'] ?? 'WNI';
                        $values[] = $row['no_paspor'] ?? null;
                        $values[] = $row['no_kitap'] ?? null;
                        $values[] = $row['ayah'] ?? null;
                        $values[] = $row['ibu'] ?? null;
                        $values[] = $row['status_dalam_keluarga'] ?? null;
                        $values[] = $row['jenis_kelamin'] ?? null;
                        $values[] = $row['pekerjaan'] ?? null;
                        $values[] = $row['dusun'] ?? null;
                        $values[] = $row['desa'] ?? null;
                        $values[] = $row['kecamatan'] ?? null;
                    }

                    $sql = "INSERT INTO data_penduduk (
                                no_urut, no_kk, jumlah_jiwa, nama, tempat_lahir, no_nik, umur, tgl_lahir,
                                agama, pendidikan, golongan_darah, status_perkawinan, tanggal_perkawinan,
                                kewarganegaraan, no_paspor, no_kitap, ayah, ibu,
                                status_dalam_keluarga, jenis_kelamin, pekerjaan, dusun, desa, kecamatan
                            ) VALUES " . implode(', ', $placeholders) . "
                            ON DUPLICATE KEY UPDATE
                                no_urut               = VALUES(no_urut),
                                no_kk                 = VALUES(no_kk),
                                jumlah_jiwa           = VALUES(jumlah_jiwa),
                                nama                  = VALUES(nama),
                                tempat_lahir          = VALUES(tempat_lahir),
                                umur                  = VALUES(umur),
                                tgl_lahir             = VALUES(tgl_lahir),
                                agama                 = VALUES(agama),
                                pendidikan            = VALUES(pendidikan),
                                golongan_darah        = VALUES(golongan_darah),
                                status_perkawinan     = VALUES(status_perkawinan),
                                tanggal_perkawinan    = VALUES(tanggal_perkawinan),
                                kewarganegaraan       = VALUES(kewarganegaraan),
                                no_paspor             = VALUES(no_paspor),
                                no_kitap              = VALUES(no_kitap),
                                ayah                  = VALUES(ayah),
                                ibu                   = VALUES(ibu),
                                status_dalam_keluarga = VALUES(status_dalam_keluarga),
                                jenis_kelamin         = VALUES(jenis_kelamin),
                                pekerjaan             = VALUES(pekerjaan),
                                dusun                 = VALUES(dusun),
                                desa                  = VALUES(desa),
                                kecamatan             = VALUES(kecamatan)";

                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($values);
                    $processed += count($chunk);
                }
            }

            // 2. Process Records WITHOUT NIK (Fallback update or insert)
            if (!empty($recordsWithoutNik)) {
                $updateStmt = $this->pdo->prepare("UPDATE data_penduduk SET
                    no_urut               = :no_urut,
                    no_kk                 = :no_kk,
                    jumlah_jiwa           = :jumlah_jiwa,
                    tempat_lahir          = :tempat_lahir,
                    umur                  = :umur,
                    agama                 = :agama,
                    pendidikan            = :pendidikan,
                    golongan_darah        = :golongan_darah,
                    status_perkawinan     = :status_perkawinan,
                    tanggal_perkawinan    = :tanggal_perkawinan,
                    kewarganegaraan       = :kewarganegaraan,
                    no_paspor             = :no_paspor,
                    no_kitap              = :no_kitap,
                    ayah                  = :ayah,
                    ibu                   = :ibu,
                    status_dalam_keluarga = :status_dalam_keluarga,
                    jenis_kelamin         = :jenis_kelamin,
                    pekerjaan             = :pekerjaan,
                    dusun                 = :dusun,
                    desa                  = :desa,
                    kecamatan             = :kecamatan
                    WHERE nama = :nama AND tgl_lahir = :tgl_lahir AND tgl_lahir IS NOT NULL");

                $insertStmt = $this->pdo->prepare("INSERT INTO data_penduduk (
                    no_urut, no_kk, jumlah_jiwa, nama, tempat_lahir, no_nik, umur, tgl_lahir,
                    agama, pendidikan, golongan_darah, status_perkawinan, tanggal_perkawinan,
                    kewarganegaraan, no_paspor, no_kitap, ayah, ibu,
                    status_dalam_keluarga, jenis_kelamin, pekerjaan, dusun, desa, kecamatan
                ) VALUES (
                    :no_urut, :no_kk, :jumlah_jiwa, :nama, :tempat_lahir, NULL, :umur, :tgl_lahir,
                    :agama, :pendidikan, :golongan_darah, :status_perkawinan, :tanggal_perkawinan,
                    :kewarganegaraan, :no_paspor, :no_kitap, :ayah, :ibu,
                    :status_dalam_keluarga, :jenis_kelamin, :pekerjaan, :dusun, :desa, :kecamatan
                )");

                foreach ($recordsWithoutNik as $row) {
                    $params = [
                        ':no_urut'               => $row['no_urut'] ?? null,
                        ':no_kk'                 => $row['no_kk'] ?? null,
                        ':jumlah_jiwa'           => $row['jumlah_jiwa'] ?? null,
                        ':nama'                  => $row['nama'],
                        ':tempat_lahir'          => $row['tempat_lahir'] ?? null,
                        ':umur'                  => $row['umur'] ?? null,
                        ':tgl_lahir'             => $row['tgl_lahir'] ?? null,
                        ':agama'                 => $row['agama'] ?? null,
                        ':pendidikan'            => $row['pendidikan'] ?? null,
                        ':golongan_darah'        => $row['golongan_darah'] ?? null,
                        ':status_perkawinan'     => $row['status_perkawinan'] ?? null,
                        ':tanggal_perkawinan'    => $row['tanggal_perkawinan'] ?? null,
                        ':kewarganegaraan'       => $row['kewarganegaraan'] ?? 'WNI',
                        ':no_paspor'             => $row['no_paspor'] ?? null,
                        ':no_kitap'              => $row['no_kitap'] ?? null,
                        ':ayah'                  => $row['ayah'] ?? null,
                        ':ibu'                   => $row['ibu'] ?? null,
                        ':status_dalam_keluarga' => $row['status_dalam_keluarga'] ?? null,
                        ':jenis_kelamin'         => $row['jenis_kelamin'] ?? null,
                        ':pekerjaan'             => $row['pekerjaan'] ?? null,
                        ':dusun'                 => $row['dusun'] ?? null,
                        ':desa'                  => $row['desa'] ?? null,
                        ':kecamatan'             => $row['kecamatan'] ?? null,
                    ];

                    $isUpdated = false;
                    if (!empty($row['tgl_lahir'])) {
                        $updateStmt->execute($params);
                        if ($updateStmt->rowCount() > 0) {
                            $isUpdated = true;
                        }
                    }

                    if (!$isUpdated) {
                        $insertStmt->execute($params);
                    }
                    $processed++;
                }
            }

            $this->pdo->commit();
            return $processed;
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Single Record Sync (Insert/Update)
     */
    public function syncSingleRecord(array $record): bool
    {
        return $this->batchSync([$record]) > 0;
    }

    /**
     * Synchronize jumlah_jiwa per KK
     */
    public function syncJumlahJiwaByKk(string $noKk): void
    {
        $noKk = trim($noKk);
        if (empty($noKk)) {
            return;
        }

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM data_penduduk WHERE no_kk = :no_kk");
        $stmt->execute([':no_kk' => $noKk]);
        $totalJiwa = (int)$stmt->fetchColumn();

        $updateStmt = $this->pdo->prepare("UPDATE data_penduduk SET jumlah_jiwa = :jumlah_jiwa WHERE no_kk = :no_kk");
        $updateStmt->execute([
            ':jumlah_jiwa' => $totalJiwa,
            ':no_kk'       => $noKk
        ]);
    }

    /**
     * Add new resident record
     */
    public function add(array $params): int
    {
        $fields = array_keys($params);
        $placeholders = array_map(fn($f) => ":{$f}", $fields);

        $sql = "INSERT INTO data_penduduk (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);

        $boundParams = [];
        foreach ($params as $k => $v) {
            $boundParams[":{$k}"] = $v !== '' ? $v : null;
        }

        $stmt->execute($boundParams);
        $lastId = (int)$this->pdo->lastInsertId();

        if (!empty($params['no_kk'])) {
            $this->syncJumlahJiwaByKk($params['no_kk']);
        }

        return $lastId;
    }

    /**
     * Update resident record by ID
     */
    public function update(int $id, array $params, string $oldNoKk = ''): bool
    {
        $setFields = [];
        $boundParams = [':id' => $id];

        foreach ($params as $f => $v) {
            $setFields[] = "{$f} = :{$f}";
            $boundParams[":{$f}"] = $v !== '' ? $v : null;
        }

        $sql = "UPDATE data_penduduk SET " . implode(', ', $setFields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($boundParams);

        $newNoKk = trim($params['no_kk'] ?? '');
        if (!empty($oldNoKk)) {
            $this->syncJumlahJiwaByKk($oldNoKk);
        }
        if (!empty($newNoKk) && $newNoKk !== $oldNoKk) {
            $this->syncJumlahJiwaByKk($newNoKk);
        }

        return true;
    }

    /**
     * Delete resident record by ID
     */
    public function delete(int $id): bool
    {
        $stmtCek = $this->pdo->prepare("SELECT no_kk FROM data_penduduk WHERE id = :id");
        $stmtCek->execute([':id' => $id]);
        $row = $stmtCek->fetch();

        $stmtDel = $this->pdo->prepare("DELETE FROM data_penduduk WHERE id = :id");
        $stmtDel->execute([':id' => $id]);

        if (!empty($row['no_kk'])) {
            $this->syncJumlahJiwaByKk($row['no_kk']);
        }

        return true;
    }

    /**
     * Delete all resident records (Truncate table)
     */
    public function deleteAll(): bool
    {
        $this->pdo->exec("TRUNCATE TABLE data_penduduk");
        return true;
    }

    /**
     * Find resident by ID
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM data_penduduk WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get distinct values for filter dropdowns
     */
    public function getDistinctValues(string $column): array
    {
        $allowed = ['jenis_kelamin', 'dusun', 'desa', 'pekerjaan', 'agama', 'pendidikan', 'golongan_darah', 'status_perkawinan', 'kewarganegaraan'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }

        $sql = "SELECT DISTINCT {$column} FROM data_penduduk WHERE {$column} IS NOT NULL AND {$column} != '' ORDER BY {$column} ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Build WHERE clause and parameters from filter array
     */
    private function buildWhereClause(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if (!empty($filters['search'])) {
            $whereClauses[] = "(nama LIKE :s1 OR no_nik LIKE :s2 OR no_kk LIKE :s3 OR desa LIKE :s4 OR dusun LIKE :s5 OR pekerjaan LIKE :s6 OR tempat_lahir LIKE :s7 OR no_paspor LIKE :s8 OR no_kitap LIKE :s9 OR ayah LIKE :s10 OR ibu LIKE :s11 OR agama LIKE :s12 OR pendidikan LIKE :s13)";
            $term = "%{$filters['search']}%";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
            $params[':s6'] = $term;
            $params[':s7'] = $term;
            $params[':s8'] = $term;
            $params[':s9'] = $term;
            $params[':s10'] = $term;
            $params[':s11'] = $term;
            $params[':s12'] = $term;
            $params[':s13'] = $term;
        }
        if (!empty($filters['jenis_kelamin'])) {
            $whereClauses[] = "jenis_kelamin = :filter_jk";
            $params[':filter_jk'] = $filters['jenis_kelamin'];
        }
        if (!empty($filters['dusun'])) {
            $whereClauses[] = "dusun = :filter_dusun";
            $params[':filter_dusun'] = $filters['dusun'];
        }
        if (!empty($filters['desa'])) {
            $whereClauses[] = "desa = :filter_desa";
            $params[':filter_desa'] = $filters['desa'];
        }
        if (!empty($filters['pekerjaan'])) {
            $whereClauses[] = "pekerjaan = :filter_pekerjaan";
            $params[':filter_pekerjaan'] = $filters['pekerjaan'];
        }
        if (!empty($filters['only_duplicates'])) {
            $whereClauses[] = "(
                (no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') AND TRIM(no_nik) IN (SELECT TRIM(no_nik) FROM data_penduduk WHERE no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_nik) HAVING COUNT(*) > 1))
                OR (no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') AND TRIM(no_kk) IN (SELECT TRIM(no_kk) FROM data_penduduk WHERE no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_kk) HAVING COUNT(*) > 1))
                OR (nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') AND LOWER(TRIM(nama)) IN (SELECT LOWER(TRIM(nama)) FROM data_penduduk WHERE nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') GROUP BY LOWER(TRIM(nama)) HAVING COUNT(*) > 1))
            )";
        }

        $whereSql = !empty($whereClauses) ? " WHERE " . implode(" AND ", $whereClauses) : "";
        return [$whereSql, $params];
    }

    /**
     * Get filtered resident records with pagination
     */
    public function getFilteredPaginated(array $filters, int $limit, int $offset): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        // Count total rows
        $countSql = "SELECT COUNT(*) FROM data_penduduk" . $whereSql;
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalRows = (int)$stmtCount->fetchColumn();

        // Fetch data
        $config = require APP_ROOT . '/config/excel.php';
        $fields = implode(', ', $config['db_field_order']);

        $sql = "SELECT id, {$fields} FROM data_penduduk" . $whereSql . " ORDER BY id ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'data'        => $rows,
            'total_rows'  => $totalRows,
            'total_pages' => (int)ceil($totalRows / max(1, $limit))
        ];
    }

    /**
     * Get all matching records for Export without limit
     */
    public function getAllForExport(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        $config = require APP_ROOT . '/config/excel.php';
        $fields = implode(', ', array_keys($config['excel_headers']));

        $sql = "SELECT {$fields} FROM data_penduduk" . $whereSql . " ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Fetch lookup maps for duplicate NIK, No KK, and Nama across data_penduduk
     */
    public function getDuplicateMaps(): array
    {
        $duplicateNik = $this->pdo->query("SELECT TRIM(no_nik) FROM data_penduduk WHERE no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_nik) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);
        $duplicateKk  = $this->pdo->query("SELECT TRIM(no_kk) FROM data_penduduk WHERE no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_kk) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);
        $duplicateNama = $this->pdo->query("SELECT LOWER(TRIM(nama)) FROM data_penduduk WHERE nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') GROUP BY LOWER(TRIM(nama)) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);

        return [
            'nik'  => array_flip(array_map('trim', $duplicateNik)),
            'kk'   => array_flip(array_map('trim', $duplicateKk)),
            'nama' => array_flip(array_map('mb_strtolower', array_map('trim', $duplicateNama))),
        ];
    }
}

<?php

namespace App\Repositories;

use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

class ResidentRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = DB::connection()->getPdo();
    }

    public function getNextNoUrut(): int
    {
        $max = (int) $this->pdo->query('SELECT MAX(no_urut) FROM penduduks')->fetchColumn();

        return $max > 0 ? $max + 1 : 1;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function getOverallStats(): array
    {
        $totalRecord = (int) $this->pdo->query('SELECT COUNT(*) FROM penduduks')->fetchColumn();
        $totalKk = (int) $this->pdo->query("SELECT COUNT(DISTINCT no_kk) FROM penduduks WHERE no_kk IS NOT NULL AND no_kk != ''")->fetchColumn();
        $totalLaki = (int) $this->pdo->query("SELECT COUNT(*) FROM penduduks WHERE jenis_kelamin = 'Laki-laki'")->fetchColumn();
        $totalPerem = (int) $this->pdo->query("SELECT COUNT(*) FROM penduduks WHERE jenis_kelamin = 'Perempuan'")->fetchColumn();

        return [
            'total_record'    => $totalRecord,
            'total_kk'        => $totalKk,
            'total_laki'      => $totalLaki,
            'total_perempuan' => $totalPerem,
        ];
    }

    public function getStatsByDusun(): array
    {
        $sql = "SELECT
                    COALESCE(NULLIF(dusun, ''), 'Lainnya / Belum Diisi') as dusun_name,
                    COUNT(*) as total_warga,
                    SUM(CASE WHEN jenis_kelamin = 'Laki-laki' THEN 1 ELSE 0 END) as total_laki,
                    SUM(CASE WHEN jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan
                FROM penduduks
                GROUP BY dusun_name
                ORDER BY total_warga DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByPekerjaan(int $limit = 20): array
    {
        $sql = "SELECT
                    COALESCE(NULLIF(pekerjaan, ''), 'BELUM/TIDAK BEKERJA') as nama_pekerjaan,
                    COUNT(*) as total,
                    SUM(CASE WHEN jenis_kelamin = 'Laki-laki' THEN 1 ELSE 0 END) as total_laki,
                    SUM(CASE WHEN jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan
                FROM penduduks
                GROUP BY nama_pekerjaan
                ORDER BY total DESC
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByPendidikan(): array
    {
        $sql = "SELECT
                    COALESCE(NULLIF(pendidikan, ''), 'BELUM / LAINNYA') as nama_pendidikan,
                    COUNT(*) as total
                FROM penduduks
                GROUP BY nama_pendidikan
                ORDER BY total DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByStatusPerkawinan(): array
    {
        $sql = "SELECT
                    COALESCE(NULLIF(status_perkawinan, ''), 'LAINNYA') as status_kawin,
                    COUNT(*) as total
                FROM penduduks
                WHERE status_perkawinan IS NOT NULL AND status_perkawinan != '' AND status_perkawinan != '-'
                GROUP BY status_kawin
                ORDER BY total DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByStatusKeluarga(): array
    {
        $sql = "SELECT
                    COALESCE(NULLIF(status_dalam_keluarga, ''), 'LAINNYA') as status_keluarga,
                    COUNT(*) as total
                FROM penduduks
                GROUP BY status_keluarga
                ORDER BY total DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByAgeGroups(): array
    {
        $driver = DB::getDriverName();
        $ageExpr = $driver === 'sqlite'
            ? "CAST((julianday('now') - julianday(tgl_lahir)) / 365.25 AS INTEGER)"
            : 'TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE())';

        $sql = "SELECT
                    SUM(CASE WHEN ({$ageExpr} BETWEEN 0 AND 5) OR umur BETWEEN 0 AND 5 THEN 1 ELSE 0 END) as balita,
                    SUM(CASE WHEN ({$ageExpr} BETWEEN 6 AND 12) OR umur BETWEEN 6 AND 12 THEN 1 ELSE 0 END) as anak,
                    SUM(CASE WHEN ({$ageExpr} BETWEEN 13 AND 17) OR umur BETWEEN 13 AND 17 THEN 1 ELSE 0 END) as remaja,
                    SUM(CASE WHEN ({$ageExpr} BETWEEN 18 AND 59) OR umur BETWEEN 18 AND 59 THEN 1 ELSE 0 END) as dewasa,
                    SUM(CASE WHEN ({$ageExpr} >= 60) OR umur >= 60 THEN 1 ELSE 0 END) as lansia
                FROM penduduks";
        $res = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'balita'  => (int) ($res['balita'] ?? 0),
            'anak'    => (int) ($res['anak'] ?? 0),
            'remaja'  => (int) ($res['remaja'] ?? 0),
            'dewasa'  => (int) ($res['dewasa'] ?? 0),
            'lansia'  => (int) ($res['lansia'] ?? 0),
        ];
    }

    public function getDbNikMap(array $nikList): array
    {
        $dbNikMap = [];
        $nikList = array_values(array_unique(array_filter($nikList)));

        if (empty($nikList)) {
            return $dbNikMap;
        }

        foreach (array_chunk($nikList, 1000) as $chunk) {
            $inNik = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $this->pdo->prepare("SELECT id_penduduk AS id, penduduks.* FROM penduduks WHERE no_nik IN ($inNik)");
            $stmt->execute($chunk);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dbNikMap[$row['no_nik']] = $row;
            }
        }

        return $dbNikMap;
    }

    public function findByNik(?string $nik): ?array
    {
        if (empty($nik)) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT id_penduduk AS id, penduduks.* FROM penduduks WHERE no_nik = ? LIMIT 1');
        $stmt->execute([$nik]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getKkMembers(string $noKk, ?int $excludeId = null): array
    {
        if (empty($noKk)) {
            return [];
        }
        $sql = 'SELECT id_penduduk AS id, nama, status_dalam_keluarga, dusun FROM penduduks WHERE no_kk = ? '
            . ($excludeId ? 'AND id_penduduk != ' . (int) $excludeId : '')
            . ' ORDER BY id_penduduk ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$noKk]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSameNameResidents(string $nama, ?int $excludeId = null): array
    {
        if (empty($nama)) {
            return [];
        }
        $sql = 'SELECT id_penduduk AS id, nama, no_nik, no_kk, dusun, tgl_lahir FROM penduduks WHERE LOWER(nama) = LOWER(?) '
            . ($excludeId ? 'AND id_penduduk != ' . (int) $excludeId : '')
            . ' ORDER BY id_penduduk ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([trim($nama)]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByNamaAndTgl(string $nama, ?string $tglLahir): ?array
    {
        if (empty($nama) || empty($tglLahir)) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT id_penduduk AS id, penduduks.* FROM penduduks WHERE nama = ? AND tgl_lahir = ? AND tgl_lahir IS NOT NULL LIMIT 1');
        $stmt->execute([$nama, $tglLahir]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function batchSync(array $records, int $chunkSize = 250): int
    {
        if (empty($records)) {
            return 0;
        }

        $driver = DB::getDriverName();
        $now = now()->format('Y-m-d H:i:s');

        return DB::transaction(function () use ($records, $chunkSize, $driver, $now): int {
            $processed = 0;
            $recordsWithNik = [];
            $recordsWithoutNik = [];

            foreach ($records as $record) {
                if (empty($record['nama'])) {
                    continue;
                }
                $nik = !empty($record['no_nik']) ? trim((string) $record['no_nik']) : null;
                if ($nik) {
                    $record['no_nik'] = $nik;
                    $recordsWithNik[] = $record;
                } else {
                    $recordsWithoutNik[] = $record;
                }
            }

            if (!empty($recordsWithNik)) {
                $chunks = array_chunk($recordsWithNik, $chunkSize);
                foreach ($chunks as $chunk) {
                    $placeholders = [];
                    $values = [];

                    foreach ($chunk as $row) {
                        $placeholders[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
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
                        $values[] = $row['alamat'] ?? null;
                        $values[] = $now;
                        $values[] = $now;
                    }

                    $columnsSql = 'no_urut, no_kk, jumlah_jiwa, nama, tempat_lahir, no_nik, umur, tgl_lahir,
                                agama, pendidikan, golongan_darah, status_perkawinan, tanggal_perkawinan,
                                kewarganegaraan, no_paspor, no_kitap, ayah, ibu,
                                status_dalam_keluarga, jenis_kelamin, pekerjaan, dusun, desa, kecamatan, alamat, created_at, updated_at';

                    if ($driver === 'sqlite') {
                        $sql = "INSERT INTO penduduks ({$columnsSql}) VALUES " . implode(', ', $placeholders) . "
                            ON CONFLICT(no_nik) DO UPDATE SET
                                no_urut               = excluded.no_urut,
                                no_kk                 = excluded.no_kk,
                                jumlah_jiwa           = excluded.jumlah_jiwa,
                                nama                  = excluded.nama,
                                tempat_lahir          = excluded.tempat_lahir,
                                umur                  = excluded.umur,
                                tgl_lahir             = excluded.tgl_lahir,
                                agama                 = excluded.agama,
                                pendidikan            = excluded.pendidikan,
                                golongan_darah        = excluded.golongan_darah,
                                status_perkawinan     = excluded.status_perkawinan,
                                tanggal_perkawinan    = excluded.tanggal_perkawinan,
                                kewarganegaraan       = excluded.kewarganegaraan,
                                no_paspor             = excluded.no_paspor,
                                no_kitap              = excluded.no_kitap,
                                ayah                  = excluded.ayah,
                                ibu                   = excluded.ibu,
                                status_dalam_keluarga = excluded.status_dalam_keluarga,
                                jenis_kelamin         = excluded.jenis_kelamin,
                                pekerjaan             = excluded.pekerjaan,
                                dusun                 = excluded.dusun,
                                desa                  = excluded.desa,
                                kecamatan             = excluded.kecamatan,
                                alamat                = COALESCE(excluded.alamat, penduduks.alamat),
                                updated_at            = excluded.updated_at";
                    } else {
                        $sql = "INSERT INTO penduduks ({$columnsSql}) VALUES " . implode(', ', $placeholders) . "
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
                                kecamatan             = VALUES(kecamatan),
                                alamat                = COALESCE(VALUES(alamat), penduduks.alamat),
                                updated_at            = VALUES(updated_at)";
                    }

                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($values);
                    $processed += count($chunk);
                }
            }

            if (!empty($recordsWithoutNik)) {
                $updateStmt = $this->pdo->prepare("UPDATE penduduks SET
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
                    kecamatan             = :kecamatan,
                    alamat                = COALESCE(:alamat, alamat),
                    updated_at            = :updated_at
                    WHERE nama = :nama AND tgl_lahir = :tgl_lahir AND tgl_lahir IS NOT NULL");

                $insertStmt = $this->pdo->prepare("INSERT INTO penduduks (
                    no_urut, no_kk, jumlah_jiwa, nama, tempat_lahir, no_nik, umur, tgl_lahir,
                    agama, pendidikan, golongan_darah, status_perkawinan, tanggal_perkawinan,
                    kewarganegaraan, no_paspor, no_kitap, ayah, ibu,
                    status_dalam_keluarga, jenis_kelamin, pekerjaan, dusun, desa, kecamatan, alamat, created_at, updated_at
                ) VALUES (
                    :no_urut, :no_kk, :jumlah_jiwa, :nama, :tempat_lahir, NULL, :umur, :tgl_lahir,
                    :agama, :pendidikan, :golongan_darah, :status_perkawinan, :tanggal_perkawinan,
                    :kewarganegaraan, :no_paspor, :no_kitap, :ayah, :ibu,
                    :status_dalam_keluarga, :jenis_kelamin, :pekerjaan, :dusun, :desa, :kecamatan, :alamat, :created_at, :updated_at
                )");

                foreach ($recordsWithoutNik as $row) {
                    $baseParams = [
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
                        ':alamat'                => $row['alamat'] ?? null,
                        ':updated_at'            => $now,
                    ];

                    $isUpdated = false;
                    if (!empty($row['tgl_lahir'])) {
                        $updateStmt->execute($baseParams);
                        if ($updateStmt->rowCount() > 0) {
                            $isUpdated = true;
                        }
                    }

                    if (!$isUpdated) {
                        $insertParams = $baseParams;
                        $insertParams[':created_at'] = $now;
                        $insertStmt->execute($insertParams);
                    }
                    $processed++;
                }
            }

            return $processed;
        });
    }

    public function syncSingleRecord(array $record): bool
    {
        return $this->batchSync([$record]) > 0;
    }

    public function syncJumlahJiwaByKk(string $noKk): void
    {
        $noKk = trim($noKk);
        if (empty($noKk)) {
            return;
        }

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM penduduks WHERE no_kk = :no_kk');
        $stmt->execute([':no_kk' => $noKk]);
        $totalJiwa = (int) $stmt->fetchColumn();

        $updateStmt = $this->pdo->prepare('UPDATE penduduks SET jumlah_jiwa = :jumlah_jiwa WHERE no_kk = :no_kk');
        $updateStmt->execute([
            ':jumlah_jiwa' => $totalJiwa,
            ':no_kk'       => $noKk,
        ]);
    }

    public function add(array $params): int
    {
        $now = now()->format('Y-m-d H:i:s');
        $params['created_at'] = $params['created_at'] ?? $now;
        $params['updated_at'] = $params['updated_at'] ?? $now;

        $fields = array_keys($params);
        $placeholders = array_map(fn ($f) => ":{$f}", $fields);

        $sql = 'INSERT INTO penduduks (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->pdo->prepare($sql);

        $boundParams = [];
        foreach ($params as $k => $v) {
            $boundParams[":{$k}"] = $v !== '' ? $v : null;
        }

        $stmt->execute($boundParams);
        $lastId = (int) $this->pdo->lastInsertId();

        if (!empty($params['no_kk'])) {
            $this->syncJumlahJiwaByKk($params['no_kk']);
        }

        return $lastId;
    }

    public function update(int $id, array $params, string $oldNoKk = ''): bool
    {
        $params['updated_at'] = now()->format('Y-m-d H:i:s');
        $setFields = [];
        $boundParams = [':id' => $id];

        foreach ($params as $f => $v) {
            $setFields[] = "{$f} = :{$f}";
            $boundParams[":{$f}"] = $v !== '' ? $v : null;
        }

        $sql = 'UPDATE penduduks SET ' . implode(', ', $setFields) . ' WHERE id_penduduk = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($boundParams);

        $newNoKk = trim((string) ($params['no_kk'] ?? ''));
        if (!empty($oldNoKk)) {
            $this->syncJumlahJiwaByKk($oldNoKk);
        }
        if (!empty($newNoKk) && $newNoKk !== $oldNoKk) {
            $this->syncJumlahJiwaByKk($newNoKk);
        }

        return true;
    }

    public function delete(int $id): bool
    {
        $stmtCek = $this->pdo->prepare('SELECT no_kk FROM penduduks WHERE id_penduduk = :id');
        $stmtCek->execute([':id' => $id]);
        $row = $stmtCek->fetch(PDO::FETCH_ASSOC);

        $stmtDel = $this->pdo->prepare('DELETE FROM penduduks WHERE id_penduduk = :id');
        $stmtDel->execute([':id' => $id]);

        if (!empty($row['no_kk'])) {
            $this->syncJumlahJiwaByKk($row['no_kk']);
        }

        return true;
    }

    public function deleteAll(): bool
    {
        Schema::disableForeignKeyConstraints();
        DB::table('penduduks')->delete();
        Schema::enableForeignKeyConstraints();

        return true;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_penduduk AS id, penduduks.* FROM penduduks WHERE id_penduduk = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getDistinctValues(string $column): array
    {
        $allowed = ['jenis_kelamin', 'dusun', 'desa', 'pekerjaan', 'agama', 'pendidikan', 'golongan_darah', 'status_perkawinan', 'kewarganegaraan', 'status_warga'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }

        $sql = "SELECT DISTINCT {$column} FROM penduduks WHERE {$column} IS NOT NULL AND {$column} != '' ORDER BY {$column} ASC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    private function buildWhereClause(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if (!empty($filters['search'])) {
            $whereClauses[] = '(nama LIKE :s1 OR no_nik LIKE :s2 OR no_kk LIKE :s3 OR desa LIKE :s4 OR dusun LIKE :s5 OR pekerjaan LIKE :s6 OR tempat_lahir LIKE :s7 OR no_paspor LIKE :s8 OR no_kitap LIKE :s9 OR ayah LIKE :s10 OR ibu LIKE :s11 OR agama LIKE :s12 OR pendidikan LIKE :s13)';
            $term = "%{$filters['search']}%";
            for ($i = 1; $i <= 13; $i++) {
                $params[":s{$i}"] = $term;
            }
        }
        if (!empty($filters['jenis_kelamin'])) {
            $whereClauses[] = 'jenis_kelamin = :filter_jk';
            $params[':filter_jk'] = $filters['jenis_kelamin'];
        }
        if (!empty($filters['dusun'])) {
            $whereClauses[] = 'dusun = :filter_dusun';
            $params[':filter_dusun'] = $filters['dusun'];
        }
        if (!empty($filters['desa'])) {
            $whereClauses[] = 'desa = :filter_desa';
            $params[':filter_desa'] = $filters['desa'];
        }
        if (!empty($filters['pekerjaan'])) {
            $whereClauses[] = 'pekerjaan = :filter_pekerjaan';
            $params[':filter_pekerjaan'] = $filters['pekerjaan'];
        }
        if (!empty($filters['status_warga'])) {
            $whereClauses[] = 'status_warga = :filter_status_warga';
            $params[':filter_status_warga'] = $filters['status_warga'];
        }
        if (!empty($filters['only_duplicates'])) {
            $whereClauses[] = "(
                (no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') AND TRIM(no_nik) IN (SELECT val FROM (SELECT TRIM(no_nik) AS val FROM penduduks WHERE no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_nik) HAVING COUNT(*) > 1) AS dup_nik))
                OR (no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') AND TRIM(no_kk) IN (SELECT val FROM (SELECT TRIM(no_kk) AS val FROM penduduks WHERE no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_kk) HAVING COUNT(*) > 1) AS dup_kk))
                OR (nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') AND LOWER(TRIM(nama)) IN (SELECT val FROM (SELECT LOWER(TRIM(nama)) AS val FROM penduduks WHERE nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') GROUP BY LOWER(TRIM(nama)) HAVING COUNT(*) > 1) AS dup_nama))
            )";
        }

        $whereSql = !empty($whereClauses) ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

        return [$whereSql, $params];
    }

    public function getFilteredPaginated(array $filters, int $limit, int $offset): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        $countSql = 'SELECT COUNT(*) FROM penduduks' . $whereSql;
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalRows = (int) $stmtCount->fetchColumn();

        $fields = implode(', ', config('excel.db_field_order'));

        $sql = "SELECT id_penduduk AS id, status_warga, alamat_tujuan_pindah, tanggal_pindah, keterangan_pindah, {$fields} FROM penduduks"
            . $whereSql . ' ORDER BY id_penduduk ASC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data'        => $rows,
            'total_rows'  => $totalRows,
            'total_pages' => (int) ceil($totalRows / max(1, $limit)),
        ];
    }

    public function getAllForExport(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        $fields = implode(', ', array_keys(config('excel.excel_headers')));

        $sql = "SELECT {$fields} FROM penduduks" . $whereSql . ' ORDER BY id_penduduk ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDuplicateMaps(): array
    {
        $duplicateNik = $this->pdo->query("SELECT TRIM(no_nik) FROM penduduks WHERE no_nik IS NOT NULL AND TRIM(no_nik) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_nik) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);
        $duplicateKk = $this->pdo->query("SELECT TRIM(no_kk) FROM penduduks WHERE no_kk IS NOT NULL AND TRIM(no_kk) NOT IN ('', '-', '0', 'N/A') GROUP BY TRIM(no_kk) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);
        $duplicateNama = $this->pdo->query("SELECT LOWER(TRIM(nama)) FROM penduduks WHERE nama IS NOT NULL AND TRIM(nama) NOT IN ('', '-', '0', 'N/A') GROUP BY LOWER(TRIM(nama)) HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);

        return [
            'nik'  => array_flip(array_map('trim', $duplicateNik)),
            'kk'   => array_flip(array_map('trim', $duplicateKk)),
            'nama' => array_flip(array_map('mb_strtolower', array_map('trim', $duplicateNama))),
        ];
    }
}

<?php
// app/admin/magang.php
// CRUD Tempat Magang (PHP native)

/* ========================== HELPERS ========================== */

function mg_parse_date(?string $s): ?string {
    $s = trim((string)$s);
    if ($s === '') return null;

    // normalisasi pemisah
    $s = str_replace('/', '-', $s);

    // coba format umum
    $fmts = ['Y-m-d','d-m-Y','d-m-y','m-d-Y','d M Y'];
    foreach ($fmts as $f) {
        $dt = DateTime::createFromFormat($f, $s);
        if ($dt && $dt->format($f) === $s) {
            return $dt->format('Y-m-d');
        }
    }

    // fallback ke strtotime
    $ts = strtotime($s);
    return $ts ? date('Y-m-d', $ts) : null;
}

function mg_build_where(array $filters, array &$params): string {
    $w = ['1=1'];
    if (!empty($filters['search'])) {
        $w[] = '(m.nama LIKE :kw OR m.alamat LIKE :kw OR m.kab LIKE :kw OR m.provinsi LIKE :kw OR m.telepon LIKE :kw)';
        $params[':kw'] = '%'.trim($filters['search']).'%';
    }
    // filter rentang tanggal (opsional)
    if (!empty($filters['mulai_dari'])) {
        $d = mg_parse_date($filters['mulai_dari']);
        if ($d) { $w[]='(m.tanggal_mulai IS NULL OR m.tanggal_mulai >= :mulai_dari)'; $params[':mulai_dari']=$d; }
    }
    if (!empty($filters['selesai_sampai'])) {
        $d = mg_parse_date($filters['selesai_sampai']);
        if ($d) { $w[]='(m.tanggal_selesai IS NULL OR m.tanggal_selesai <= :selesai_sampai)'; $params[':selesai_sampai']=$d; }
    }
    // filter aktif (1: today di antara mulai–selesai)
    if (isset($filters['aktif']) && $filters['aktif']!=='') {
        $today = date('Y-m-d');
        if ((string)$filters['aktif'] === '1') {
            $w[] = "( (m.tanggal_mulai IS NULL OR m.tanggal_mulai <= :today1)
                      AND (m.tanggal_selesai IS NULL OR m.tanggal_selesai >= :today2) )";
            $params[':today1'] = $today;
            $params[':today2'] = $today;
        } elseif ((string)$filters['aktif'] === '0') {
            $w[] = "( (m.tanggal_mulai IS NOT NULL AND m.tanggal_mulai > :today3)
                   OR (m.tanggal_selesai IS NOT NULL AND m.tanggal_selesai < :today4) )";
            $params[':today3'] = $today;
            $params[':today4'] = $today;
        }
    }
    return implode(' AND ', $w);
}

/* ========================== LISTING ========================== */

function magang_paginate(PDO $pdo, array $filters = [], int $page = 1, int $perPage = 10): array {
    $page    = max(1, $page);
    $perPage = max(1, min(100, $perPage));

    $params = [];
    $where  = mg_build_where($filters, $params);

    // total
    $st = $pdo->prepare("SELECT COUNT(*) FROM magang m WHERE $where");
    $st->execute($params);
    $total  = (int)$st->fetchColumn();
    $pages  = max(1, (int)ceil($total / $perPage));
    $offset = ($page - 1) * $perPage;

    // data
    $sql = "SELECT
                m.id, m.nama, m.alamat, m.kab, m.provinsi, m.telepon,
                m.tanggal_mulai, m.tanggal_selesai
            FROM magang m
            WHERE $where
            ORDER BY m.nama ASC
            LIMIT :l OFFSET :o";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) {
        $st->bindValue($k, $v, is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
    }
    $st->bindValue(':l', $perPage, PDO::PARAM_INT);
    $st->bindValue(':o', $offset,  PDO::PARAM_INT);
    $st->execute();

    return [
        'data'     => $st->fetchAll(),
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => $pages,
        'filters'  => $filters,
    ];
}

function magang_export(PDO $pdo, array $filters = []): array {
    $params = [];
    $where  = mg_build_where($filters, $params);
    $sql = "SELECT
                m.id, m.nama, m.alamat, m.kab, m.provinsi, m.telepon,
                m.tanggal_mulai, m.tanggal_selesai
            FROM magang m
            WHERE $where
            ORDER BY m.nama ASC";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) $st->bindValue($k, $v, is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
    $st->execute();
    return $st->fetchAll();
}

function magang_list(PDO $pdo): array {
    return $pdo->query("SELECT id, nama FROM magang ORDER BY nama")->fetchAll();
}

function magang_find(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT id, nama, alamat, kab, provinsi, telepon, tanggal_mulai, tanggal_selesai
                         FROM magang WHERE id=?");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/* ========================== VALIDASI ========================== */

function magang_validate(array $in): array {
    $err = [];

    $nama   = trim($in['nama']   ?? '');
    $alamat = trim($in['alamat'] ?? '');
    $kab    = trim($in['kab']    ?? '');
    $prov   = trim($in['provinsi'] ?? '');
    $telp   = trim($in['telepon']  ?? '');
    $mulai  = mg_parse_date($in['tanggal_mulai']   ?? null);
    $seles  = mg_parse_date($in['tanggal_selesai'] ?? null);

    if ($nama === '') $err['nama'] = 'Nama tempat magang wajib diisi.';
    if ($telp !== '' && !preg_match('/^[0-9+\-\s()]+$/', $telp)) {
        $err['telepon'] = 'Format telepon tidak valid.';
    }
    if ($mulai && $seles && $mulai > $seles) {
        $err['tanggal'] = 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.';
    }

    return [
        $err,
        [
            'nama'            => $nama,
            'alamat'          => ($alamat !== '' ? $alamat : null),
            'kab'             => ($kab !== '' ? $kab : null),
            'provinsi'        => ($prov !== '' ? $prov : null),
            'telepon'         => ($telp !== '' ? $telp : null),
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $seles,
        ]
    ];
}

/* ========================== CREATE / UPDATE / DELETE ========================== */

function magang_store(PDO $pdo, array $input): array {
    [$errors, $v] = magang_validate($input);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $sql = "INSERT INTO magang (nama, alamat, kab, provinsi, telepon, tanggal_mulai, tanggal_selesai)
            VALUES (?,?,?,?,?,?,?)";
    $st = $pdo->prepare($sql);
    $ok = $st->execute([
        $v['nama'], $v['alamat'], $v['kab'], $v['provinsi'], $v['telepon'],
        $v['tanggal_mulai'], $v['tanggal_selesai']
    ]);
    return [$ok, $ok ? 'Tempat magang berhasil ditambahkan.' : 'Gagal menambahkan data.', $errors];
}

function magang_update(PDO $pdo, int $id, array $input): array {
    if ($id <= 0) return [false, 'ID tidak valid.', ['id'=>'ID tidak valid']];
    [$errors, $v] = magang_validate($input);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $sql = "UPDATE magang
            SET nama=?, alamat=?, kab=?, provinsi=?, telepon=?, tanggal_mulai=?, tanggal_selesai=?
            WHERE id=?";
    $st = $pdo->prepare($sql);
    $ok = $st->execute([
        $v['nama'], $v['alamat'], $v['kab'], $v['provinsi'], $v['telepon'],
        $v['tanggal_mulai'], $v['tanggal_selesai'], $id
    ]);
    return [$ok, $ok ? 'Tempat magang berhasil diperbarui.' : 'Tidak ada perubahan / gagal update.', $errors];
}

function magang_destroy(PDO $pdo, int $id): array {
    if ($id <= 0) return [false, 'ID tidak valid.'];
    try {
        $st = $pdo->prepare("DELETE FROM magang WHERE id=?");
        $ok = $st->execute([$id]);
        return [$ok, $ok ? 'Tempat magang berhasil dihapus.' : 'Gagal menghapus data.'];
    } catch (PDOException $e) {
        // foreign key dipakai oleh mahasiswa.magang_id dll.
        if ($e->getCode() === '23000') {
            return [false, 'Tidak bisa dihapus: data masih dipakai pada entitas lain.'];
        }
        return [false, 'Gagal menghapus: '.$e->getMessage()];
    }
}

<?php

function pembimbing_build_where(array $filters, array &$params): string {
    $w = ['1=1'];
    if (!empty($filters['search'])) {
        $w[] = '(d.nama LIKE :kw OR d.nik LIKE :kw)';
        $params[':kw'] = '%' . trim($filters['search']) . '%';
    }
    if (!empty($filters['prodi_id'])) {
        $w[] = 'd.prodi_id = :prodi_id';
        $params[':prodi_id'] = (int)$filters['prodi_id'];
    }
    return implode(' AND ', $w);
}

function pembimbing_paginate(PDO $pdo, array $filters = [], int $page = 1, int $perPage = 10): array {
    $page    = max(1, $page);
    $perPage = max(1, min(100, $perPage));
    $params  = [];
    $where   = pembimbing_build_where($filters, $params);

    // total
    $st = $pdo->prepare("SELECT COUNT(*) FROM dosen d WHERE $where");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $pages  = max(1, (int)ceil($total / $perPage));
    $offset = ($page - 1) * $perPage;

    // data
    $sql = "SELECT
                d.id, d.user_id, d.prodi_id, d.nik, d.nama, d.gelar_depan, d.gelar_belakang,
                p.nama AS prodi_nama,
                u.username
            FROM dosen d
            LEFT JOIN prodi  p ON p.id = d.prodi_id
            LEFT JOIN users  u ON u.id = d.user_id
            WHERE $where
            ORDER BY d.nama ASC
            LIMIT :l OFFSET :o";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) $st->bindValue($k, $v, is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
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

function pembimbing_find(PDO $pdo, int $id): ?array {
    $sql = "SELECT
                d.id, d.user_id, d.prodi_id, d.nik, d.nama, d.gelar_depan, d.gelar_belakang,
                p.nama AS prodi_nama,
                u.username
            FROM dosen d
            LEFT JOIN prodi  p ON p.id = d.prodi_id
            LEFT JOIN users  u ON u.id = d.user_id
            WHERE d.id = ?";
    $st = $pdo->prepare($sql);
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/* ========================== LOOKUP ========================== */
function prodi_list(PDO $pdo): array {
    return $pdo->query("SELECT id, nama FROM prodi ORDER BY nama")->fetchAll();
}

/* ========================== VALIDASI & HELPERS ========================== */
function pembimbing_exists_nik(PDO $pdo, string $nik, ?int $exceptId = null): bool {
    $nik = trim($nik);
    if ($nik === '') return false;
    if ($exceptId) {
        $st = $pdo->prepare("SELECT 1 FROM dosen WHERE nik = ? AND id <> ? LIMIT 1");
        $st->execute([$nik, $exceptId]);
    } else {
        $st = $pdo->prepare("SELECT 1 FROM dosen WHERE nik = ? LIMIT 1");
        $st->execute([$nik]);
    }
    return (bool)$st->fetchColumn();
}
function user_exists_username(PDO $pdo, string $username, ?int $ignoreUserId = null): bool {
    $username = trim($username);
    if ($username === '') return false;
    if ($ignoreUserId) {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE username = ? AND id <> ? LIMIT 1");
        $st->execute([$username, $ignoreUserId]);
    } else {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE username = ? LIMIT 1");
        $st->execute([$username]);
    }
    return (bool)$st->fetchColumn();
}
function username_from_nik_unique(PDO $pdo, string $nik, ?int $ignoreUserId = null): string {
    $base = strtolower(preg_replace('/[^a-z0-9]/i', '', $nik)) ?: 'user';
    $u = $base; $i = 1;
    while (user_exists_username($pdo, $u, $ignoreUserId)) { $u = $base . $i; $i++; }
    return $u;
}
function pembimbing_validate(array $in, PDO $pdo, ?int $exceptId = null): array {
    $err = [];
    $prodi_id       = (int)($in['prodi_id'] ?? 0);
    $nik            = trim($in['nik']  ?? '');
    $nama           = trim($in['nama'] ?? '');
    $gelar_depan    = trim((string)($in['gelar_depan']    ?? ''));
    $gelar_belakang = trim((string)($in['gelar_belakang'] ?? ''));

    if ($prodi_id <= 0) $err['prodi_id'] = 'Prodi wajib dipilih.';
    if ($nik === '')    $err['nik']      = 'NIK wajib diisi.';
    if ($nama === '')   $err['nama']     = 'Nama wajib diisi.';
    if (mb_strlen($nik) > 100) $err['nik'] = 'NIK maksimal 100 karakter.';
    if (mb_strlen($gelar_depan) > 50) $err['gelar_depan'] = 'Maks 50 karakter.';
    if (mb_strlen($gelar_belakang) > 50) $err['gelar_belakang'] = 'Maks 50 karakter.';

    if ($nik !== '' && pembimbing_exists_nik($pdo, $nik, $exceptId)) {
        $err['nik'] = 'NIK sudah terpakai.';
    }

    return [$err, compact('prodi_id','nik','nama','gelar_depan','gelar_belakang')];
}

/* ========================== CREATE / STORE ========================== */
function pembimbing_store(PDO $pdo, array $input): array {
    [$errors, $v] = pembimbing_validate($input, $pdo, null);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $username = username_from_nik_unique($pdo, $v['nik'], null);
    $password = password_hash('dosen', PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // users (tanpa email)
        $st = $pdo->prepare("INSERT INTO users (username, password_hash, role)
                             VALUES (?,?,?)");
        $ok = $st->execute([$username, $password, 'dosen']);
        if (!$ok) throw new RuntimeException('Gagal membuat user.');
        $userId = (int)$pdo->lastInsertId();

        // dosen
        $st = $pdo->prepare("INSERT INTO dosen (user_id, prodi_id, nik, nama, gelar_depan, gelar_belakang)
                             VALUES (?,?,?,?,?,?)");
        $ok = $st->execute([
            $userId, $v['prodi_id'], $v['nik'], $v['nama'],
            ($v['gelar_depan']    !== '' ? $v['gelar_depan']    : null),
            ($v['gelar_belakang'] !== '' ? $v['gelar_belakang'] : null),
        ]);
        if (!$ok) throw new RuntimeException('Gagal membuat data dosen.');

        $pdo->commit();
        return [true, 'Dosen pembimbing + akun user dibuat (username = NIK, password awal = "dosen").', []];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Transaksi gagal: ' . $e->getMessage(), []];
    }
}

/* ========================== UPDATE ========================== */
function pembimbing_update(PDO $pdo, int $id, array $input, bool $resetPassword = false): array {
    $current = pembimbing_find($pdo, $id);
    if (!$current) return [false, 'Data tidak ditemukan.', ['id'=>'Data tidak ditemukan']];
    $userId = (int)($current['user_id'] ?? 0);

    [$errors, $v] = pembimbing_validate($input, $pdo, $id);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $username = username_from_nik_unique($pdo, $v['nik'], $userId ?: null);

    try {
        $pdo->beginTransaction();

        if ($userId) {
            $set = "username = :username";
            if ($resetPassword) $set .= ", password_hash = :phash";
            $sql = "UPDATE users SET $set WHERE id = :id";
            $st  = $pdo->prepare($sql);
            $st->bindValue(':username', $username);
            if ($resetPassword) $st->bindValue(':phash', password_hash('dosen', PASSWORD_DEFAULT));
            $st->bindValue(':id', $userId, PDO::PARAM_INT);
            $st->execute();

            // set role (kalau kolom role ada)
            $pdo->prepare("UPDATE users SET role='dosen' WHERE id=?")->execute([$userId]);
        }

        $st = $pdo->prepare("UPDATE dosen
                             SET prodi_id=:prodi, nik=:nik, nama=:nama,
                                 gelar_depan=:gd, gelar_belakang=:gb
                             WHERE id=:id");
        $st->execute([
            ':prodi' => $v['prodi_id'],
            ':nik'   => $v['nik'],
            ':nama'  => $v['nama'],
            ':gd'    => ($v['gelar_depan']    !== '' ? $v['gelar_depan']    : null),
            ':gb'    => ($v['gelar_belakang'] !== '' ? $v['gelar_belakang'] : null),
            ':id'    => $id,
        ]);

        $pdo->commit();
        $msg = 'Dosen pembimbing diperbarui' . ($resetPassword ? ' (password direset ke default).' : '.');
        return [true, $msg, []];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Gagal update: ' . $e->getMessage(), []];
    }
}

/* ========================== DELETE ========================== */
function pembimbing_destroy(PDO $pdo, int $id): array {
    try {
        $st = $pdo->prepare("DELETE FROM dosen WHERE id=?");
        $ok = $st->execute([$id]);
        return [$ok, $ok ? 'Dosen pembimbing berhasil dihapus.' : 'Gagal menghapus.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return [false, 'Tidak bisa dihapus: data terkait masih digunakan.'];
        }
        return [false, 'Gagal menghapus: ' . $e->getMessage()];
    }
}

function pembimbing_export(PDO $pdo, array $filters = []): array {
    $params = [];
    $where  = pembimbing_build_where($filters, $params);
    $sql = "SELECT
              d.nik, d.nama, d.gelar_depan, d.gelar_belakang,
              p.nama AS prodi_nama,
              u.username
            FROM dosen d
            LEFT JOIN prodi p ON p.id = d.prodi_id
            LEFT JOIN users u ON u.id = d.user_id
            WHERE $where
            ORDER BY d.nama ASC";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) $st->bindValue($k, $v, is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
    $st->execute();
    return $st->fetchAll();
}


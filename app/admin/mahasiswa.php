<?php
// app/admin/mahasiswa.php
// CRUD Mahasiswa (PHP native) — tanpa kolom email

/* ========================== LIST & FIND ========================== */

/** filters: ['search','prodi_id','magang_id','semester','dosen_id'] */
function mhs_build_where(array $filters, array &$params): string {
    $w = ['1=1'];
    if (!empty($filters['search'])) {
        $w[] = '(m.nama LIKE :kw OR m.nim LIKE :kw)';
        $params[':kw'] = '%' . trim($filters['search']) . '%';
    }
    if (!empty($filters['prodi_id'])) {
        $w[] = 'm.prodi_id = :prodi_id'; $params[':prodi_id'] = (int)$filters['prodi_id'];
    }
    if (!empty($filters['magang_id'])) {
        $w[] = 'm.magang_id = :magang_id'; $params[':magang_id'] = (int)$filters['magang_id'];
    }
    if (!empty($filters['semester'])) {
        $w[] = 'm.semester = :semester';   $params[':semester'] = (int)$filters['semester'];
    }
    if (!empty($filters['dosen_id'])) {
        $w[] = 'm.dosen_id = :dosen_id'; $params[':dosen_id'] = (int)$filters['dosen_id'];
    }
    return implode(' AND ', $w);
}

/** Paginate daftar mahasiswa (join prodi/magang/dosen & users.username) */
function mahasiswa_paginate(PDO $pdo, array $filters = [], int $page = 1, int $perPage = 10): array {
    $page    = max(1, $page);
    $perPage = max(1, min(100, $perPage));

    $params = [];
    $where  = mhs_build_where($filters, $params);

    // total
    $sqlCount = "SELECT COUNT(*) FROM mahasiswa m WHERE $where";
    $st = $pdo->prepare($sqlCount); $st->execute($params);
    $total = (int)$st->fetchColumn();

    $pages  = (int)ceil($total / $perPage);
    $offset = ($page - 1) * $perPage;

    // data
    $sql = "SELECT 
                m.id, m.user_id, m.prodi_id, m.magang_id, m.dosen_id,
                m.nim, m.nama, m.semester,
                p.nama AS prodi_nama,
                g.nama AS magang_nama,
                b.nama AS dosen_nama,
                u.username
            FROM mahasiswa m
            LEFT JOIN prodi  p ON p.id = m.prodi_id
            LEFT JOIN magang g ON g.id = m.magang_id
            LEFT JOIN dosen  b ON b.id = m.dosen_id
            LEFT JOIN users  u ON u.id = m.user_id
            WHERE $where
            ORDER BY m.nama ASC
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
        'pages'    => max(1, $pages),
        'filters'  => $filters,
    ];
}

/** Ambil satu mahasiswa (join prodi/magang/dosen & users.username) */
function mahasiswa_find(PDO $pdo, int $id): ?array {
    $sql = "SELECT 
                m.id, m.user_id, m.prodi_id, m.magang_id, m.dosen_id,
                m.nim, m.nama, m.semester,
                p.nama AS prodi_nama,
                g.nama AS magang_nama,
                b.nama AS dosen_nama,
                u.username
            FROM mahasiswa m
            LEFT JOIN prodi  p ON p.id = m.prodi_id
            LEFT JOIN magang g ON g.id = m.magang_id
            LEFT JOIN dosen  b ON b.id = m.dosen_id
            LEFT JOIN users  u ON u.id = m.user_id
            WHERE m.id = ?";
    $st = $pdo->prepare($sql); $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Data untuk export (tanpa paginate), hormati filter */
function mahasiswa_export(PDO $pdo, array $filters = []): array {
    $params = [];
    $where  = mhs_build_where($filters, $params);
    $sql = "SELECT 
                m.id, m.nim, m.nama, m.semester,
                p.nama AS prodi_nama,
                g.nama AS magang_nama,
                b.nama AS dosen_nama
            FROM mahasiswa m
            LEFT JOIN prodi  p ON p.id = m.prodi_id
            LEFT JOIN magang g ON g.id = m.magang_id
            LEFT JOIN dosen  b ON b.id = m.dosen_id
            WHERE $where
            ORDER BY m.nama ASC";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) $st->bindValue($k, $v, is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
    $st->execute();
    return $st->fetchAll();
}

/* ========================== LOOKUP LIST ========================== */

function prodi_list(PDO $pdo): array {
    return $pdo->query("SELECT id, nama FROM prodi ORDER BY nama")->fetchAll();
}
function magang_list(PDO $pdo): array {
    return $pdo->query("SELECT id, nama FROM magang ORDER BY nama")->fetchAll();
}
function dosen_list(PDO $pdo): array {
    return $pdo->query("SELECT id, nama FROM dosen ORDER BY nama")->fetchAll();
}

/* ========================== VALIDASI & HELPER ========================== */

function mhs_exists_nim(PDO $pdo, string $nim, ?int $exceptId = null): bool {
    $nim = trim($nim);
    if ($exceptId) {
        $st = $pdo->prepare("SELECT 1 FROM mahasiswa WHERE nim = ? AND id <> ? LIMIT 1");
        $st->execute([$nim, $exceptId]);
    } else {
        $st = $pdo->prepare("SELECT 1 FROM mahasiswa WHERE nim = ? LIMIT 1");
        $st->execute([$nim]);
    }
    return (bool)$st->fetchColumn();
}
function user_exists_username(PDO $pdo, string $username, ?int $exceptUserId = null): bool {
    $username = trim($username);
    if ($exceptUserId) {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE username = ? AND id <> ? LIMIT 1");
        $st->execute([$username, $exceptUserId]);
    } else {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE username = ? LIMIT 1");
        $st->execute([$username]);
    }
    return (bool)$st->fetchColumn();
}

/** buat username unik dari NIM (lowercase, alnum). */
function username_from_nim_unique(PDO $pdo, string $nim, ?int $ignoreUserId = null): string {
    $base = strtolower(preg_replace('/[^a-z0-9]/i', '', $nim)) ?: 'user';
    $u = $base; $i = 1;
    while (user_exists_username($pdo, $u, $ignoreUserId)) { $u = $base . $i; $i++; }
    return $u;
}

/** Validasi input store/update (tanpa email) */
function mhs_validate(array $in, PDO $pdo, ?int $exceptId = null): array {
    $err = [];

    $prodi_id = (int)($in['prodi_id'] ?? 0);
    $magang_id = isset($in['magang_id']) ? (int)$in['magang_id'] : null;
    $dosen_id  = isset($in['dosen_id'])  ? (int)$in['dosen_id']  : null;
    $nim       = trim($in['nim']  ?? '');
    $nama      = trim($in['nama'] ?? '');
    $semester  = (int)($in['semester'] ?? 0);

    if ($prodi_id <= 0)              $err['prodi_id'] = 'Prodi wajib dipilih.';
    if ($nim === '')                 $err['nim'] = 'NIM wajib diisi.';
    if ($nama === '')                $err['nama'] = 'Nama wajib diisi.';
    if ($semester < 1 || $semester > 14) $err['semester'] = 'Semester 1–14.';

    if ($nim !== '' && mhs_exists_nim($pdo, $nim, $exceptId)) {
        $err['nim'] = 'NIM sudah terpakai.';
    }

    return [$err, compact('prodi_id','magang_id','dosen_id','nim','nama','semester')];
}

/* ========================== CREATE / STORE ========================== */

/**
 * Buat user (username=NIM, password default "mahasiswa", role="mahasiswa")
 * + buat record mahasiswa. TANPA email.
 */
function mahasiswa_store(PDO $pdo, array $input): array {
    [$errors, $v] = mhs_validate($input, $pdo, null);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $username = username_from_nim_unique($pdo, $v['nim'], null);
    $password = password_hash('mahasiswa', PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // insert user (tanpa email)
        $st = $pdo->prepare("INSERT INTO users (username, password_hash, role)
                             VALUES (?,?,?)");
        $ok = $st->execute([$v['nama'], $username, $password, 'mahasiswa']);
        if (!$ok) throw new RuntimeException('Gagal membuat user.');

        $userId = (int)$pdo->lastInsertId();

        // insert mahasiswa
        $st = $pdo->prepare("INSERT INTO mahasiswa (user_id, prodi_id, magang_id, dosen_id, nim, nama, semester)
                             VALUES (?,?,?,?,?,?,?)");
        $ok = $st->execute([
            $userId, $v['prodi_id'], $v['magang_id'], $v['dosen_id'],
            $v['nim'], $v['nama'], $v['semester']
        ]);
        if (!$ok) throw new RuntimeException('Gagal membuat data mahasiswa.');

        $pdo->commit();
        return [true, 'Mahasiswa + user dibuat (username = NIM, password awal = "mahasiswa").', []];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Transaksi gagal: ' . $e->getMessage(), []];
    }
}

/* ========================== UPDATE ========================== */

/** Update mahasiswa & user terkait. $resetPassword=true untuk reset password. */
function mahasiswa_update(PDO $pdo, int $id, array $input, bool $resetPassword = false): array {
    $current = mahasiswa_find($pdo, $id);
    if (!$current) return [false, 'Data tidak ditemukan.', ['id'=>'Data tidak ditemukan']];

    $userId = (int)($current['user_id'] ?? 0);

    [$errors, $v] = mhs_validate($input, $pdo, $id);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $username = username_from_nim_unique($pdo, $v['nim'], $userId ?: null);

    try {
        $pdo->beginTransaction();

        if ($userId) {
            // update users (tanpa email)
            $set = "username = :username";
            if ($resetPassword) $set .= ", password_hash = :phash";
            $sql = "UPDATE users SET $set WHERE id = :id";
            $st = $pdo->prepare($sql);
            $st->bindValue(':username', $username);
            if ($resetPassword) $st->bindValue(':phash', password_hash('mahasiswa', PASSWORD_DEFAULT));
            $st->bindValue(':id', $userId, PDO::PARAM_INT);
            $st->execute();

            // pastikan role (kalau kolom role dipakai)
            $pdo->prepare("UPDATE users SET role='mahasiswa' WHERE id=?")->execute([$userId]);
        }

        // update mahasiswa
        $st = $pdo->prepare("UPDATE mahasiswa
                             SET prodi_id=:prodi, magang_id=:magang, dosen_id=:dosen,
                                 nim=:nim, nama=:nama, semester=:smt
                             WHERE id=:id");
        $st->execute([
            ':prodi'  => $v['prodi_id'],
            ':magang' => $v['magang_id'],
            ':dosen'  => $v['dosen_id'],
            ':nim'    => $v['nim'],
            ':nama'   => $v['nama'],
            ':smt'    => $v['semester'],
            ':id'     => $id,
        ]);

        $pdo->commit();
        $msg = 'Mahasiswa diperbarui' . ($resetPassword ? ' (password direset).' : '.');
        return [true, $msg, []];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Gagal update: ' . $e->getMessage(), []];
    }
}

/* ========================== DELETE ========================== */

function mahasiswa_destroy(PDO $pdo, int $id): array {
    try {
        $st = $pdo->prepare("DELETE FROM mahasiswa WHERE id=?");
        $ok = $st->execute([$id]);
        return [$ok, $ok ? 'Mahasiswa berhasil dihapus.' : 'Gagal menghapus.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return [false, 'Tidak bisa dihapus: data terkait masih digunakan.'];
        }
        return [false, 'Gagal menghapus: ' . $e->getMessage()];
    }
}

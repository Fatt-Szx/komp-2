<?php
// app/admin/prodi.php
// CRUD Prodi untuk tabel: prodi(id INT AI PK, nama VARCHAR UNIQUE, deskripsi TEXT NULL)

function prodi_paginate(PDO $pdo, int $page = 1, int $perPage = 10, string $q = ''): array {
    $page    = max(1, $page);
    $perPage = max(1, min(100, $perPage));
    $q       = trim($q);

    // hitung total (dengan filter q pada nama/deskripsi)
    $where  = '1=1';
    $params = [];
    if ($q !== '') {
        $where .= ' AND (nama LIKE :kw OR deskripsi LIKE :kw)';
        $params[':kw'] = "%{$q}%";
    }

    $st = $pdo->prepare("SELECT COUNT(*) FROM prodi WHERE $where");
    $st->execute($params);
    $total  = (int)$st->fetchColumn();
    $pages  = (int)ceil($total / $perPage);
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT id, nama, COALESCE(deskripsi,'') AS deskripsi
            FROM prodi
            WHERE $where
            ORDER BY nama ASC
            LIMIT :l OFFSET :o";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) $st->bindValue($k, $v, PDO::PARAM_STR);
    $st->bindValue(':l', $perPage, PDO::PARAM_INT);
    $st->bindValue(':o', $offset,  PDO::PARAM_INT);
    $st->execute();

    return [
        'data'     => $st->fetchAll(),
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => max(1, $pages),
        'q'        => $q,
    ];
}

function prodi_all(PDO $pdo): array {
    return $pdo->query("SELECT id, nama, COALESCE(deskripsi,'') AS deskripsi FROM prodi ORDER BY nama")->fetchAll();
}

function prodi_find(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT id, nama, COALESCE(deskripsi,'') AS deskripsi FROM prodi WHERE id=?");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function prodi_exists_by_name(PDO $pdo, string $nama, ?int $exceptId = null): bool {
    $nama = trim($nama);
    if ($exceptId) {
        $st = $pdo->prepare("SELECT 1 FROM prodi WHERE nama = ? AND id <> ? LIMIT 1");
        $st->execute([$nama, $exceptId]);
    } else {
        $st = $pdo->prepare("SELECT 1 FROM prodi WHERE nama = ? LIMIT 1");
        $st->execute([$nama]);
    }
    return (bool)$st->fetchColumn();
}

/** Validasi: nama required+unique+<=255, deskripsi nullable */
function prodi_validate(array $input, PDO $pdo, ?int $exceptId = null): array {
    $errors    = [];
    $nama      = trim($input['nama'] ?? '');
    $deskripsi = trim((string)($input['deskripsi'] ?? ''));

    if ($nama === '') {
        $errors['nama'] = 'Nama wajib diisi.';
    } elseif (mb_strlen($nama) > 255) {
        $errors['nama'] = 'Nama maksimal 255 karakter.';
    } elseif (prodi_exists_by_name($pdo, $nama, $exceptId)) {
        $errors['nama'] = 'Nama sudah dipakai.';
    }

    // TEXT MySQL bisa panjang, tapi tetap batasi wajar (opsional)
    if ($deskripsi !== '' && mb_strlen($deskripsi) > 65535) {
        $errors['deskripsi'] = 'Deskripsi terlalu panjang.';
    }

    return [$errors, $nama, ($deskripsi === '' ? null : $deskripsi)];
}

/** CREATE */
function prodi_store(PDO $pdo, array $input): array {
    [$errors, $nama, $deskripsi] = prodi_validate($input, $pdo, null);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $st = $pdo->prepare("INSERT INTO prodi(nama, deskripsi) VALUES(?, ?)");
    $ok = $st->execute([$nama, $deskripsi]);
    return [$ok, $ok ? 'Program Studi berhasil ditambahkan.' : 'Gagal menambahkan data.', []];
}

/** UPDATE */
function prodi_update(PDO $pdo, int $id, array $input): array {
    if (!$id) return [false, 'ID tidak valid.', ['id' => 'ID tidak valid']];
    [$errors, $nama, $deskripsi] = prodi_validate($input, $pdo, $id);
    if ($errors) return [false, 'Validasi gagal.', $errors];

    $st = $pdo->prepare("UPDATE prodi SET nama = ?, deskripsi = ? WHERE id = ?");
    $ok = $st->execute([$nama, $deskripsi, $id]);
    return [$ok, $ok ? 'Program Studi berhasil diperbarui.' : 'Tidak ada perubahan / gagal update.', []];
}

/** DELETE */
function prodi_destroy(PDO $pdo, int $id): array {
    if (!$id) return [false, 'ID tidak valid.'];
    try {
        $st = $pdo->prepare("DELETE FROM prodi WHERE id = ?");
        $ok = $st->execute([$id]);
        return [$ok, $ok ? 'Program Studi berhasil dihapus.' : 'Gagal menghapus data.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return [false, 'Tidak bisa dihapus: masih dipakai di data lain.'];
        }
        return [false, 'Gagal menghapus: '.$e->getMessage()];
    }
}


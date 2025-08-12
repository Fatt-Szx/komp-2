<?php
require __DIR__ . '/db.php'; // pakai $pdo dari db.php

header('Content-Type: text/plain; charset=utf-8');

try {
    // 1) Cek koneksi + info dasar
    $serverVer = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    $dbName    = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $now       = $pdo->query("SELECT NOW()")->fetchColumn();
    echo "✅ Koneksi OK\n";
    echo "Server Version : $serverVer\n";
    echo "Database Aktif : $dbName\n";
    echo "Waktu Server   : $now\n\n";

    // 2) Lihat daftar tabel
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Daftar Tabel (".count($tables)."):\n";
    echo $tables ? ' - '.implode("\n - ", $tables)."\n\n" : " (belum ada tabel)\n\n";

    // 3) Uji tulis-baca (bikin tabel sementara, insert, select, drop)
    $tmp = '_ping_'.str_replace('.', '_', uniqid('', true));
    $pdo->exec("CREATE TABLE `$tmp` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        note VARCHAR(50),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $st = $pdo->prepare("INSERT INTO `$tmp` (note) VALUES (?)");
    $st->execute(['hello-db']);
    $st->execute(['second-row']);

    $cnt = $pdo->query("SELECT COUNT(*) FROM `$tmp`")->fetchColumn();
    echo "Uji tulis-baca: INSERT OK, row count = $cnt\n";

    $pdo->exec("DROP TABLE `$tmp`");
    echo "Tabel sementara sudah dihapus.\n";
} catch (Throwable $e) {
    echo "❌ Gagal: ".$e->getMessage()."\n";
}

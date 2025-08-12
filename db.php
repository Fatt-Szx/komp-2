<?php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'komp_2';
$DB_USER = 'root';
$DB_PASS = '';
$DB_CHAR = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=$DB_CHAR",
        $DB_USER, $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->prepare("SET time_zone = :tz")->execute([':tz' => '+07:00']);
} catch (PDOException $e) {
    die("Koneksi DB gagal: " . $e->getMessage());
}

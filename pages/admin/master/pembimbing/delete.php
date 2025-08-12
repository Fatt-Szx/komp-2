<?php
require_once __DIR__ . '/../../../../app/admin/pembimbing.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ?m=admin&p=master.pembimbing'); exit;
}
if (function_exists('csrf_verify') && !csrf_verify()) {
  $_SESSION['error'] = 'Sesi kedaluwarsa. Coba lagi.'; header('Location: ?m=admin&p=master.pembimbing'); exit;
}

$id = (int)($_POST['id'] ?? 0);
[$ok, $msg] = pembimbing_destroy($pdo, $id);

$_SESSION[$ok ? 'success' : 'error'] = $msg ?: ($ok ? 'Berhasil' : 'Gagal');
header('Location: ?m=admin&p=master.pembimbing'); exit;

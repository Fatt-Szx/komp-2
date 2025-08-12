<?php
require_once __DIR__ . '/../../../../app/admin/pembimbing.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ?m=admin&p=master.pembimbing.create'); exit;
}
if (function_exists('csrf_verify') && !csrf_verify()) {
  $_SESSION['error'] = 'Sesi kedaluwarsa. Coba lagi.'; header('Location: ?m=admin&p=master.pembimbing.create'); exit;
}

[$ok, $msg, $errors] = pembimbing_store($pdo, $_POST);
if ($ok) {
  $_SESSION['success'] = $msg;
  header('Location: ?m=admin&p=master.pembimbing'); exit;
}

$_SESSION['error']  = $msg ?: 'Gagal menyimpan.';
$_SESSION['errors'] = $errors;
$_SESSION['old']    = $_POST;
header('Location: ?m=admin&p=master.pembimbing.create'); exit;

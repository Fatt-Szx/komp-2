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
$reset = !empty($_POST['reset_password']);

[$ok, $msg, $errors] = pembimbing_update($pdo, $id, $_POST, $reset);
if ($ok) {
  $_SESSION['success'] = $msg;
  header('Location: ?m=admin&p=master.pembimbing'); exit;
}

$_SESSION['error']  = $msg ?: 'Gagal memperbarui.';
$_SESSION['errors'] = $errors;
$_SESSION['old']    = $_POST;
header('Location: ?m=admin&p=master.pembimbing.edit&id='.(int)$id); exit;

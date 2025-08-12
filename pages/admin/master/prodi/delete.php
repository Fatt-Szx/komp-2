<?php
require_once __DIR__ . '/../../../../app/admin/prodi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
  header('Location:?m=admin&p=master.prodi'); exit;
}

$id = (int)($_POST['id'] ?? 0);
[$ok,$msg] = prodi_destroy($pdo, $id);
$_SESSION['success'] = $ok ? $msg : 'Gagal menghapus data.';
header('Location:?m=admin&p=master.prodi'); exit;

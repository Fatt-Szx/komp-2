<?php
require_once __DIR__ . '/../../../../app/admin/prodi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
  header('Location:?m=admin&p=master.prodi'); exit;
}

$id = (int)($_POST['id'] ?? 0);
[$ok,$msg,$errors] = prodi_update($pdo, $id, $_POST);

if ($ok) {
  $_SESSION['success'] = $msg;
  header('Location:?m=admin&p=master.prodi'); exit;
}
$_SESSION['error']  = 'Periksa input Anda.';
$_SESSION['errors'] = $errors;
$_SESSION['old']    = ['nama'=>($_POST['nama']??''), 'deskripsi'=>($_POST['deskripsi']??'')];
header('Location:?m=admin&p=master.prodi.edit&id=' . $id); exit;

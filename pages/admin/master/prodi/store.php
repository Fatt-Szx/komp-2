<?php
require_once __DIR__ . '/../../../../app/admin/prodi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
  header('Location:?m=admin&p=master.prodi'); exit;
}

[$ok, $msg, $errors] = prodi_store($pdo, $_POST);

if ($ok) {
  $_SESSION['success'] = $msg;                 // flash sukses
  header('Location:?m=admin&p=master.prodi');  // kembali ke index
  exit;
}

$_SESSION['error']  = 'Periksa input Anda.';
$_SESSION['errors'] = $errors;
$_SESSION['old']    = [
  'nama'      => $_POST['nama']      ?? '',
  'deskripsi' => $_POST['deskripsi'] ?? '',
];

header('Location:?m=admin&p=master.prodi.create');
exit;

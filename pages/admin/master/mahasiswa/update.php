<?php
// pages/admin/master/mahasiswa/update.php
require_once __DIR__ . '/../../../../app/admin/mahasiswa.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
  header('Location:?m=admin&p=master.mahasiswa'); exit;
}

$id = (int)($_POST['id'] ?? 0);
$reset = !empty($_POST['reset_password']); // checkbox

[$ok, $msg, $errors] = mahasiswa_update($pdo, $id, $_POST, $reset);

if ($ok) {
  $_SESSION['success'] = $msg;
  header('Location:?m=admin&p=master.mahasiswa'); exit;
}

$_SESSION['error']  = 'Periksa input Anda.';
$_SESSION['errors'] = $errors;
$_SESSION['old']    = [
  'nim'           => $_POST['nim']           ?? '',
  'nama'          => $_POST['nama']          ?? '',
  'prodi_id'      => $_POST['prodi_id']      ?? '',
  'dosen_id' => $_POST['dosen_id'] ?? '',
  'magang_id'     => $_POST['magang_id']     ?? '',
  'semester'      => $_POST['semester']      ?? '',
  'email'         => $_POST['email']         ?? '',
];
header('Location:?m=admin&p=master.mahasiswa.edit&id=' . $id); exit;

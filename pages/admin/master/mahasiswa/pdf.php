<?php
// pages/admin/master/mahasiswa/pdf.php
require_once __DIR__ . '/../../../../app/admin/mahasiswa.php';

$title        = 'Laporan Mahasiswa';
$generated_at = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

// ambil filter dari query agar laporan mengikuti filter index
$filters = [
  'search'        => trim($_GET['search'] ?? ''),
  'prodi_id'      => $_GET['prodi_id']      ?? '',
  'magang_id'     => $_GET['magang_id']     ?? '',
  'semester'      => $_GET['semester']      ?? '',
  'pembimbing_id' => $_GET['pembimbing_id'] ?? '',
];

// data tanpa paginate
$rows = mahasiswa_export($pdo, $filters);

// label untuk ringkasan filter (opsional)
function mh_filter_labels(PDO $pdo, array $f): array {
  $out = [];
  if ($f['search']   !== '') $out[] = 'Cari: ' . htmlspecialchars($f['search']);
  if ($f['semester'] !== '') $out[] = 'Semester: ' . (int)$f['semester'];

  if ($f['prodi_id'] !== '') {
    $st=$pdo->prepare("SELECT nama FROM prodi WHERE id=?"); $st->execute([(int)$f['prodi_id']]);
    if ($n=$st->fetchColumn()) $out[] = 'Prodi: ' . htmlspecialchars($n);
  }
  if ($f['magang_id'] !== '') {
    $st=$pdo->prepare("SELECT nama FROM magang WHERE id=?"); $st->execute([(int)$f['magang_id']]);
    if ($n=$st->fetchColumn()) $out[] = 'Tempat Magang: ' . htmlspecialchars($n);
  }
  if ($f['pembimbing_id'] !== '') {
    $st=$pdo->prepare("SELECT nama FROM pembimbing WHERE id=?"); $st->execute([(int)$f['pembimbing_id']]);
    if ($n=$st->fetchColumn()) $out[] = 'Pembimbing: ' . htmlspecialchars($n);
  }
  return $out;
}
$filterLabels = mh_filter_labels($pdo, $filters);

// partial tabel yang akan disisipkan oleh layouts/pdf.php
$content_view = __DIR__ . '/_table_pdf.php';

// render pakai layout PDF umum
include __DIR__ . '/../../../layouts/pdf.php';

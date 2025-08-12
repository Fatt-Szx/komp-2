<?php
// pages/admin/master/pembimbing/pdf.php
require_once __DIR__ . '/../../../../app/admin/pembimbing.php';

$title        = 'Laporan Dosen Pembimbing';
$generated_at = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

$filters = [
  'search'   => trim($_GET['search'] ?? ''),
  'prodi_id' => $_GET['prodi_id'] ?? '',
];

$rows = pembimbing_export($pdo, $filters);

// labels
$filterLabels = [];
if ($filters['search'] !== '') $filterLabels[] = 'Cari: ' . htmlspecialchars($filters['search']);
if ($filters['prodi_id'] !== '') {
  $st=$pdo->prepare("SELECT nama FROM prodi WHERE id=?"); $st->execute([(int)$filters['prodi_id']]);
  if ($n=$st->fetchColumn()) $filterLabels[] = 'Prodi: ' . htmlspecialchars($n);
}

$content_view = __DIR__ . '/_table_pdf.php';
include __DIR__ . '/../../../layouts/pdf.php';

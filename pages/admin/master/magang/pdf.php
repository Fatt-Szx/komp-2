<?php
// pages/admin/master/magang/pdf.php
require_once __DIR__ . '/../../../../app/admin/magang.php';

$title        = 'Laporan Tempat Magang';
$generated_at = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

// Ambil filter dari query (ikuti yang dipakai di index)
$filters = [
  'search' => trim($_GET['search'] ?? ''),
];

// Data tanpa paginate
$rows = magang_export($pdo, $filters);

// Label ringkas untuk filter (opsional)
function mg_filter_labels(array $f): array {
  $out = [];
  if ($f['search'] !== '') $out[] = 'Cari: ' . htmlspecialchars($f['search'], ENT_QUOTES, 'UTF-8');
  return $out;
}
$filterLabels = mg_filter_labels($filters);

// Partial tabel yang akan disisipkan oleh layouts/pdf.php
$content_view = __DIR__ . '/_table_pdf.php';

// Render pakai layout PDF umum
include __DIR__ . '/../../../layouts/pdf.php';

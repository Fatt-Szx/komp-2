<?php
// pages/admin/monitoring/pdf.php
require_once __DIR__ . '/../../../app/admin/monitoring.php';

$title        = 'Rekap Magang';
$generated_at = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

$filters = [
  'search'        => trim($_GET['search'] ?? ''),
  'prodi_id'      => $_GET['prodi_id']      ?? '',
  'magang_id'     => $_GET['magang_id']     ?? '',
  'pembimbing_id' => $_GET['pembimbing_id'] ?? '',
  'date_start'    => $_GET['date_start']    ?? '',
  'date_end'      => $_GET['date_end']      ?? '',
];

// ambil data TANPA paginate, tapi hormati filter
$rows = monitoring_export($pdo, $filters);

// ===== Label ringkasan filter di atas tabel (opsional) =====
$filterLabels = [];
if ($filters['search'] !== '') {
  $filterLabels[] = 'Cari: ' . htmlspecialchars($filters['search']);
}

if ($filters['prodi_id'] !== '') {
  $st=$pdo->prepare("SELECT nama FROM prodi WHERE id=?");
  $st->execute([(int)$filters['prodi_id']]);
  if ($n=$st->fetchColumn()) $filterLabels[] = 'Prodi: ' . htmlspecialchars($n);
}

if ($filters['magang_id'] !== '') {
  $st=$pdo->prepare("SELECT nama FROM magang WHERE id=?");
  $st->execute([(int)$filters['magang_id']]);
  if ($n=$st->fetchColumn()) $filterLabels[] = 'Tempat: ' . htmlspecialchars($n);
}

if ($filters['pembimbing_id'] !== '') {
  $st=$pdo->prepare("SELECT nama FROM pembimbing WHERE id=?");
  $st->execute([(int)$filters['pembimbing_id']]);
  if ($n=$st->fetchColumn()) $filterLabels[] = 'Pembimbing: ' . htmlspecialchars($n);
}

$fmtDate = function(?string $ymd): ?string {
  if (!$ymd) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $ymd);
  return $dt ? $dt->format('d M Y') : $ymd;
};
if ($filters['date_start'] || $filters['date_end']) {
  $ds = $fmtDate($filters['date_start'] ?: null) ?? '-';
  $de = $fmtDate($filters['date_end']   ?: null) ?? '-';
  $filterLabels[] = "Periode: {$ds} s.d. {$de}";
}

// partial tabel yang akan disisipkan oleh layouts/pdf.php
$content_view = __DIR__ . '/_table_pdf.php';

// render pakai layout PDF umum
include __DIR__ . '/../../layouts/pdf.php';

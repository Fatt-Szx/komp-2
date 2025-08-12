<?php
// pages/admin/monitoring/index.php
require_once __DIR__ . '/../../../app/admin/monitoring.php';

$title   = $title ?? 'Rekap Magang';
$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));

$filters = [
  'search'        => trim($_GET['search'] ?? ''),
  'prodi_id'      => $_GET['prodi_id']      ?? '',
  'magang_id'     => $_GET['magang_id']     ?? '',
  'pembimbing_id' => $_GET['pembimbing_id'] ?? '',
  'date_start'    => $_GET['date_start']    ?? '',
  'date_end'      => $_GET['date_end']      ?? '',
];

// Data utama
$res   = monitoring_paginate($pdo, $filters, $page, $perPage);
$rows  = $res['data'];
$pages = $res['pages'];
$first = ($res['page'] - 1) * $res['per_page'] + 1;

// Lookup dropdown (langsung query sederhana)
$prodi      = $pdo->query("SELECT id, nama FROM prodi ORDER BY nama")->fetchAll();
$magang     = $pdo->query("SELECT id, nama FROM magang ORDER BY nama")->fetchAll();
$pembimbing = $pdo->query("SELECT id, nama FROM pembimbing ORDER BY nama")->fetchAll();

// Flash message (opsional)
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Helpers
if (!function_exists('h')) { function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('dmy_text')) {
  function dmy_text(?string $ymd): ?string {
    if (!$ymd) return null;
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    return $dt ? $dt->format('d M Y') : $ymd;
  }
}
function monitoring_page_link(int $p): string {
  $params = array_merge($_GET, ['page'=>$p]);
  return '?' . http_build_query($params);
}
$pdfUrl = '?m=admin&p=monitoring.pdf' . ( $_GET ? '&'.http_build_query($_GET) : '' );
?>
<div class="container py-4">
  <h3 class="h5 mb-3"><?= h($title) ?></h3>

  <!-- Filter + Aksi -->
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <form method="GET" class="row g-2">
      <div class="col-auto">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Cari Nama / NIM"
               value="<?= h($filters['search']) ?>">
      </div>

      <div class="col-auto">
        <select name="prodi_id" class="form-select form-select-sm">
          <option value="">-- Semua Prodi --</option>
          <?php foreach ($prodi as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= ((string)$filters['prodi_id']===(string)$p['id'])?'selected':'' ?>>
              <?= h($p['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <select name="magang_id" class="form-select form-select-sm">
          <option value="">-- Semua Tempat Magang --</option>
          <?php foreach ($magang as $m): ?>
            <option value="<?= (int)$m['id'] ?>" <?= ((string)$filters['magang_id']===(string)$m['id'])?'selected':'' ?>>
              <?= h($m['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <select name="pembimbing_id" class="form-select form-select-sm">
          <option value="">-- Semua Pembimbing --</option>
          <?php foreach ($pembimbing as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ((string)$filters['pembimbing_id']===(string)$d['id'])?'selected':'' ?>>
              <?= h($d['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <input type="date" name="date_start" class="form-control form-control-sm"
               value="<?= h($filters['date_start']) ?>" placeholder="Mulai >=">
      </div>
      <div class="col-auto">
        <input type="date" name="date_end" class="form-control form-control-sm"
               value="<?= h($filters['date_end']) ?>" placeholder="Selesai <=">
      </div>

      <div class="col-auto">
        <button class="btn btn-outline-primary btn-sm">Terapkan</button>
        <a href="?m=admin&p=monitoring" class="btn btn-light btn-sm">Reset</a>
      </div>
    </form>

    <div class="d-flex gap-2">
      <a href="<?= h($pdfUrl) ?>" class="btn btn-outline-danger btn-sm" target="_blank">
        Cetak PDF
      </a>
    </div>
  </div>

  <!-- Flash -->
  <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger"><?= h($error)   ?></div><?php endif; ?>

  <!-- Tabel -->
  <div class="table-responsive" style="max-height:60vh; overflow:auto;">
    <table class="table table-sm table-hover align-middle text-nowrap">
      <thead class="table-light">
        <tr>
          <th style="width:28px;">No</th>
          <th>Nama Mahasiswa</th>
          <th>Program Studi</th>
          <th>Jadwal Magang</th>
          <th>Tempat Magang</th>
          <th>Dosen Pembimbing</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): foreach ($rows as $i => $mhs): ?>
          <?php
            $mulai   = dmy_text($mhs['tanggal_mulai'] ?? null);
            $selesai = dmy_text($mhs['tanggal_selesai'] ?? null);
            $jadwal  = ($mulai && $selesai) ? ($mulai.' s.d. '.$selesai) : ($mulai ?? $selesai ?? '-');

            $namaPembimbing = '-';
            if (!empty($mhs['pembimbing_nama'])) {
              $tmp = [];
              if (!empty($mhs['gelar_depan']))   $tmp[] = trim($mhs['gelar_depan']);
              $tmp[] = $mhs['pembimbing_nama'];
              $namaPembimbing = implode(' ', $tmp);
              if (!empty($mhs['gelar_belakang'])) $namaPembimbing .= ', ' . $mhs['gelar_belakang'];
            }
          ?>
          <tr>
            <td><?= $first + $i ?></td>
            <td><?= h($mhs['nama']) ?><br><small class="text-muted"><?= h($mhs['nim']) ?></small></td>
            <td><?= h($mhs['prodi_nama'] ?? '-') ?></td>
            <td><?= h($jadwal) ?></td>
            <td><?= h($mhs['magang_nama'] ?? '-') ?></td>
            <td><?= h($namaPembimbing) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
    <div class="mt-3 d-flex justify-content-center">
      <nav>
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= $res['page'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $res['page'] <= 1 ? '#' : monitoring_page_link($res['page']-1) ?>">&laquo;</a>
          </li>
          <?php
            $start = max(1, $res['page'] - 2);
            $end   = min($pages, $res['page'] + 2);
            for ($p = $start; $p <= $end; $p++):
          ?>
            <li class="page-item <?= $p == $res['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= monitoring_page_link($p) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $res['page'] >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $res['page'] >= $pages ? '#' : monitoring_page_link($res['page']+1) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

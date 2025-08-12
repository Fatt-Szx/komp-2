<?php
// pages/admin/master/pembimbing/index.php
require_once __DIR__ . '/../../../../app/admin/pembimbing.php';

$title    = $title ?? 'Daftar Dosen Pembimbing';
$perPage  = 10;
$page     = max(1, (int)($_GET['page'] ?? 1));
$filters  = [
  'search'   => trim($_GET['search']   ?? ''),
  'prodi_id' => trim($_GET['prodi_id'] ?? ''),
];

// data utama
$res      = pembimbing_paginate($pdo, $filters, $page, $perPage);
$rows     = $res['data'];
$pages    = $res['pages'];
$firstNum = ($res['page'] - 1) * $res['per_page'] + 1;

// lookup prodi untuk filter
$prodi = prodi_list($pdo);

// flash message
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// helper link pagination
function pembimbing_page_link(int $p): string {
  $params = array_merge($_GET, ['m'=>'admin','p'=>'master.pembimbing','page'=>$p]);
  return '?' . http_build_query($params);
}
?>
<div class="container py-4">
  <h3 class="h5 mb-3"><?= htmlspecialchars($title) ?></h3>

  <!-- Filter & Tambah -->
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form action="?" method="GET" class="row g-2">
      <input type="hidden" name="m" value="admin">
      <input type="hidden" name="p" value="master.pembimbing">

      <div class="col-auto">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Cari Nama / NIK"
               value="<?= htmlspecialchars($filters['search']) ?>">
      </div>

      <div class="col-auto">
        <select name="prodi_id" class="form-select form-select-sm">
          <option value="">-- Semua Prodi --</option>
          <?php foreach ($prodi as $p): ?>
            <option value="<?= (int)$p['id'] ?>"
              <?= (string)$filters['prodi_id']===(string)$p['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary btn-sm">Terapkan</button>
        <a href="?m=admin&p=master.pembimbing" class="btn btn-light btn-sm">Reset</a>
      </div>
    </form>

    <div class="row-g2">
      <!-- (opsional) Cetak PDF: siapkan handler ?m=admin&p=master.pembimbing.pdf -->
      <a href="?<?= http_build_query(array_merge($_GET, ['m'=>'admin','p'=>'master.pembimbing.pdf'])) ?>"
         class="btn btn-outline-danger btn-sm">
        Cetak PDF
      </a>

      <a href="?m=admin&p=master.pembimbing.create" class="btn btn-success btn-sm">
        + Tambah Pembimbing
      </a>
    </div>
  </div>

  <!-- Flash -->
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error)   ?></div><?php endif; ?>

  <!-- Tabel -->
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle text-nowrap">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>NIK</th>
          <th>Nama</th>
          <th>Prodi</th>
          <th>Username</th>
          <th style="width:140px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): foreach ($rows as $i => $d): ?>
          <?php
            $namaLengkap = trim(
              ($d['gelar_depan'] ? $d['gelar_depan'].' ' : '') .
              $d['nama'] .
              ($d['gelar_belakang'] ? ', '.$d['gelar_belakang'] : '')
            );
          ?>
          <tr>
            <td><?= $firstNum + $i ?></td>
            <td><?= htmlspecialchars($d['nik']) ?></td>
            <td><?= htmlspecialchars($namaLengkap) ?></td>
            <td><?= htmlspecialchars($d['prodi_nama'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['username'] ?? '-') ?></td>
            <td class="d-flex gap-1">
              <a href="?m=admin&p=master.pembimbing.edit&id=<?= (int)$d['id'] ?>"
                 class="btn btn-warning btn-sm">Edit</a>

              <form action="?m=admin&p=master.pembimbing.delete" method="POST"
                    onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">Tidak ada data</td>
          </tr>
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
            <a class="page-link" href="<?= $res['page'] <= 1 ? '#' : pembimbing_page_link($res['page']-1) ?>">&laquo;</a>
          </li>
          <?php
            $start = max(1, $res['page'] - 2);
            $end   = min($pages, $res['page'] + 2);
            for ($p = $start; $p <= $end; $p++):
          ?>
            <li class="page-item <?= $p == $res['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= pembimbing_page_link($p) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $res['page'] >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $res['page'] >= $pages ? '#' : pembimbing_page_link($res['page']+1) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

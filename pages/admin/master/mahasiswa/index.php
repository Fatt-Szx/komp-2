<?php
// pages/admin/master/mahasiswa/index.php
require_once __DIR__ . '/../../../../app/admin/mahasiswa.php';

$title = $title ?? 'Daftar Mahasiswa';

// Ambil filter dari query
$filters = [
  'search'        => trim($_GET['search'] ?? ''),
  'prodi_id'      => $_GET['prodi_id']      ?? '',
  'magang_id'     => $_GET['magang_id']     ?? '',
  'semester'      => $_GET['semester']      ?? '',
  'dosen_id' => $_GET['dosen_id'] ?? '',
];

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));

// Data utama + lookup dropdown
$res         = mahasiswa_paginate($pdo, $filters, $page, $perPage);
$rows        = $res['data'];
$pages       = $res['pages'];
$firstNumber = ($res['page'] - 1) * $res['per_page'] + 1;

$prodi       = prodi_list($pdo);
$magang      = magang_list($pdo);
$dosen  = dosen_list($pdo);

// Flash
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// helper: buat link halaman dengan query saat ini
function mh_page_link(int $p): string {
  $params = array_merge($_GET, ['m'=>'admin','p'=>'master.mahasiswa','page'=>$p]);
  return '?' . http_build_query($params);
}

// helper selected
$sel = fn($a, $b) => (string)$a === (string)$b ? 'selected' : '';
?>
<div class="container py-4">
  <h3 class="h5 mb-3"><?= htmlspecialchars($title) ?></h3>

  <!-- Filter & Tambah -->
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form action="" method="GET" class="row g-2">
      <input type="hidden" name="m" value="admin">
      <input type="hidden" name="p" value="master.mahasiswa">

      <div class="col-auto">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Cari NIM / Nama"
               value="<?= htmlspecialchars($filters['search']) ?>">
      </div>

      <div class="col-auto">
        <select name="prodi_id" class="form-select form-select-sm">
          <option value="">-- Semua Prodi --</option>
          <?php foreach ($prodi as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $sel($filters['prodi_id'], $p['id']) ?>>
              <?= htmlspecialchars($p['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <select name="dosen_id" class="form-select form-select-sm">
          <option value="">-- Semua dosen --</option>
          <?php foreach ($dosen as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $sel($filters['dosen_id'], $d['id']) ?>>
              <?= htmlspecialchars($d['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <select name="magang_id" class="form-select form-select-sm">
          <option value="">-- Semua Magang --</option>
          <?php foreach ($magang as $m): ?>
            <option value="<?= (int)$m['id'] ?>" <?= $sel($filters['magang_id'], $m['id']) ?>>
              <?= htmlspecialchars($m['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-auto">
        <select name="semester" class="form-select form-select-sm">
          <option value="">-- Semua --</option>
          <?php for ($s=1; $s<=14; $s++): ?>
            <option value="<?= $s ?>" <?= $sel($filters['semester'], $s) ?>><?= $s ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary btn-sm">Terapkan</button>
        <a href="?m=admin&p=master.mahasiswa" class="btn btn-light btn-sm">Reset</a>
      </div>
    </form>

    <div class="d-flex gap-2">
      <?php
        $pdfQs = $_GET; $pdfQs['m']='admin'; $pdfQs['p']='master.mahasiswa.pdf';
      ?>
      <a href="<?= '?' . http_build_query($pdfQs) ?>" class="btn btn-outline-danger btn-sm">
        Cetak PDF
      </a>
      <a href="?m=admin&p=master.mahasiswa.create" class="btn btn-success btn-sm">
        + Tambah Mahasiswa
      </a>
    </div>
  </div>

  <!-- Flash -->
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error)   ?></div><?php endif; ?>

  <!-- Tabel -->
  <div class="table-responsive" style="max-height:60vh; overflow:auto;">
    <table class="table table-sm table-hover align-middle text-nowrap">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>NIM</th>
          <th>Nama</th>
          <th>Prodi</th>
          <th>dosen</th>
          <th>Tempat Magang</th>
          <th>Semester</th>
          <th>Email</th>
          <th style="width:160px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): foreach ($rows as $i => $mhs): ?>
          <?php
            // Format nama dosen + gelar kalau tersedia kolomnya
            $pd = $mhs['dosen_nama'] ?? null;
            $gd = $mhs['dosen_gelar_depan']  ?? '';
            $gb = $mhs['dosen_gelar_belakang'] ?? '';
            $namadosen = $pd ? trim(($gd ? $gd.' ' : '').$pd.($gb ? ', '.$gb : '')) : '-';
          ?>
          <tr>
            <td><?= $firstNumber + $i ?></td>
            <td><?= htmlspecialchars($mhs['nim']) ?></td>
            <td><?= htmlspecialchars($mhs['nama']) ?></td>
            <td><?= htmlspecialchars($mhs['prodi_nama'] ?? '-') ?></td>
            <td><?= htmlspecialchars($namadosen) ?></td>
            <td><?= htmlspecialchars($mhs['magang_nama'] ?? '-') ?></td>
            <td><?= (int)$mhs['semester'] ?></td>
            <td><?= htmlspecialchars($mhs['email'] ?? '-') ?></td>
            <td class="d-flex gap-1">
              <a href="?m=admin&p=master.mahasiswa.edit&id=<?= (int)$mhs['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
              <form action="?m=admin&p=master.mahasiswa.delete" method="POST" onsubmit="return confirm('Yakin?')">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="id" value="<?= (int)$mhs['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr>
            <td colspan="9" class="text-center text-muted py-4">Tidak ada data</td>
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
            <a class="page-link" href="<?= $res['page'] <= 1 ? '#' : mh_page_link($res['page']-1) ?>">&laquo;</a>
          </li>
          <?php
            $start = max(1, $res['page'] - 2);
            $end   = min($pages, $res['page'] + 2);
            for ($p = $start; $p <= $end; $p++):
          ?>
            <li class="page-item <?= $p == $res['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= mh_page_link($p) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $res['page'] >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $res['page'] >= $pages ? '#' : mh_page_link($res['page']+1) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

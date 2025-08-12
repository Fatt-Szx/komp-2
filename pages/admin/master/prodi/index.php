<?php
require __DIR__ . '/../../../../app/admin/prodi.php';

$title   = $title ?? 'Daftar Program Studi';
$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$q       = trim($_GET['q'] ?? ''); // opsional: filter kata kunci

$res     = prodi_paginate($pdo, $page, $perPage, $q);
$rows    = $res['data'];
$pages   = $res['pages'];
$first   = ($res['page'] - 1) * $res['per_page'] + 1;

// flash message (success/error)
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// helper link halaman (ke ?m=admin&p=prodi&page=X + query lain)
function prodi_page_link(int $p): string {
  $params = array_merge($_GET, ['m'=>'admin','p'=>'prodi','page'=>$p]);
  return '?' . http_build_query($params);
}
?>
<div class="container py-4">
  <h3 class="h5 mb-3"><?= htmlspecialchars($title) ?></h3>

  <!-- Tambah -->
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div></div>
    <a href="?m=admin&p=master.prodi.create" class="btn btn-success btn-sm">+ Tambah Prodi</a>
  </div>

  <!-- Flash message -->
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error)   ?></div><?php endif; ?>

  <!-- Tabel -->
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle text-nowrap">
      <thead class="table-light">
        <tr>
          <th style="width:70px;">No</th>
          <th>Nama Prodi</th>
          <th>Deskripsi</th>
          <th style="width:140px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): foreach ($rows as $i => $item): ?>
          <tr>
            <td><?= $first + $i ?></td>
            <td><?= htmlspecialchars($item['nama']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($item['deskripsi'] ?? '') ?></td>
            <td class="d-flex gap-1">
              <a href="?m=admin&p=master.prodi.edit&id=<?= (int)$item['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
              <form action="?m=admin&p=master.prodi.delete" method="POST" onsubmit="return confirm('Yakin ingin menghapus?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-4">Tidak ada data</td>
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
            <a class="page-link" href="<?= $res['page'] <= 1 ? '#' : prodi_page_link($res['page']-1) ?>">&laquo;</a>
          </li>
          <?php
            $start = max(1, $res['page'] - 2);
            $end   = min($pages, $res['page'] + 2);
            for ($p = $start; $p <= $end; $p++):
          ?>
            <li class="page-item <?= $p == $res['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= prodi_page_link($p) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $res['page'] >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $res['page'] >= $pages ? '#' : prodi_page_link($res['page']+1) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

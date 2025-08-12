<?php
// pages/admin/master/prodi/edit.php
require_once __DIR__ . '/../../../../app/admin/prodi.php';

$title = $title ?? 'Edit Program Studi';

// ambil data
$id  = (int)($_GET['id'] ?? 0);
$row = $id ? prodi_find($pdo, $id) : null;
if (!$row) { http_response_code(404); exit('Data tidak ditemukan'); }

// flash & old
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
$errors  = $_SESSION['errors']  ?? [];   // ['nama'=>..., 'deskripsi'=>...]
$old     = $_SESSION['old']     ?? [];   // ['nama'=>..., 'deskripsi'=>...]
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['errors'], $_SESSION['old']);

$oldv = function($key, $default='') use ($old, $row) {
  $val = $old[$key] ?? ($row[$key] ?? $default);
  return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="h5 mb-0"><?= htmlspecialchars($title) ?></h3>
    <a href="?m=admin&p=master.prodi" class="btn btn-secondary btn-sm">&larr; Kembali</a>
  </div>

  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error)   ?></div><?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form action="?m=admin&p=master.prodi.update" method="POST" novalidate>
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <!-- Nama Prodi -->
        <div class="mb-3">
          <label for="nama" class="form-label">Nama Prodi</label>
          <input type="text" name="nama" id="nama"
                 class="form-control <?= !empty($errors['nama']) ? 'is-invalid' : '' ?>"
                 placeholder="Contoh: Informatika"
                 value="<?= $oldv('nama') ?>" required>
          <?php if (!empty($errors['nama'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['nama']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Deskripsi -->
        <div class="mb-3">
          <label for="deskripsi" class="form-label">Deskripsi</label>
          <textarea name="deskripsi" id="deskripsi" rows="4"
                    class="form-control <?= !empty($errors['deskripsi']) ? 'is-invalid' : '' ?>"
                    placeholder="Deskripsi singkat (opsional)..."><?= $oldv('deskripsi') ?></textarea>
          <?php if (!empty($errors['deskripsi'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['deskripsi']) ?></div>
          <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-success">Simpan Perubahan</button>
          <a href="?m=admin&p=master.prodi" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../../../app/admin/pembimbing.php';

$title = $title ?? 'Edit Dosen Pembimbing';

$id  = (int)($_GET['id'] ?? 0);
$row = $id ? pembimbing_find($pdo, $id) : null;
if (!$row) { http_response_code(404); exit('Data tidak ditemukan'); }

$prodi = prodi_list($pdo);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$errors  = $_SESSION['errors']  ?? [];
$old     = $_SESSION['old']     ?? [];
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success'], $_SESSION['error']);

$oldv = function($k, $def='') use ($old, $row) {
  $val = $old[$k] ?? ($row[$k] ?? $def);
  return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};
$sel = fn($a,$b) => (string)$a===(string)$b ? 'selected' : '';
$has = fn($k) => !empty($errors[$k]) ? 'is-invalid' : '';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="h5 mb-0"><?= htmlspecialchars($title) ?></h3>
    <a href="?m=admin&p=master.pembimbing" class="btn btn-secondary btn-sm">&larr; Kembali</a>
  </div>

  <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <strong>Terjadi kesalahan:</strong>
      <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form action="?m=admin&p=master.pembimbing.update" method="POST" novalidate>
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <div class="mb-3">
          <label class="form-label">NIK</label>
          <input type="text" name="nik" class="form-control <?= $has('nik') ?>"
                 value="<?= $oldv('nik') ?>" required>
          <?php if (!empty($errors['nik'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['nik']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control <?= $has('nama') ?>"
                 value="<?= $oldv('nama') ?>" required>
          <?php if (!empty($errors['nama'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['nama']) ?></div>
          <?php endif; ?>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Gelar Depan (opsional)</label>
            <input type="text" name="gelar_depan" class="form-control <?= $has('gelar_depan') ?>"
                   value="<?= $oldv('gelar_depan') ?>" placeholder="Contoh: Dr.">
          </div>
          <div class="col-md-6">
            <label class="form-label">Gelar Belakang (opsional)</label>
            <input type="text" name="gelar_belakang" class="form-control <?= $has('gelar_belakang') ?>"
                   value="<?= $oldv('gelar_belakang') ?>" placeholder="Contoh: M.Kom">
          </div>
        </div>

        <div class="mb-3 mt-3">
          <label class="form-label">Prodi</label>
          <select name="prodi_id" class="form-select <?= $has('prodi_id') ?>" required>
            <option value="">-- Pilih Prodi --</option>
            <?php foreach ($prodi as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= $sel(($old['prodi_id'] ?? $row['prodi_id']), $p['id']) ?>>
                <?= htmlspecialchars($p['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['prodi_id'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['prodi_id']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" value="1" id="rp" name="reset_password">
          <label class="form-check-label" for="rp">Reset password user menjadi "dosen"</label>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="?m=admin&p=master.pembimbing" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

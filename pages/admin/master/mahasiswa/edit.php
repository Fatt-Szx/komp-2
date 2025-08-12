<?php
// pages/admin/master/mahasiswa/edit.php
require_once __DIR__ . '/../../../../app/admin/mahasiswa.php';

$title = $title ?? 'Edit Mahasiswa';

$id  = (int)($_GET['id'] ?? 0);
$row = $id ? mahasiswa_find($pdo, $id) : null;
if (!$row) { http_response_code(404); exit('Data tidak ditemukan'); }

// lookup dropdown
$prodi      = prodi_list($pdo);
$magang     = magang_list($pdo);
$dosen = dosen_list($pdo);

// flash & old/errors
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old']    ?? [];
$success= $_SESSION['success'] ?? null;
$error  = $_SESSION['error']   ?? null;
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success'], $_SESSION['error']);

// helpers
$oldv = function($k, $def='') use ($old, $row) {
  $val = $old[$k] ?? ($row[$k] ?? $def);
  return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};
$sel = fn($a,$b) => (string)$a===(string)$b ? 'selected':'';
$has = fn($k) => !empty($errors[$k]) ? 'is-invalid' : '';
?>
<div class="container py-4">
  <h3 class="h5 mb-3"><?= htmlspecialchars($title) ?></h3>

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
      <form action="?m=admin&p=master.mahasiswa.update" method="POST" novalidate>
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <!-- NIM -->
        <div class="mb-3">
          <label class="form-label">NIM</label>
          <input type="text" name="nim" class="form-control <?= $has('nim') ?>"
                 value="<?= $oldv('nim') ?>" required>
          <?php if (!empty($errors['nim'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['nim']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Nama -->
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control <?= $has('nama') ?>"
                 value="<?= $oldv('nama') ?>" required>
          <?php if (!empty($errors['nama'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['nama']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Prodi -->
        <div class="mb-3">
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

        <!-- dosen (opsional) -->
        <div class="mb-3">
          <label class="form-label">dosen (opsional)</label>
          <select name="dosen_id" class="form-select <?= $has('dosen_id') ?>">
            <option value="">-- Pilih dosen --</option>
            <?php foreach ($dosen as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= $sel(($old['dosen_id'] ?? ($row['dosen_id'] ?? '')), $d['id']) ?>>
                <?= htmlspecialchars($d['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['dosen_id'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['dosen_id']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Tempat Magang (opsional) -->
        <div class="mb-3">
          <label class="form-label">Tempat Magang (opsional)</label>
          <select name="magang_id" class="form-select <?= $has('magang_id') ?>">
            <option value="">-- Pilih Tempat --</option>
            <?php foreach ($magang as $m): ?>
              <option value="<?= (int)$m['id'] ?>" <?= $sel(($old['magang_id'] ?? ($row['magang_id'] ?? '')), $m['id']) ?>>
                <?= htmlspecialchars($m['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['magang_id'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['magang_id']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Semester -->
        <div class="mb-3">
          <label class="form-label">Semester</label>
          <select name="semester" class="form-select <?= $has('semester') ?>" required>
            <option value="">-- Pilih Semester --</option>
            <?php for ($s=1; $s<=14; $s++): ?>
              <option value="<?= $s ?>" <?= $sel(($old['semester'] ?? $row['semester']), $s) ?>><?= $s ?></option>
            <?php endfor; ?>
          </select>
          <?php if (!empty($errors['semester'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['semester']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Reset password -->
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" value="1" id="rp" name="reset_password">
          <label class="form-check-label" for="rp">Reset password user menjadi "mahasiswa"</label>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="?m=admin&p=master.mahasiswa" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

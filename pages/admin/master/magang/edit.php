<?php
// pages/admin/master/magang/edit.php
require_once __DIR__ . '/../../../../app/admin/magang.php';

$title = $title ?? 'Edit Tempat Magang';
$id  = (int)($_GET['id'] ?? 0);
$row = $id ? magang_find($pdo, $id) : null;
if (!$row) { http_response_code(404); exit('Data tidak ditemukan'); }

$errors  = $_SESSION['errors']  ?? [];
$old     = $_SESSION['old']     ?? [];
$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success'], $_SESSION['error']);

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$has  = fn($k) => !empty($errors[$k]) ? 'is-invalid' : '';
$oldv = function($k) use ($old, $row){ return h($old[$k] ?? ($row[$k] ?? '')); };
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="h5 mb-0"><?= h($title) ?></h3>
    <a href="?m=admin&p=master.magang" class="btn btn-secondary btn-sm">&larr; Kembali</a>
  </div>

  <?php if ($error):   ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <strong>Terjadi kesalahan:</strong>
      <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form action="?m=admin&p=master.magang.update" method="POST" novalidate>
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <!-- Nama Tempat -->
        <div class="mb-3">
          <label class="form-label">Nama Tempat</label>
          <input type="text" name="nama" class="form-control <?= $has('nama') ?>"
                 value="<?= $oldv('nama') ?>" required>
          <?php if (!empty($errors['nama'])): ?>
            <div class="invalid-feedback"><?= h($errors['nama']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Alamat -->
        <div class="mb-3">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" rows="3" class="form-control <?= $has('alamat') ?>"><?= $oldv('alamat') ?></textarea>
          <?php if (!empty($errors['alamat'])): ?>
            <div class="invalid-feedback"><?= h($errors['alamat']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Kab/Kota & Provinsi -->
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Kab/Kota</label>
            <input type="text" name="kab" class="form-control <?= $has('kab') ?>"
                   value="<?= $oldv('kab') ?>">
            <?php if (!empty($errors['kab'])): ?>
              <div class="invalid-feedback"><?= h($errors['kab']) ?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Provinsi</label>
            <input type="text" name="provinsi" class="form-control <?= $has('provinsi') ?>"
                   value="<?= $oldv('provinsi') ?>">
            <?php if (!empty($errors['provinsi'])): ?>
              <div class="invalid-feedback"><?= h($errors['provinsi']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Telepon -->
        <div class="mb-3 mt-3">
          <label class="form-label">Telepon</label>
          <input type="text" name="telepon" class="form-control <?= $has('telepon') ?>"
                 value="<?= $oldv('telepon') ?>">
          <?php if (!empty($errors['telepon'])): ?>
            <div class="invalid-feedback"><?= h($errors['telepon']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Tanggal Mulai & Selesai -->
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" class="form-control <?= $has('tanggal_mulai') ?>"
                   value="<?= $oldv('tanggal_mulai') ?>">
            <?php if (!empty($errors['tanggal_mulai'])): ?>
              <div class="invalid-feedback"><?= h($errors['tanggal_mulai']) ?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" class="form-control <?= $has('tanggal_selesai') ?>"
                   value="<?= $oldv('tanggal_selesai') ?>">
            <div class="form-text">Opsional, harus ≥ tanggal mulai.</div>
            <?php if (!empty($errors['tanggal'])): ?>
              <div class="invalid-feedback d-block"><?= h($errors['tanggal']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="mt-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="?m=admin&p=master.magang" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$errors = $errors ?? [];
$err    = $err    ?? '';
$old_login = htmlspecialchars($_POST['login'] ?? '', ENT_QUOTES, 'UTF-8');

$flash = '';
if (!empty($_SESSION['loginError'])) {
    $flash = $_SESSION['loginError'];
    unset($_SESSION['loginError']);
}
?>
<div class="d-flex justify-content-center align-items-center min-vh-100 bg-light">
  <div class="card shadow-sm" style="max-width:420px;width:100%">
    <div class="card-body">
      <div class="text-center mb-3">
        <h1 class="h5 mt-2 mb-0">Sistem Penjadwalan Magang</h1>
      </div>

      <?php if (!empty($flash)): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($flash) ?></div>
      <?php elseif (!empty($err)): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <form action="?m=auth&p=login" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Username atau Email</label>
          <input type="text" name="login"
                 class="form-control <?= !empty($errors['login']) ? 'is-invalid' : '' ?>"
                 value="<?= $old_login ?>"
                 placeholder="admin / NIM / NIK / email"
                 autocomplete="username" autofocus required>
          <?php if (!empty($errors['login'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['login']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password"
                 class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                 placeholder="Password"
                 autocomplete="current-password" required>
          <?php if (!empty($errors['password'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
          <?php endif; ?>
        </div>

        <button class="btn btn-success w-100" type="submit">Masuk</button>
      </form>
    </div>
  </div>
</div>

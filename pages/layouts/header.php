<?php
// pages/layouts/header.php
// Variabel yang dipakai: $me, $module, $page (sudah diset di router)
$me     = $me     ?? null;
$module = $module ?? ($_GET['m'] ?? '');
$page   = $page   ?? ($_GET['p'] ?? 'dashboard');
$role   = $me['role'] ?? null;

$hasRole = fn(string $r) => $role === $r;
$active  = function(string $m, string $pPrefix = '') use ($module, $page) {
    if ($module !== $m) return '';
    if ($pPrefix === '' || $pPrefix === '*') return 'active';
    return (strpos($page, rtrim($pPrefix, '*')) === 0) ? 'active' : '';
};

// aktif untuk dropdown Master Data (admin)
$adminMasterActive = $module === 'admin' && (
  strpos($page, 'master.prodi') === 0 ||
  strpos($page, 'master.mahasiswa') === 0 ||
  strpos($page, 'master.pembimbing') === 0 ||
  strpos($page, 'master.magang') === 0
);

?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">


    <!-- Toggle (mobile) -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Navbar content -->
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto">

        <!-- ================ ADMIN ================ -->
        <?php if ($hasRole('admin')): ?>
          <li class="nav-item">
            <a class="nav-link <?= $active('admin','dashboard') ?>" href="?m=admin&p=dashboard">Dashboard</a>
          </li>

          <!-- Dropdown Master Data -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= $adminMasterActive ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
              Master Data
            </a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item <?= $active('admin','master.prodi*') ?>" href="?m=admin&p=master.prodi">Program Studi</a></li>

              <li><a class="dropdown-item <?= $active('admin','mahasiswa*') ?>"   href="?m=admin&p=master.mahasiswa">Mahasiswa</a></li>
              <li><a class="dropdown-item <?= $active('admin','pembimbing*') ?>"  href="?m=admin&p=master.pembimbing">Dosen Pembimbing</a></li>
              <li><a class="dropdown-item <?= $active('admin','magang*') ?>"      href="?m=admin&p=master.magang">Tempat Magang</a></li>
            </ul>
          </li>

          <li class="nav-item">
            <a class="nav-link <?= $active('admin','monitoring*') ?>" href="?m=admin&p=monitoring">Monitoring</a>
          </li>

          <li class="nav-item">
            <a class="nav-link <?= $active('admin','pengaturan*') ?>" href="?m=admin&p=pengaturan">Pengaturan</a>
          </li>
        <?php endif; ?>

        <!-- ================ DOSEN ================ -->
        <?php if ($hasRole('dosen')): ?>
          <li class="nav-item"><a class="nav-link <?= $active('dosen','dashboard') ?>" href="?m=dosen&p=dashboard">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?= $active('dosen','bimbingan*') ?>" href="?m=dosen&p=bimbingan">Mahasiswa Bimbingan</a></li>
          <li class="nav-item"><a class="nav-link <?= $active('dosen','jadwal*') ?>"    href="?m=dosen&p=jadwal">Jadwal Magang</a></li>
        <?php endif; ?>

        <!-- ============== MAHASISWA ============== -->
        <?php if ($hasRole('mahasiswa')): ?>
          <li class="nav-item"><a class="nav-link <?= $active('mahasiswa','dashboard') ?>" href="?m=mahasiswa&p=dashboard">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?= $active('mahasiswa','jadwal*') ?>"   href="?m=mahasiswa&p=jadwal">Jadwal</a></li>
        <?php endif; ?>
      </ul>

      <!-- Right side: user & logout -->
      <ul class="navbar-nav ms-auto">
        <?php if (!empty($me)): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
              <?= htmlspecialchars($me['username'] ?? 'User') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <form action="?m=auth&p=logout" method="post" style="display:inline">
                  <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                  <button type="submit" class="dropdown-item">Logout</button>
                </form>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="?m=auth&p=login">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

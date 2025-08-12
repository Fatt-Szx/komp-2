<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$me     = current_user();
$module = $_GET['m'] ?? null;           // auth|admin|dosen|mahasiswa
$page   = $_GET['p'] ?? 'dashboard';

// sanitize
$module = $module ? strtolower(preg_replace('/[^a-z0-9_]/i', '', $module)) : null;
$page   = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $page));

// belum login → simpan intended & ke login
if (!$me && $module !== 'auth') {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '?';
    header('Location: ?m=auth&p=login'); exit;
}

// default route
if (!$module || $module === 'home') {
    if (!$me) { $module = 'auth'; $page = 'login'; }
    else { $module = $me['role']; $page = 'dashboard'; }
}

// whitelist (pakai prefix *)
$allowed = [
    'auth'      => ['login','logout'],
    'admin'     => ['dashboard','master*','monitoring*','pengaturan*'],
    'dosen'     => ['dashboard','bimbingan*','jadwal*'],
    'mahasiswa' => ['dashboard','jadwal*'],
];
function allowed(array $map, ?string $m, string $p): bool {
    if (!isset($map[$m])) return false;
    foreach ($map[$m] as $pat) {
        if ($pat === $p || $pat === '*') return true;
        if (substr($pat, -1) === '*') {
            $prefix = substr($pat, 0, -1);
            if ($prefix === '' || strpos($p, $prefix) === 0) return true;
        }
    }
    return false;
}
if (!allowed($allowed, $module, $page)) {
    http_response_code(404); echo '404 - Halaman tidak ditemukan'; exit;
}

// proteksi non-auth
if ($module !== 'auth') require_login();

/* ---------- HANDLE POST LOGIN ---------- */
if ($module === 'auth' && $page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $_SESSION['loginError']='Sesi kedaluwarsa. Coba lagi.'; header('Location: ?m=auth&p=login'); exit; }

    $errors = [];
    $login  = trim($_POST['login'] ?? '');
    $pass   = trim($_POST['password'] ?? '');
    if ($login === '') $errors['login'] = 'Harus diisi.';
    if ($pass  === '') $errors['password'] = 'Harus diisi.';

    if (!$errors) {
        if (login_by_identifier($login, $pass, $pdo)) {
            // kembali ke intended jika ada; kalau tidak, ke dashboard sesuai role
            $role = $_SESSION['user']['role'] ?? 'admin';
            $to   = $_SESSION['intended'] ?? ('?m='.$role.'&p=dashboard');
            unset($_SESSION['intended']);
            header('Location: ' . $to); exit;
        }
        $_SESSION['loginError'] = 'Login gagal. Periksa akun & password.';
        header('Location: ?m=auth&p=login'); exit;
    }

    // render ulang form dengan error
    $title        = 'Login';
    $content_view = __DIR__ . '/pages/auth/login.php';
    include __DIR__ . '/pages/layouts/login.php';
    exit;
}

/* ---------- RESOLVE VIEW ---------- */
$pagePath = str_replace('.', '/', $page);                         // 'mahasiswa.index' -> 'mahasiswa/index'
$viewFile = __DIR__ . "/pages/{$module}/{$pagePath}.php";

// fallback: jika file tidak ada, cek .../index.php di folder tujuan
if (!is_file($viewFile)) {
    $dir = __DIR__ . "/pages/{$module}/{$pagePath}";
    if (is_dir($dir) && is_file($dir . '/index.php')) {
        $viewFile = $dir . '/index.php';
    } else {
        http_response_code(404);
        echo '404 - View tidak ditemukan: pages/'.$module.'/'.$pagePath.'.php';
        exit;
    }
}

// pilih layout
$layout = ($module === 'auth' && $page === 'login') ? 'login' : 'wrapper';

/* ---------- RENDER ---------- */
function render(string $viewFile, array $vars = [], string $layout = 'wrapper') {
    $content_view  = $viewFile;
    $stack_styles  = $vars['stack_styles']  ?? [];
    $stack_scripts = $vars['stack_scripts'] ?? [];
    extract($vars, EXTR_SKIP);
    include __DIR__ . "/pages/layouts/{$layout}.php";
}
render($viewFile, ['me'=>$me, 'module'=>$module, 'page'=>$page, 'pdo'=>$pdo], $layout);

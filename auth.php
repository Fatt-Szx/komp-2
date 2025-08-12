<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="_token" value="'.htmlspecialchars(csrf_token()).'">';
}
function csrf_verify(): bool {
    return isset($_POST['_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['_token']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (empty($_SESSION['user'])) {
        header('Location: ?m=auth&p=login'); exit;
    }
}
function logout(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
}

/** login pakai username ATAU email (kalau kolom email ada) */
function login_by_identifier(string $identifier, string $password, PDO $pdo): bool {
    // coba username
    $st = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1");
    $st->execute([$identifier]);
    $u = $st->fetch();

    // kalau tidak ada, coba email (abaikan error jika kolom email tidak ada)
    if (!$u) {
        try {
            $st = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE email = ? LIMIT 1");
            $st->execute([$identifier]);
            $u = $st->fetch();
        } catch (Throwable $e) { /* kolom email belum ada */ }
    }

    if ($u && password_verify($password, $u['password_hash'])) {
        $_SESSION['user'] = ['id'=>$u['id'],'username'=>$u['username'],'role'=>$u['role']];
        return true;
    }
    return false;
}

/** versi sederhana: username saja (tidak dipakai jika pakai login_by_identifier) */
function login(string $username, string $password, PDO $pdo): bool {
    $st = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
    $st->execute([$username]);
    $u = $st->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        $_SESSION['user'] = ['id'=>$u['id'],'username'=>$u['username'],'role'=>$u['role']];
        return true;
    }
    return false;
}

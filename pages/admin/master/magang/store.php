<?php
// pages/admin/master/magang/store.php
require_once __DIR__ . '/../../../../app/admin/magang.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ?m=admin&p=master.magang.create');
    exit;
}
if (function_exists('csrf_verify') && !csrf_verify()) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['error'] = 'Sesi kedaluwarsa. Coba lagi.';
    header('Location: ?m=admin&p=master.magang.create');
    exit;
}

[$ok, $msg, $errors] = magang_store($pdo, $_POST);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if ($ok) {
    $_SESSION['success'] = $msg;
    header('Location: ?m=admin&p=master.magang');
} else {
    $_SESSION['error']  = $msg;
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $_POST;
    header('Location: ?m=admin&p=master.magang.create');
}
exit;

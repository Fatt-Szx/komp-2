<?php
require __DIR__ . '/../../auth.php';
logout();
header('Location: ?m=auth&p=login');
exit;

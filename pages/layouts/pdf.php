<?php

if (!isset($title) || !$title) {
    $title = 'Laporan';
}

if (empty($generated_at) || !($generated_at instanceof DateTimeInterface)) {
    $generated_at = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($title) ?></title>
    <style>
        *{ font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 12px; }
        h1{ font-size: 16px; margin: 0 0 8px 0; }
        .meta{ margin-bottom: 10px; }
        .meta small{ display: block; }
        table{ width:100%; border-collapse: collapse; }
        th, td{ border:1px solid #444; padding:6px 8px; vertical-align: top; }
        th{ text-align:left; background:#f2f2f2; }
        .filters{ margin:8px 0 12px; }
        .filters span{ margin-right:14px; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($title) ?></h1>
    <div class="meta">
        <small>Dibuat: <?= $generated_at->format('d M Y H:i') ?></small>
    </div>

    <?php
    if (!empty($content_view) && is_file($content_view)) {
        include $content_view;
    } else {
        echo '<p><em>Tidak ada konten tabel.</em></p>';
    }
    ?>
</body>
</html>

<?php
include __DIR__ . '/head.php';

if (!empty($content_view) && is_file($content_view)) {
    include $content_view;
} else {
    echo '<p style="text-align:center;color:#c00">Konten login tidak ditemukan.</p>';
}

include __DIR__ . '/footer.php';

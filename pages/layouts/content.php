<div class="main-content">
  <?php
  // $content_view harus di-set dari router/controller
  if (!empty($content_view) && is_file($content_view)) {
      include $content_view;
  } else {
      echo '<p style="color:#c00">Konten tidak ditemukan.</p>';
  }
  ?>
</div>

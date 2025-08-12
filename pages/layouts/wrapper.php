<?php
$stack_scripts = $stack_scripts ?? [];
?>

<?php include __DIR__ . '/head.php'; ?>

<body>
  <?php include __DIR__ . '/header.php'; ?>
  <?php include __DIR__ . '/content.php'; ?>
  <?php include __DIR__ . '/footer.php'; ?>

  <?php
  if (!empty($stack_scripts)) {
      foreach ($stack_scripts as $html) {
          echo $html, "\n";
      }
  }
  ?>

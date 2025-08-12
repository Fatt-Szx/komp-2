<?php
// pages/admin/master/magang/_table_pdf.php
if (!function_exists('h')) {
  function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('dmy')) {
  function dmy(?string $ymd): string {
    if (!$ymd) return '-';
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    return $dt ? $dt->format('d/m/Y') : h($ymd);
  }
}
?>

<?php if (!empty($filterLabels)): ?>
  <div class="filters">
    <?php foreach ($filterLabels as $lab): ?>
      <span><?= $lab ?></span>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<table>
  <thead>
    <tr>
      <th style="width:28px;">No</th>
      <th>Nama Tempat</th>
      <th>Alamat</th>
      <th>Kab/Kota</th>
      <th>Provinsi</th>
      <th>Telepon</th>
      <th>Mulai</th>
      <th>Selesai</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($rows)): ?>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= h($r['nama'] ?? '-') ?></td>
          <td><?= h($r['alamat'] ?? '-') ?></td>
          <td><?= h($r['kab'] ?? '-') ?></td>
          <td><?= h($r['provinsi'] ?? '-') ?></td>
          <td><?= h($r['telepon'] ?? '-') ?></td>
          <td><?= dmy($r['tanggal_mulai'] ?? null) ?></td>
          <td><?= dmy($r['tanggal_selesai'] ?? null) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="8" style="text-align:center;">Tidak ada data</td></tr>
    <?php endif; ?>
  </tbody>
</table>

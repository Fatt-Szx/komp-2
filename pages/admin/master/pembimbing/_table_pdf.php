<?php
// rows: nik, nama, gelar_depan, gelar_belakang, prodi_nama, username
?>
<?php if (!empty($filterLabels)): ?>
  <div class="filters">
    <?php foreach ($filterLabels as $f): ?>
      <span><?= $f ?></span>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<table>
  <thead>
    <tr>
      <th style="width:28px;">No</th>
      <th>NIK</th>
      <th>Nama</th>
      <th>Prodi</th>
      <th>Username</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($rows): foreach ($rows as $i => $d): ?>
      <?php
        $nama = trim(
          ($d['gelar_depan'] ? $d['gelar_depan'].' ' : '') .
          $d['nama'] .
          ($d['gelar_belakang'] ? ', '.$d['gelar_belakang'] : '')
        );
      ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($d['nik']) ?></td>
        <td><?= htmlspecialchars($nama) ?></td>
        <td><?= htmlspecialchars($d['prodi_nama'] ?? '-') ?></td>
        <td><?= htmlspecialchars($d['username'] ?? '-') ?></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5" style="text-align:center;">Tidak ada data</td></tr>
    <?php endif; ?>
  </tbody>
</table>

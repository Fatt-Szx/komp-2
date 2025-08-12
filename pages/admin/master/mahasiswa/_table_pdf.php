<?php
// dipanggil dari layouts/pdf.php, variabel tersedia: $rows, $filterLabels
?>
<?php if (!empty($filterLabels)): ?>
  <div class="filters">
    <?php foreach ($filterLabels as $f): ?><span><?= $f ?></span><?php endforeach; ?>
  </div>
<?php endif; ?>

<table>
  <thead>
    <tr>
      <th style="width:28px;">No</th>
      <th>NIM</th>
      <th>Nama</th>
      <th>Prodi</th>
      <th>Semester</th>
      <th>Tempat Magang</th>
      <th>Pembimbing</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($rows)): foreach ($rows as $i => $mhs): ?>
      <?php
        // Nama pembimbing + gelar jika kolom ada
        $pd = $mhs['pembimbing_nama'] ?? null;
        $gd = $mhs['pembimbing_gelar_depan']    ?? '';
        $gb = $mhs['pembimbing_gelar_belakang'] ?? '';
        $namaPembimbing = $pd ? trim(($gd ? $gd.' ' : '').$pd.($gb ? ', '.$gb : '')) : '-';
      ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($mhs['nim']) ?></td>
        <td><?= htmlspecialchars($mhs['nama']) ?></td>
        <td><?= htmlspecialchars($mhs['prodi_nama'] ?? '-') ?></td>
        <td><?= (int)($mhs['semester'] ?? 0) ?></td>
        <td><?= htmlspecialchars($mhs['magang_nama'] ?? '-') ?></td>
        <td><?= htmlspecialchars($namaPembimbing) ?></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" style="text-align:center;">Tidak ada data</td></tr>
    <?php endif; ?>
  </tbody>
</table>

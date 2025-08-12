<?php
// pages/admin/monitoring/_table_pdf.php
if (!function_exists('h')) { function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
$fmt = function(?string $ymd): ?string {
  if (!$ymd) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $ymd);
  return $dt ? $dt->format('d M Y') : $ymd;
};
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
      <th>NIM</th>
      <th>Nama</th>
      <th>Prodi</th>
      <th>Jadwal Magang</th>
      <th>Tempat Magang</th>
      <th>Pembimbing</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($rows)): foreach ($rows as $i => $r): ?>
      <?php
        $mulai   = $fmt($r['tanggal_mulai'] ?? null);
        $selesai = $fmt($r['tanggal_selesai'] ?? null);
        $jadwal  = ($mulai && $selesai) ? ($mulai.' s.d. '.$selesai) : ($mulai ?? $selesai ?? '-');

        // rakit nama pembimbing + gelar
        $pemb = '-';
        if (!empty($r['pembimbing_nama'])) {
          $tmp = [];
          if (!empty($r['gelar_depan'])) $tmp[] = trim($r['gelar_depan']);
          $tmp[] = $r['pembimbing_nama'];
          $pemb = implode(' ', $tmp);
          if (!empty($r['gelar_belakang'])) $pemb .= ', ' . $r['gelar_belakang'];
        }
      ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= h($r['nim']  ?? '-') ?></td>
        <td><?= h($r['nama'] ?? '-') ?></td>
        <td><?= h($r['prodi_nama']  ?? '-') ?></td>
        <td><?= h($jadwal) ?></td>
        <td><?= h($r['magang_nama'] ?? '-') ?></td>
        <td><?= h($pemb) ?></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" style="text-align:center;">Tidak ada data</td></tr>
    <?php endif; ?>
  </tbody>
</table>

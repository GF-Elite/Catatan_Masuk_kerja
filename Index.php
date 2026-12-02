<?php
require __DIR__ . '/config.php';

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));

$stmt = db()->prepare('SELECT * FROM work_records WHERE work_date BETWEEN ? AND ? ORDER BY work_date DESC');
$stmt->execute([$start, $end]);
$records = $stmt->fetchAll();

$totalDays = count($records);
$morning = count(array_filter($records, fn($r) => $r['shift'] === 'Pagi'));
$night = count(array_filter($records, fn($r) => $r['shift'] === 'Malam'));
$other = $totalDays - $morning - $night;
$totalHours = 0.0;
foreach ($records as $r) {
    $in = strtotime($r['work_date'] . ' ' . $r['time_in']);
    $outDate = $r['work_date'];
    if ($r['time_out'] <= $r['time_in']) $outDate = date('Y-m-d', strtotime($outDate . ' +1 day'));
    $out = strtotime($outDate . ' ' . $r['time_out']);
    $totalHours += max(0, ($out - $in) / 3600);
}
$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>KerjaKu - Catatan Hari Kerja</title>
<link rel="stylesheet" href="./assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="brand-icon">K</span><div><strong>KerjaKu</strong><small>Catatan hari kerja</small></div></div>
  <a class="btn btn-light" href="./form.php">＋ Tambah kerja</a>
</header>
<main class="container">
  <?php if ($flash): ?>
    <div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
  <?php endif; ?>
  <section class="welcome">
    <div><p class="eyebrow">REKAP KEHADIRAN</p><h1>Catatan kerja kamu</h1><p class="muted">Masukkan hari kerja sendiri, KerjaKu akan menghitung rekapnya.</p></div>
    <form method="get" class="month-picker">
      <label for="month">Pilih bulan</label>
      <input type="month" id="month" name="month" value="<?= h($month) ?>">
      <button class="btn btn-dark" type="submit">Tampilkan</button>
    </form>
  </section>

  <section class="stats">
    <article class="stat-card primary"><span>Total hari masuk</span><strong><?= $totalDays ?></strong><small>Hari pada bulan terpilih</small></article>
    <article class="stat-card"><span>Shift pagi</span><strong><?= $morning ?></strong><small>08.00 – 20.00</small></article>
    <article class="stat-card"><span>Shift malam</span><strong><?= $night ?></strong><small>20.00 – 08.00</small></article>
    <article class="stat-card"><span>Total jam tercatat</span><strong><?= number_format($totalHours, 1, ',', '.') ?></strong><small>Jam kerja berdasarkan jam input</small></article>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div><h2>Riwayat kerja</h2><p class="muted"><?= h(date('F Y', strtotime($start))) ?> · <?= $totalDays ?> catatan</p></div>
      <a class="btn btn-green" href="export.php?month=<?= h($month) ?>">⇩ Ekspor Excel</a>
    </div>
    <?php if (!$records): ?>
      <div class="empty"><div class="empty-icon">▤</div><h3>Belum ada catatan</h3><p>Tambahkan tanggal masuk kerja kamu untuk mulai membuat rekap.</p><a class="btn btn-dark" href="./form.php">Tambah hari kerja</a></div>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Tanggal masuk</th><th>Shift</th><th>Jam masuk</th><th>Jam pulang</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($records as $r): ?>
        <tr>
          <td data-label="Tanggal"><strong><?= h(date('d-m-Y', strtotime($r['work_date']))) ?></strong></td>
          <td data-label="Shift"><span class="pill <?= $r['shift']==='Pagi'?'morning':($r['shift']==='Malam'?'night':'other') ?>"><?= h($r['shift']) ?></span></td>
          <td data-label="Masuk"><?= h(substr($r['time_in'],0,5)) ?></td>
          <td data-label="Pulang"><?= h(substr($r['time_out'],0,5)) ?></td>
          <td data-label="Keterangan"><?= h($r['notes'] ?: '-') ?></td>
          <td data-label="Aksi"><div class="actions"><a href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="delete.php" onsubmit="return confirm('Hapus catatan tanggal ini?')">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="link-danger" type="submit">Hapus</button>
            </form></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
    <div class="panel-foot"><span>Rekap bulan <?= h(date('m/Y', strtotime($start))) ?></span><strong><?= $totalDays ?> hari masuk · <?= $morning ?> pagi · <?= $night ?> malam</strong></div>
  </section>
  <p class="footnote">Data tersimpan di database MySQL lokal pada perangkat/server kamu.</p>
</main>
</body></html>

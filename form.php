<?php
require __DIR__ . '/config.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$data = ['work_date'=>date('Y-m-d'),'shift'=>'Pagi','time_in'=>'08:00','time_out'=>'20:00','notes'=>''];
if ($id) {
    $q = db()->prepare('SELECT * FROM work_records WHERE id=?');
    $q->execute([$id]);
    $found = $q->fetch();
    if (!$found) { flash('error','Catatan tidak ditemukan.'); redirect(); }
    $data = $found;
}
$flash = get_flash();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $id?'Edit':'Tambah' ?> Catatan - KerjaKu</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="topbar"><a class="brand brand-link" href="kerja2/index.php"><span class="brand-icon">K</span><div><strong>KerjaKu</strong><small>Catatan hari kerja</small></div></a><a class="btn btn-light" href="./index.php">← Kembali</a></header>
<main class="container narrow">
  <section class="form-panel">
    <p class="eyebrow"><?= $id?'UBAH CATATAN':'CATATAN BARU' ?></p><h1><?= $id?'Edit hari kerja':'Tambah hari kerja' ?></h1>
    <p class="muted">Isi tanggal yang benar-benar kamu masuki kerja.</p>
    <?php if ($flash): ?><div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <form method="post" action="save.php" class="work-form">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <label>Tanggal masuk kerja<input type="date" name="work_date" value="<?= h($data['work_date']) ?>" required></label>
      <label>Shift<select name="shift" id="shift"><option value="Pagi" <?= $data['shift']==='Pagi'?'selected':'' ?>>Pagi</option><option value="Malam" <?= $data['shift']==='Malam'?'selected':'' ?>>Malam</option><option value="Lainnya" <?= $data['shift']==='Lainnya'?'selected':'' ?>>Lainnya</option></select></label>
      <div class="two-cols"><label>Jam masuk<input type="time" name="time_in" id="time_in" value="<?= h(substr($data['time_in'],0,5)) ?>" required></label><label>Jam pulang<input type="time" name="time_out" id="time_out" value="<?= h(substr($data['time_out'],0,5)) ?>" required></label></div>
      <label>Keterangan (opsional)<input type="text" name="notes" maxlength="255" value="<?= h($data['notes']) ?>" placeholder="Contoh: lembur, ganti shift..."></label>
      <p class="hint">Shift malam boleh memiliki jam pulang lebih awal dari jam masuk, misalnya 20:00–08:00. Jam pulang akan dihitung pada hari berikutnya.</p>
      <div class="form-actions"><a class="btn btn-light" href="index.php">Batal</a><button class="btn btn-dark" type="submit">Simpan catatan</button></div>
    </form>
  </section>
</main>
<script>
document.getElementById('shift').addEventListener('change', function(){
  const presets = {Pagi:['08:00','20:00'], Malam:['20:00','08:00']};
  if (presets[this.value]) {
    document.getElementById('time_in').value = presets[this.value][0];
    document.getElementById('time_out').value = presets[this.value][1];
  }
});
</script>
</body></html>

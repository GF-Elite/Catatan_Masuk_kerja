<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect();
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$date = trim($_POST['work_date'] ?? '');
$shift = $_POST['shift'] ?? '';
$timeIn = $_POST['time_in'] ?? '';
$timeOut = $_POST['time_out'] ?? '';
$notes = trim($_POST['notes'] ?? '');
$validDate = DateTime::createFromFormat('Y-m-d', $date);
if (!$validDate || $validDate->format('Y-m-d') !== $date ||
    !in_array($shift, ['Pagi','Malam','Lainnya'], true) ||
    !preg_match('/^\d{2}:\d{2}$/', $timeIn) ||
    !preg_match('/^\d{2}:\d{2}$/', $timeOut) || strlen($notes) > 255) {
    flash('error','Data belum benar. Periksa tanggal, shift, dan jam.');
    redirect($id ? 'form.php?id='.$id : 'form.php');
}
try {
    if ($id) {
        $stmt = db()->prepare('UPDATE work_records SET work_date=?, shift=?, time_in=?, time_out=?, notes=? WHERE id=?');
        $stmt->execute([$date,$shift,$timeIn,$timeOut,$notes ?: null,$id]);
        flash('success','Catatan kerja berhasil diperbarui.');
    } else {
        $stmt = db()->prepare('INSERT INTO work_records (work_date,shift,time_in,time_out,notes) VALUES (?,?,?,?,?)');
        $stmt->execute([$date,$shift,$timeIn,$timeOut,$notes ?: null]);
        flash('success','Hari kerja berhasil ditambahkan.');
    }
    redirect('index.php?month='.substr($date,0,7));
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('error','Tanggal tersebut sudah memiliki catatan. Edit catatan yang sudah ada jika ingin mengubahnya.');
    } else {
        flash('error','Terjadi kesalahan database. Periksa pengaturan MySQL.');
    }
    redirect($id ? 'form.php?id='.$id : 'form.php');
}

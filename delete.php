<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect();
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    $stmt = db()->prepare('DELETE FROM work_records WHERE id=?');
    $stmt->execute([$id]);
    flash('success','Catatan kerja berhasil dihapus.');
}
redirect();

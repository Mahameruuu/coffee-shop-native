<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
try {
    db_prepare_and_execute('DELETE FROM member WHERE id_member = ?', 'i', [$id]);
    set_flash('success', 'Data member berhasil dihapus.');
} catch (Throwable $exception) {
    set_flash('error', 'Data member gagal dihapus.');
}
redirect('index.php?module=member');

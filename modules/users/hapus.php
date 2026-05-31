<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
if ((int) $_SESSION['user']['id'] === $id) {
    set_flash('error', 'User yang sedang login tidak dapat dihapus.');
    redirect('index.php?module=users');
}
try {
    db_prepare_and_execute('DELETE FROM users WHERE id = ?', 'i', [$id]);
    set_flash('success', 'User berhasil dihapus.');
} catch (Throwable $exception) {
    set_flash('error', 'User gagal dihapus.');
}
redirect('index.php?module=users');

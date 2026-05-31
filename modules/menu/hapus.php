<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
try {
    db_prepare_and_execute('DELETE FROM menu WHERE id_menu = ?', 'i', [$id]);
    set_flash('success', 'Menu berhasil dihapus.');
} catch (Throwable $exception) {
    set_flash('error', 'Menu tidak dapat dihapus karena masih dipakai transaksi.');
}
redirect('index.php?module=menu');

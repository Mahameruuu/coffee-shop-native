<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
try {
    db_prepare_and_execute('DELETE FROM kasir WHERE id_kasir = ?', 'i', [$id]);
    set_flash('success', 'Data kasir berhasil dihapus.');
} catch (Throwable $exception) {
    set_flash('error', 'Data kasir tidak dapat dihapus karena masih dipakai transaksi.');
}
redirect('index.php?module=kasir');

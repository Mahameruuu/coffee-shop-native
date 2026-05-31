<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Tambah Menu';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_menu = trim((string) ($_POST['nama_menu'] ?? ''));
    $harga = (float) ($_POST['harga'] ?? 0);

    if ($nama_menu === '') {
        $error = 'Nama menu wajib diisi.';
    } elseif ($harga < 0) {
        $error = 'Harga tidak boleh negatif.';
    } else {
        db_prepare_and_execute(
            'INSERT INTO menu (nama_menu, harga) VALUES (?, ?)',
            'sd',
            [$nama_menu, $harga]
        );
        set_flash('success', 'Menu berhasil ditambahkan.');
        redirect('index.php?module=menu');
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h5 class="mb-0">Tambah Menu</h5></div><div class="card-body">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
            <form method="post">
                <div class="mb-3"><label class="form-label">Nama Menu</label><input type="text" name="nama_menu" class="form-control" value="<?= h(old('nama_menu')); ?>"></div>
                <div class="mb-3"><label class="form-label">Harga</label><input type="number" min="0" step="0.01" name="harga" class="form-control" value="<?= h(old('harga')); ?>"></div>
                <button class="btn btn-dark">Simpan</button>
                <a href="index.php?module=menu" class="btn btn-secondary">Kembali</a>
            </form>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

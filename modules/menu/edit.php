<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$row = db_fetch_one('SELECT * FROM menu WHERE id_menu = '.$id);
if (!$row) {
    set_flash('error', 'Data menu tidak ditemukan.');
    redirect('index.php?module=menu');
}

$pageTitle = 'Edit Menu';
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
            'UPDATE menu SET nama_menu = ?, harga = ? WHERE id_menu = ?',
            'sdi',
            [$nama_menu, $harga, $id]
        );
        set_flash('success', 'Menu berhasil diperbarui.');
        redirect('index.php?module=menu');
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h5 class="mb-0">Edit Menu</h5></div><div class="card-body">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
            <form method="post">
                <div class="mb-3"><label class="form-label">Nama Menu</label><input type="text" name="nama_menu" class="form-control" value="<?= h(old('nama_menu', $row['nama_menu'])); ?>"></div>
                <div class="mb-3"><label class="form-label">Harga</label><input type="number" min="0" step="0.01" name="harga" class="form-control" value="<?= h(old('harga', (string) $row['harga'])); ?>"></div>
                <button class="btn btn-dark">Update</button>
                <a href="index.php?module=menu" class="btn btn-secondary">Kembali</a>
            </form>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

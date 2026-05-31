<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Tambah Kasir';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kasir = trim((string) ($_POST['nama_kasir'] ?? ''));
    $id_cabang = trim((string) ($_POST['id_cabang'] ?? ''));

    if ($nama_kasir === '') {
        $error = 'Nama kasir wajib diisi.';
    } else {
        $idCabangValue = $id_cabang === '' ? 'NULL' : (string) ((int) $id_cabang);
        $namaKasirEscaped = db_escape($nama_kasir);
        db_connect()->query("INSERT INTO kasir (nama_kasir, id_cabang) VALUES ('{$namaKasirEscaped}', {$idCabangValue})");
        set_flash('success', 'Data kasir berhasil ditambahkan.');
        redirect('index.php?module=kasir');
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0">Tambah Kasir</h5></div>
            <div class="card-body">
                <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Nama Kasir</label>
                        <input type="text" name="nama_kasir" class="form-control" value="<?= h(old('nama_kasir')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Cabang</label>
                        <input type="number" min="1" name="id_cabang" class="form-control" value="<?= h(old('id_cabang')); ?>">
                    </div>
                    <button class="btn btn-dark">Simpan</button>
                    <a href="index.php?module=kasir" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
        </div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

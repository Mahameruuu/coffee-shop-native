<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$row = db_fetch_one('SELECT * FROM kasir WHERE id_kasir = '.$id);
if (!$row) {
    set_flash('error', 'Data kasir tidak ditemukan.');
    redirect('index.php?module=kasir');
}

$pageTitle = 'Edit Kasir';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kasir = trim((string) ($_POST['nama_kasir'] ?? ''));
    $id_cabang = trim((string) ($_POST['id_cabang'] ?? ''));

    if ($nama_kasir === '') {
        $error = 'Nama kasir wajib diisi.';
    } else {
        $idCabangValue = $id_cabang === '' ? 'NULL' : (string) ((int) $id_cabang);
        $namaKasirEscaped = db_escape($nama_kasir);
        db_connect()->query("UPDATE kasir SET nama_kasir = '{$namaKasirEscaped}', id_cabang = {$idCabangValue} WHERE id_kasir = {$id}");
        set_flash('success', 'Data kasir berhasil diperbarui.');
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
            <div class="card-header bg-white"><h5 class="mb-0">Edit Kasir</h5></div>
            <div class="card-body">
                <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Nama Kasir</label>
                        <input type="text" name="nama_kasir" class="form-control" value="<?= h(old('nama_kasir', $row['nama_kasir'])); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Cabang</label>
                        <input type="number" min="1" name="id_cabang" class="form-control" value="<?= h(old('id_cabang', (string) $row['id_cabang'])); ?>">
                    </div>
                    <button class="btn btn-dark">Update</button>
                    <a href="index.php?module=kasir" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
        </div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

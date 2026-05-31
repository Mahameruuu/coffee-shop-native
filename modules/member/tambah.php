<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Tambah Member';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_member = trim((string) ($_POST['nama_member'] ?? ''));
    $total_poin = (int) ($_POST['total_poin'] ?? 0);

    if ($nama_member === '') {
        $error = 'Nama member wajib diisi.';
    } else {
        db_prepare_and_execute(
            'INSERT INTO member (nama_member, total_poin) VALUES (?, ?)',
            'si',
            [$nama_member, $total_poin]
        );
        set_flash('success', 'Data member berhasil ditambahkan.');
        redirect('index.php?module=member');
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h5 class="mb-0">Tambah Member</h5></div><div class="card-body">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
            <form method="post">
                <div class="mb-3"><label class="form-label">Nama Member</label><input type="text" name="nama_member" class="form-control" value="<?= h(old('nama_member')); ?>"></div>
                <div class="mb-3"><label class="form-label">Total Poin</label><input type="number" min="0" name="total_poin" class="form-control" value="<?= h(old('total_poin', '0')); ?>"></div>
                <button class="btn btn-dark">Simpan</button>
                <a href="index.php?module=member" class="btn btn-secondary">Kembali</a>
            </form>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

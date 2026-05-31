<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$row = db_fetch_one('SELECT * FROM member WHERE id_member = '.$id);
if (!$row) {
    set_flash('error', 'Data member tidak ditemukan.');
    redirect('index.php?module=member');
}

$pageTitle = 'Edit Member';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_member = trim((string) ($_POST['nama_member'] ?? ''));
    $total_poin = (int) ($_POST['total_poin'] ?? 0);

    if ($nama_member === '') {
        $error = 'Nama member wajib diisi.';
    } else {
        db_prepare_and_execute(
            'UPDATE member SET nama_member = ?, total_poin = ? WHERE id_member = ?',
            'sii',
            [$nama_member, $total_poin, $id]
        );
        set_flash('success', 'Data member berhasil diperbarui.');
        redirect('index.php?module=member');
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h5 class="mb-0">Edit Member</h5></div><div class="card-body">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
            <form method="post">
                <div class="mb-3"><label class="form-label">Nama Member</label><input type="text" name="nama_member" class="form-control" value="<?= h(old('nama_member', $row['nama_member'])); ?>"></div>
                <div class="mb-3"><label class="form-label">Total Poin</label><input type="number" min="0" name="total_poin" class="form-control" value="<?= h(old('total_poin', (string) $row['total_poin'])); ?>"></div>
                <button class="btn btn-dark">Update</button>
                <a href="index.php?module=member" class="btn btn-secondary">Kembali</a>
            </form>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

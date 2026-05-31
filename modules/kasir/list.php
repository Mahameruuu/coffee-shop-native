<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Data Kasir';
$search = trim((string) ($_GET['search'] ?? ''));
$sql = 'SELECT * FROM kasir';
if ($search !== '') {
    $searchEscaped = db_escape($search);
    $sql .= " WHERE nama_kasir LIKE '%{$searchEscaped}%'";
}
$sql .= ' ORDER BY id_kasir DESC';
$rows = db_fetch_all($sql);

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper">
        <div class="content-area">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">Master Kasir</h3>
                <a href="index.php?module=kasir&action=tambah" class="btn btn-dark">Tambah Kasir</a>
            </div>
            <?php if ($flash = get_flash('success')): ?><div class="alert alert-success"><?= h($flash); ?></div><?php endif; ?>
            <?php if ($flash = get_flash('error')): ?><div class="alert alert-danger"><?= h($flash); ?></div><?php endif; ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form class="row g-2 mb-3">
                        <input type="hidden" name="module" value="kasir">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" placeholder="Cari nama kasir" value="<?= h($search); ?>">
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-outline-secondary">Cari</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Nama Kasir</th>
                                <th>ID Cabang</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="4" class="text-center py-4">Data belum tersedia.</td></tr>
                            <?php else: foreach ($rows as $row): ?>
                                <tr>
                                    <td><?= h((string) $row['id_kasir']); ?></td>
                                    <td><?= h($row['nama_kasir']); ?></td>
                                    <td><?= h($row['id_cabang'] ?: '-'); ?></td>
                                    <td class="text-end">
                                        <a href="index.php?module=kasir&action=edit&id=<?= (int) $row['id_kasir']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="index.php?module=kasir&action=hapus&id=<?= (int) $row['id_kasir']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data kasir ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

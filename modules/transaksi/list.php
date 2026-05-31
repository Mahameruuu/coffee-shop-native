<?php
require_once __DIR__.'/../../includes/auth.php';
require_login();

$pageTitle = 'Riwayat Transaksi';
$search = trim((string) ($_GET['search'] ?? ''));
$start = trim((string) ($_GET['start_date'] ?? ''));
$end = trim((string) ($_GET['end_date'] ?? ''));

$conditions = [];
if ($search !== '') {
    $conditions[] = "t.no_bon LIKE '%".db_escape($search)."%'";
}
if ($start !== '') {
    $conditions[] = "DATE(t.tanggal_waktu) >= '".db_escape($start)."'";
}
if ($end !== '') {
    $conditions[] = "DATE(t.tanggal_waktu) <= '".db_escape($end)."'";
}

$sql = "
    SELECT t.*, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
";
if (!empty($conditions)) {
    $sql .= ' WHERE '.implode(' AND ', $conditions);
}
$sql .= ' ORDER BY t.tanggal_waktu DESC';
$rows = db_fetch_all($sql);

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Riwayat Transaksi</h3>
            <a href="index.php?module=transaksi&action=tambah" class="btn btn-dark">Transaksi Baru</a>
        </div>
        <?php if ($flash = get_flash('success')): ?><div class="alert alert-success"><?= h($flash); ?></div><?php endif; ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form class="row g-2 mb-3">
                    <input type="hidden" name="module" value="transaksi">
                    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Cari No Bon" value="<?= h($search); ?>"></div>
                    <div class="col-md-3"><input type="date" name="start_date" class="form-control" value="<?= h($start); ?>"></div>
                    <div class="col-md-3"><input type="date" name="end_date" class="form-control" value="<?= h($end); ?>"></div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-light"><tr><th>No Bon</th><th>Tanggal</th><th>Kasir</th><th>Member</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="6" class="text-center py-4">Belum ada transaksi.</td></tr>
                        <?php else: foreach ($rows as $row): ?>
                            <tr>
                                <td><?= h($row['no_bon']); ?></td>
                                <td><?= h(format_datetime($row['tanggal_waktu'])); ?></td>
                                <td><?= h($row['nama_kasir']); ?></td>
                                <td><?= h($row['nama_member'] ?: '-'); ?></td>
                                <td class="text-end"><?= h(format_currency((float) $row['total_bayar'])); ?></td>
                                <td class="text-end">
                                    <a href="index.php?module=transaksi&action=detail&id=<?= (int) $row['id_transaksi']; ?>" class="btn btn-sm btn-primary">Detail</a>
                                    <a href="index.php?module=transaksi&action=receipt&id=<?= (int) $row['id_transaksi']; ?>" class="btn btn-sm btn-secondary">Struk</a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

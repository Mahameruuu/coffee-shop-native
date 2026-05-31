<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$month = (int) ($_GET['month'] ?? date('m'));
$year = (int) ($_GET['year'] ?? date('Y'));
$pageTitle = 'Laporan Bulanan';
$condition = "MONTH(t.tanggal_waktu) = {$month} AND YEAR(t.tanggal_waktu) = {$year}";
$transactions = db_fetch_all("
    SELECT t.*, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
    WHERE {$condition}
    ORDER BY t.tanggal_waktu DESC
");
$summary = db_fetch_one("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_bayar), 0) AS total_penjualan,
        COALESCE(SUM(ppn), 0) AS total_ppn,
        COALESCE(SUM(voucher), 0) AS total_voucher
    FROM transaksi t
    WHERE {$condition}
");

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <h3 class="mb-3">Laporan Bulanan</h3>
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <form class="row g-2">
                <input type="hidden" name="module" value="laporan">
                <input type="hidden" name="action" value="bulanan">
                <div class="col-md-3"><input type="number" min="1" max="12" name="month" class="form-control" value="<?= h((string) $month); ?>"></div>
                <div class="col-md-3"><input type="number" min="2020" name="year" class="form-control" value="<?= h((string) $year); ?>"></div>
                <div class="col-auto"><button class="btn btn-dark">Tampilkan</button></div>
                <div class="col-auto"><a href="modules/laporan/export.php?jenis=bulanan&format=pdf&month=<?= (int) $month; ?>&year=<?= (int) $year; ?>" class="btn btn-danger">Export PDF</a></div>
                <div class="col-auto"><a href="modules/laporan/export.php?jenis=bulanan&format=xls&month=<?= (int) $month; ?>&year=<?= (int) $year; ?>" class="btn btn-success">Export Excel</a></div>
                <div class="col-auto"><a href="index.php?module=laporan&action=harian" class="btn btn-outline-secondary">Harian</a></div>
                <div class="col-auto"><a href="index.php?module=laporan&action=tahunan" class="btn btn-outline-secondary">Tahunan</a></div>
            </form>
        </div></div>
        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><small>Total Penjualan</small><h5><?= h(format_currency((float) $summary['total_penjualan'])); ?></h5></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><small>Total Transaksi</small><h5><?= h((string) $summary['total_transaksi']); ?></h5></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><small>Total PPN</small><h5><?= h(format_currency((float) $summary['total_ppn'])); ?></h5></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><small>Total Voucher</small><h5><?= h(format_currency((float) $summary['total_voucher'])); ?></h5></div></div></div>
        </div>
        <div class="card border-0 shadow-sm"><div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead class="table-light"><tr><th>No Bon</th><th>Tanggal</th><th>Kasir</th><th>Member</th><th class="text-end">PPN</th><th class="text-end">Voucher</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="7" class="text-center py-4">Tidak ada data laporan.</td></tr>
                <?php else: foreach ($transactions as $trx): ?>
                    <tr>
                        <td><?= h($trx['no_bon']); ?></td>
                        <td><?= h(format_datetime($trx['tanggal_waktu'])); ?></td>
                        <td><?= h($trx['nama_kasir']); ?></td>
                        <td><?= h($trx['nama_member'] ?: '-'); ?></td>
                        <td class="text-end"><?= h(format_currency((float) $trx['ppn'])); ?></td>
                        <td class="text-end"><?= h(format_currency((float) $trx['voucher'])); ?></td>
                        <td class="text-end"><?= h(format_currency((float) $trx['total_bayar'])); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

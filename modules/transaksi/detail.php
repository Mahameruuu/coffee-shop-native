<?php
require_once __DIR__.'/../../includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$pageTitle = 'Detail Transaksi';
$transaksi = db_fetch_one("
    SELECT t.*, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
    WHERE t.id_transaksi = {$id}
    LIMIT 1
");
if (!$transaksi) {
    set_flash('error', 'Transaksi tidak ditemukan.');
    redirect('index.php?module=transaksi');
}

$details = db_fetch_all("
    SELECT d.*, m.nama_menu
    FROM detail_transaksi d
    INNER JOIN menu m ON m.id_menu = d.id_menu
    WHERE d.id_transaksi = {$id}
    ORDER BY d.id_detail ASC
");

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Detail Transaksi <?= h($transaksi['no_bon']); ?></h3>
            <div>
                <a href="index.php?module=transaksi" class="btn btn-outline-secondary">Kembali</a>
                <a href="index.php?module=transaksi&action=receipt&id=<?= (int) $transaksi['id_transaksi']; ?>" class="btn btn-dark">Cetak Struk</a>
            </div>
        </div>
        <?php if ($flash = get_flash('success')): ?><div class="alert alert-success"><?= h($flash); ?></div><?php endif; ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <div class="mb-2"><strong>No Bon:</strong> <?= h($transaksi['no_bon']); ?></div>
                    <div class="mb-2"><strong>Tanggal:</strong> <?= h(format_datetime($transaksi['tanggal_waktu'])); ?></div>
                    <div class="mb-2"><strong>Kasir:</strong> <?= h($transaksi['nama_kasir']); ?></div>
                    <div class="mb-2"><strong>Member:</strong> <?= h($transaksi['nama_member'] ?: '-'); ?></div>
                    <div class="mb-2"><strong>Voucher:</strong> <?= h(format_currency((float) $transaksi['voucher'])); ?></div>
                    <div class="mb-2"><strong>PPN:</strong> <?= h(format_currency((float) $transaksi['ppn'])); ?></div>
                    <div class="mb-2"><strong>Total Bayar:</strong> <?= h(format_currency((float) $transaksi['total_bayar'])); ?></div>
                    <div class="mb-2"><strong>Uang Tunai:</strong> <?= h(format_currency((float) $transaksi['uang_tunai'])); ?></div>
                    <div class="mb-2"><strong>Kembalian:</strong> <?= h(format_currency((float) $transaksi['kembalian'])); ?></div>
                    <div><strong>Poin:</strong> <?= h((string) $transaksi['poin_transaksi']); ?></div>
                </div></div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white"><h5 class="mb-0">Item Menu</h5></div>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead class="table-light"><tr><th>Menu</th><th>Qty</th><th class="text-end">Harga</th><th class="text-end">Diskon</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                            <?php foreach ($details as $detail): ?>
                                <tr>
                                    <td><?= h($detail['nama_menu']); ?></td>
                                    <td><?= h((string) $detail['qty']); ?></td>
                                    <td class="text-end"><?= h(format_currency((float) $detail['harga_satuan'])); ?></td>
                                    <td class="text-end"><?= h(format_currency((float) $detail['diskon'])); ?></td>
                                    <td class="text-end"><?= h(format_currency((float) $detail['subtotal'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

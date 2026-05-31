<?php
require_once __DIR__.'/../../includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$transaksi = db_fetch_one("
    SELECT t.*, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
    WHERE t.id_transaksi = {$id}
    LIMIT 1
");
if (!$transaksi) {
    redirect('index.php?module=transaksi');
}
$details = db_fetch_all("
    SELECT d.*, m.nama_menu
    FROM detail_transaksi d
    INNER JOIN menu m ON m.id_menu = d.id_menu
    WHERE d.id_transaksi = {$id}
    ORDER BY d.id_detail ASC
");
$pageTitle = 'Cetak Struk';
include __DIR__.'/../../includes/header.php';
?>
<div class="container py-4">
    <div class="text-center no-print mb-3">
        <button onclick="window.print()" class="btn btn-dark">Print Struk</button>
        <a href="index.php?module=transaksi&action=detail&id=<?= (int) $id; ?>" class="btn btn-outline-secondary">Kembali</a>
    </div>
    <div class="receipt shadow p-4">
        <div class="text-center">
            <h4 class="mb-1">Coffee Shop</h4>
            <div>Jl. Contoh No. 123</div>
            <div>Telp: 0812-3456-7890</div>
        </div>
        <hr>
        <div>No Bon: <?= h($transaksi['no_bon']); ?></div>
        <div>Tanggal: <?= h(format_datetime($transaksi['tanggal_waktu'])); ?></div>
        <div>Kasir: <?= h($transaksi['nama_kasir']); ?></div>
        <div>Member: <?= h($transaksi['nama_member'] ?: '-'); ?></div>
        <hr>
        <table class="w-100">
            <tbody>
            <?php foreach ($details as $detail): ?>
                <tr>
                    <td colspan="2"><?= h($detail['nama_menu']); ?></td>
                </tr>
                <tr>
                    <td><?= h((string) $detail['qty']); ?> x <?= h(number_format((float) $detail['harga_satuan'], 0, ',', '.')); ?></td>
                    <td class="text-end"><?= h(number_format((float) $detail['subtotal'], 0, ',', '.')); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <hr>
        <div class="d-flex justify-content-between"><span>Voucher</span><span><?= h(format_currency((float) $transaksi['voucher'])); ?></span></div>
        <div class="d-flex justify-content-between"><span>PPN</span><span><?= h(format_currency((float) $transaksi['ppn'])); ?></span></div>
        <div class="d-flex justify-content-between"><strong>Total</strong><strong><?= h(format_currency((float) $transaksi['total_bayar'])); ?></strong></div>
        <div class="d-flex justify-content-between"><span>Tunai</span><span><?= h(format_currency((float) $transaksi['uang_tunai'])); ?></span></div>
        <div class="d-flex justify-content-between"><span>Kembalian</span><span><?= h(format_currency((float) $transaksi['kembalian'])); ?></span></div>
        <div class="d-flex justify-content-between"><span>Poin</span><span><?= h((string) $transaksi['poin_transaksi']); ?></span></div>
        <hr>
        <div class="text-center">Terima kasih telah berbelanja</div>
    </div>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

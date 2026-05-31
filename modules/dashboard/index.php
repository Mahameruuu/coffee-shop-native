<?php
require_once __DIR__.'/../../includes/auth.php';
require_login();

$pageTitle = 'Dashboard';
$stats = db_fetch_one("
    SELECT
        (SELECT COUNT(*) FROM transaksi) AS total_transaksi,
        (SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi) AS total_pendapatan,
        (SELECT COUNT(*) FROM member) AS total_member,
        (SELECT COUNT(*) FROM menu) AS total_menu,
        (SELECT COUNT(*) FROM kasir) AS total_kasir
");
$recentTransactions = db_fetch_all("
    SELECT t.no_bon, t.tanggal_waktu, t.total_bayar, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
    ORDER BY t.tanggal_waktu DESC
    LIMIT 5
");

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper">
        <div class="content-area">
            <div class="row g-4 mb-4">
                <?php
                $cards = [
                    ['title' => 'Total Transaksi', 'value' => $stats['total_transaksi'], 'icon' => 'bi-receipt', 'color' => 'bg-primary-subtle text-primary'],
                    ['title' => 'Total Pendapatan', 'value' => format_currency((float) $stats['total_pendapatan']), 'icon' => 'bi-cash-coin', 'color' => 'bg-success-subtle text-success'],
                    ['title' => 'Total Member', 'value' => $stats['total_member'], 'icon' => 'bi-people', 'color' => 'bg-warning-subtle text-warning'],
                    ['title' => 'Total Menu', 'value' => $stats['total_menu'], 'icon' => 'bi-cup-hot', 'color' => 'bg-info-subtle text-info'],
                    ['title' => 'Total Kasir', 'value' => $stats['total_kasir'], 'icon' => 'bi-person-badge', 'color' => 'bg-danger-subtle text-danger'],
                ];
                foreach ($cards as $card):
                ?>
                    <div class="col-md-6 col-xl">
                        <div class="card stat-card shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="text-muted small"><?= h($card['title']); ?></div>
                                        <div class="fs-4 fw-bold mt-2"><?= h((string) $card['value']); ?></div>
                                    </div>
                                    <span class="icon <?= h($card['color']); ?>">
                                        <i class="bi <?= h($card['icon']); ?>"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Transaksi Terbaru</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                        <tr>
                            <th>No Bon</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Member</th>
                            <th class="text-end">Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentTransactions)): ?>
                            <tr><td colspan="5" class="text-center py-4">Belum ada transaksi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $transaction): ?>
                                <tr>
                                    <td><?= h($transaction['no_bon']); ?></td>
                                    <td><?= h(format_datetime($transaction['tanggal_waktu'])); ?></td>
                                    <td><?= h($transaction['nama_kasir']); ?></td>
                                    <td><?= h($transaction['nama_member'] ?: '-'); ?></td>
                                    <td class="text-end"><?= h(format_currency((float) $transaction['total_bayar'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

<div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebarMenu">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
            <a href="index.php?module=dashboard" class="list-group-item list-group-item-action <?= active_menu('dashboard') ? 'active' : ''; ?>">Dashboard</a>
            <a href="index.php?module=transaksi&action=tambah" class="list-group-item list-group-item-action <?= active_menu('transaksi') ? 'active' : ''; ?>">Transaksi POS</a>
            <!-- <a href="index.php?module=kasir" class="list-group-item list-group-item-action <?= active_menu('kasir') ? 'active' : ''; ?>">Master Kasir</a> -->
            <!-- <a href="index.php?module=member" class="list-group-item list-group-item-action <?= active_menu('member') ? 'active' : ''; ?>">Master Member</a> -->
            <!-- <a href="index.php?module=menu" class="list-group-item list-group-item-action <?= active_menu('menu') ? 'active' : ''; ?>">Master Menu</a> -->
            <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                <a href="index.php?module=users" class="list-group-item list-group-item-action <?= active_menu('users') ? 'active' : ''; ?>">Master User</a>
                <a href="index.php?module=laporan&action=harian" class="list-group-item list-group-item-action <?= active_menu('laporan') ? 'active' : ''; ?>">Laporan</a>
            <?php endif; ?>
        </div>
    </div>
</div>

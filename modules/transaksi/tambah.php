<?php
require_once __DIR__.'/../../includes/auth.php';
require_login();

$pageTitle = 'Transaksi POS';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kasir = (int) ($_POST['id_kasir'] ?? 0);
    $id_member = (int) ($_POST['id_member'] ?? 0);
    $voucher = (float) ($_POST['voucher'] ?? 0);
    $uang_tunai = (float) ($_POST['uang_tunai'] ?? 0);
    $menu_ids = $_POST['items']['id_menu'] ?? [];
    $qtys = $_POST['items']['qty'] ?? [];
    $diskons = $_POST['items']['diskon'] ?? [];

    if ($id_kasir <= 0) {
        $error = 'Kasir wajib dipilih.';
    } elseif (empty($menu_ids)) {
        $error = 'Minimal harus ada satu menu.';
    } else {
        $items = [];
        $grandSubtotal = 0;

        foreach ($menu_ids as $index => $menuId) {
            $menuId = (int) $menuId;
            $qty = (int) ($qtys[$index] ?? 0);
            $diskon = (float) ($diskons[$index] ?? 0);

            if ($menuId <= 0 || $qty <= 0) {
                continue;
            }

            $menu = db_prepare_and_execute('SELECT id_menu, nama_menu, harga FROM menu WHERE id_menu = ? LIMIT 1', 'i', [$menuId])->get_result()->fetch_assoc();
            if (!$menu) {
                continue;
            }

            $harga = (float) $menu['harga'];
            $lineGross = $qty * $harga;
            if ($diskon > $lineGross) {
                $error = 'Diskon item tidak boleh melebihi subtotal item.';
                break;
            }

            $lineSubtotal = $lineGross - $diskon;
            $grandSubtotal += $lineSubtotal;
            $items[] = [
                'id_menu' => $menuId,
                'qty' => $qty,
                'harga' => $harga,
                'diskon' => $diskon,
                'subtotal' => $lineSubtotal,
            ];
        }

        if ($error === '' && empty($items)) {
            $error = 'Data item transaksi belum valid.';
        }

        if ($error === '' && $voucher > $grandSubtotal) {
            $error = 'Voucher tidak boleh melebihi subtotal.';
        }

        $ppn = $grandSubtotal * 0.11;
        $total_bayar = $grandSubtotal + $ppn - $voucher;
        $kembalian = $uang_tunai - $total_bayar;
        $poin = (int) floor($total_bayar / 10000);

        if ($error === '' && $uang_tunai < $total_bayar) {
            $error = 'Uang tunai tidak cukup.';
        }

        if ($error === '') {
            $conn = db_connect();
            $conn->begin_transaction();

            try {
                $no_bon = generate_no_bon();
                $noBonEscaped = db_escape($no_bon);
                $memberValue = $id_member > 0 ? (string) $id_member : 'NULL';
                db_connect()->query("
                    INSERT INTO transaksi (no_bon, tanggal_waktu, id_kasir, id_member, voucher, ppn, total_bayar, uang_tunai, kembalian, poin_transaksi)
                    VALUES ('{$noBonEscaped}', NOW(), {$id_kasir}, {$memberValue}, {$voucher}, {$ppn}, {$total_bayar}, {$uang_tunai}, {$kembalian}, {$poin})
                ");
                $id_transaksi = $conn->insert_id;

                foreach ($items as $item) {
                    db_prepare_and_execute(
                        'INSERT INTO detail_transaksi (id_transaksi, id_menu, qty, harga_satuan, subtotal, diskon) VALUES (?, ?, ?, ?, ?, ?)',
                        'iiiddd',
                        [$id_transaksi, $item['id_menu'], $item['qty'], $item['harga'], $item['subtotal'], $item['diskon']]
                    );
                }

                if ($id_member > 0) {
                    db_prepare_and_execute('UPDATE member SET total_poin = total_poin + ? WHERE id_member = ?', 'ii', [$poin, $id_member]);
                }

                $conn->commit();
                set_flash('success', 'Transaksi berhasil disimpan.');
                redirect('index.php?module=transaksi&action=detail&id='.$id_transaksi);
            } catch (Throwable $exception) {
                $conn->rollback();
                $error = 'Transaksi gagal disimpan: '.$exception->getMessage();
            }
        }
    }
}

$kasirs = db_fetch_all('SELECT * FROM kasir ORDER BY nama_kasir ASC');
$members = db_fetch_all('SELECT * FROM member ORDER BY nama_member ASC');
$menus = db_fetch_all('SELECT * FROM menu ORDER BY nama_menu ASC');

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Transaksi POS</h3>
            <a href="index.php?module=transaksi" class="btn btn-outline-secondary">Riwayat Transaksi</a>
        </div>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
        <form method="post" class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Item Transaksi</h5>
                        <button type="button" class="btn btn-sm btn-dark" id="add-item">Tambah Item</button>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Pilih Kasir</label>
                                <select name="id_kasir" class="form-select" required>
                                    <option value="">- Pilih Kasir -</option>
                                    <?php foreach ($kasirs as $kasir): ?>
                                        <option value="<?= (int) $kasir['id_kasir']; ?>" <?= (string) $kasir['id_kasir'] === old('id_kasir') ? 'selected' : ''; ?>><?= h($kasir['nama_kasir']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pilih Member</label>
                                <select name="id_member" class="form-select">
                                    <option value="">- Non Member -</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?= (int) $member['id_member']; ?>" <?= (string) $member['id_member'] === old('id_member') ? 'selected' : ''; ?>><?= h($member['nama_member']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div id="transaction-items">
                            <div class="transaction-item border rounded-3 p-3 mb-3">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label">Menu</label>
                                        <select name="items[id_menu][]" class="form-select menu-select">
                                            <option value="">- Pilih Menu -</option>
                                            <?php foreach ($menus as $menu): ?>
                                                <option value="<?= (int) $menu['id_menu']; ?>" data-harga="<?= (float) $menu['harga']; ?>"><?= h($menu['nama_menu']); ?> - <?= h(format_currency((float) $menu['harga'])); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Qty</label>
                                        <input type="number" min="1" name="items[qty][]" class="form-control item-qty" value="1">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Harga</label>
                                        <input type="number" step="0.01" class="form-control item-harga" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Diskon</label>
                                        <input type="number" min="0" step="0.01" name="items[diskon][]" class="form-control item-diskon" value="0">
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <button type="button" class="btn btn-outline-danger remove-item">&times;</button>
                                    </div>
                                    <div class="col-12">
                                        <div class="small text-muted">Subtotal Item: <span class="item-subtotal-text">Rp 0</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white"><h5 class="mb-0">Ringkasan Pembayaran</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Voucher</label>
                            <input type="number" min="0" step="0.01" name="voucher" id="voucher" class="form-control" value="<?= h(old('voucher', '0')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Uang Tunai</label>
                            <input type="number" min="0" step="0.01" name="uang_tunai" id="uang_tunai" class="form-control" value="<?= h(old('uang_tunai', '0')); ?>">
                        </div>
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong id="preview-subtotal">Rp 0</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>PPN 11%</span><strong id="preview-ppn">Rp 0</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Total Bayar</span><strong id="preview-total">Rp 0</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Kembalian</span><strong id="preview-kembalian">Rp 0</strong></div>
                            <div class="d-flex justify-content-between"><span>Poin</span><strong id="preview-poin">0</strong></div>
                        </div>
                        <button class="btn btn-success w-100 mt-3">Simpan Transaksi</button>
                    </div>
                </div>
            </div>
        </form>
    </div></main>
</div>

<script type="text/template" id="transaction-item-template">
    <div class="transaction-item border rounded-3 p-3 mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Menu</label>
                <select name="items[id_menu][]" class="form-select menu-select">
                    <option value="">- Pilih Menu -</option>
                    <?php foreach ($menus as $menu): ?>
                        <option value="<?= (int) $menu['id_menu']; ?>" data-harga="<?= (float) $menu['harga']; ?>"><?= h($menu['nama_menu']); ?> - <?= h(format_currency((float) $menu['harga'])); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Qty</label>
                <input type="number" min="1" name="items[qty][]" class="form-control item-qty" value="1">
            </div>
            <div class="col-md-2">
                <label class="form-label">Harga</label>
                <input type="number" step="0.01" class="form-control item-harga" readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">Diskon</label>
                <input type="number" min="0" step="0.01" name="items[diskon][]" class="form-control item-diskon" value="0">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-outline-danger remove-item">&times;</button>
            </div>
            <div class="col-12">
                <div class="small text-muted">Subtotal Item: <span class="item-subtotal-text">Rp 0</span></div>
            </div>
        </div>
    </div>
</script>
<?php include __DIR__.'/../../includes/footer.php'; ?>

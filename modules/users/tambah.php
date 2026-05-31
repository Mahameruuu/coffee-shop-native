<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Tambah User';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $role = trim((string) ($_POST['role'] ?? 'kasir'));
    $password = (string) ($_POST['password'] ?? '');
    $password_confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!in_array($role, ['admin', 'kasir'], true)) {
        $error = 'Role tidak valid.';
    } elseif ($password !== $password_confirmation) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $existing = db_prepare_and_execute('SELECT id FROM users WHERE email = ? LIMIT 1', 's', [$email])->get_result()->fetch_assoc();
        if ($existing) {
            $error = 'Email sudah digunakan.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            db_prepare_and_execute(
                'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
                'ssss',
                [$name, $email, $hashed, $role]
            );
            set_flash('success', 'User berhasil ditambahkan.');
            redirect('index.php?module=users');
        }
    }
}

include __DIR__.'/../../includes/header.php';
include __DIR__.'/../../includes/navbar.php';
?>
<div class="layout-row">
    <?php include __DIR__.'/../../includes/sidebar.php'; ?>
    <main class="content-wrapper"><div class="content-area">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h5 class="mb-0">Tambah User</h5></div><div class="card-body">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error); ?></div><?php endif; ?>
            <form method="post">
                <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="name" class="form-control" value="<?= h(old('name')); ?>"></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= h(old('email')); ?>"></div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="admin" <?= old('role') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="kasir" <?= old('role', 'kasir') === 'kasir' ? 'selected' : ''; ?>>Kasir</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Konfirmasi Password</label><input type="password" name="password_confirmation" class="form-control"></div>
                <button class="btn btn-dark">Simpan</button>
                <a href="index.php?module=users" class="btn btn-secondary">Kembali</a>
            </form>
        </div></div>
    </div></main>
</div>
<?php include __DIR__.'/../../includes/footer.php'; ?>

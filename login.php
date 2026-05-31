<?php

require_once __DIR__.'/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $emailEscaped = db_escape($email);
        $user = db_fetch_one("SELECT id, name, email, password, role FROM users WHERE email = '{$emailEscaped}' LIMIT 1");

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email atau password salah.';
        } else {
            login_user($user);
            set_flash('success', 'Login berhasil.');
            redirect('index.php');
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-5">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-2">Coffee Shop Login</h2>
                    <p class="text-muted">Masuk menggunakan akun admin atau kasir.</p>

                    <?php if ($flash = get_flash('error')): ?>
                        <div class="alert alert-danger"><?= h($flash); ?></div>
                    <?php endif; ?>
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= h($error); ?></div>
                    <?php endif; ?>
                    <?php if ($flash = get_flash('success')): ?>
                        <div class="alert alert-success"><?= h($flash); ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= h(old('email')); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Login</button>
                    </form>

                    <div class="mt-4 small text-muted">
                        <div>Admin: admin@coffee.com / admin123</div>
                        <div>Kasir: kasir@coffee.com / kasir123</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

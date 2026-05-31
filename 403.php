<?php

require_once __DIR__.'/includes/auth.php';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Forbidden</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 520px;">
        <div class="card-body p-5 text-center">
            <h1 class="display-5 fw-bold text-danger">403</h1>
            <p class="lead">Anda tidak memiliki akses ke halaman ini.</p>
            <a href="index.php" class="btn btn-dark">Kembali ke Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>

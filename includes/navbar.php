<?php $user = current_user(); ?>
<nav class="navbar navbar-expand-lg navbar-dark topbar shadow-sm">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
            <i class="bi bi-list"></i>
        </button>
        <span class="navbar-brand mb-0 h1">Coffee Shop App</span>
        <div class="ms-auto d-flex align-items-center gap-3 text-white">
            <div class="text-end small">
                <div class="fw-semibold"><?= h($user['name'] ?? ''); ?></div>
                <div><?= h(strtoupper($user['role'] ?? '')); ?></div>
            </div>
            <a href="logout.php" class="btn btn-warning btn-sm">Logout</a>
        </div>
    </div>
</nav>

<?php
// includes/header.php
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/dashboard.php">
            <i class="bi bi-mortarboard-fill"></i> <?= SITE_NAME ?>
        </a>
        <?php if (isLoggedIn()): ?>
        <div class="navbar-nav ms-auto flex-row gap-3 align-items-center">
            <span class="text-white">
                <i class="bi bi-person-circle"></i>
                <?= htmlspecialchars($_SESSION['username']) ?>
                <span class="badge bg-warning text-dark ms-1"><?= $_SESSION['role'] ?></span>
            </span>
            <a href="/logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right"></i> خروج
            </a>
        </div>
        <?php endif; ?>
    </div>
</nav>

<div class="container-fluid mt-3">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

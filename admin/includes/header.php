<?php
require_once dirname(__DIR__, 2) . '/config.php';

if (!isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — Админ-панель' : 'Админ-панель' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark" style="background: var(--dark);">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= SITE_URL ?>/admin/">
                <i class="bi bi-speedometer2 me-2"></i>Админ-панель
            </a>
            <div class="d-flex align-items-center">
                <a href="<?= SITE_URL ?>" class="btn btn-outline-light btn-sm me-2" target="_blank">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Сайт
                </a>
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['username']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= SITE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Выход</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid p-0">
        <div class="row g-0 admin-layout">
            <!-- Сайдбар -->
            <div class="col-md-3 col-lg-2">
                <div class="admin-sidebar">
                    <nav class="nav flex-column">
                        <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/">
                            <i class="bi bi-speedometer2"></i>Дашборд
                        </a>
                        <a class="nav-link <?= $currentPage === 'competitions.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/competitions.php">
                            <i class="bi bi-trophy"></i>Турниры
                        </a>
                        <a class="nav-link <?= $currentPage === 'teams.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/teams.php">
                            <i class="bi bi-shield"></i>Команды
                        </a>
                        <a class="nav-link <?= $currentPage === 'standings.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/standings.php">
                            <i class="bi bi-table"></i>Таблицы
                        </a>
                        <a class="nav-link <?= $currentPage === 'broadcasts.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/broadcasts.php">
                            <i class="bi bi-broadcast"></i>Трансляции
                        </a>
                        <a class="nav-link <?= $currentPage === 'comments.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/comments.php">
                            <i class="bi bi-chat-dots"></i>Комментарии
                        </a>
                        <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/users.php">
                            <i class="bi bi-people"></i>Пользователи
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Основной контент -->
            <main class="col-md-9 col-lg-10 py-4 px-4" style="min-height: calc(100vh - 56px); background: var(--gray-50);">
                <?php 
                $flash = getFlash();
                if ($flash): 
                ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

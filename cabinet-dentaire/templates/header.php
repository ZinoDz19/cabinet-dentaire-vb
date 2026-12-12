<?php
use App\Core\Config;

$appName = (string) Config::get('app.name', 'DentaCare');
$pageTitle = $pageTitle ?? 'Accueil';
$activeMenu = $activeMenu ?? '';
$scripts = $scripts ?? [];
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle . ' · ' . $appName) ?></title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= $layoutName === 'auth' ? 'auth-body' : '' ?>">
<?php if ($layoutName === 'app' && $user !== null): ?>
<div class="app-shell">
    <?php require TEMPLATE_PATH . '/sidebar.php'; ?>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    <div class="app-main">
        <header class="topbar">
            <button type="button" class="btn-icon menu-toggle" id="menu-toggle" aria-label="Ouvrir le menu"><?= icon('menu') ?></button>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-user">
                <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user->getNomComplet(), 0, 1))) ?></span>
                <span class="user-meta">
                    <strong><?= e($user->getNomComplet()) ?></strong>
                    <small><?= e($user->getRole()->label()) ?></small>
                </span>
                <form method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-light btn-sm" title="Se déconnecter"><?= icon('log-out', 16) ?> <span class="hide-sm">Déconnexion</span></button>
                </form>
            </div>
        </header>
        <main class="content">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'success' ? 'success' : 'info') ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" data-dismiss aria-label="Fermer"><?= icon('x', 16) ?></button>
                </div>
            <?php endforeach; ?>
<?php endif; ?>

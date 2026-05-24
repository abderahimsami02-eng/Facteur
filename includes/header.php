<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<?php
// Charger logo depuis DB (une seule fois par page)
$_ent = getEntreprise();
$_logoUrl = !empty($_ent['logo_path']) ? BASE_URL . $_ent['logo_path'] : '';
$_nomInitiales = strtoupper(substr($_ent['nom'] ?? 'SWV', 0, 3));
?>
<div class="app-layout">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <?php if ($_logoUrl): ?>
                <div class="brand-logo-img">
                    <img src="<?= htmlspecialchars($_logoUrl) ?>" alt="Logo" class="sidebar-logo-img">
                </div>
            <?php else: ?>
                <div class="brand-logo"><i class="fas fa-file-invoice"></i></div>
            <?php endif; ?>
            <div class="brand-name">SWV Factures</div>
            <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Principal</span>
                <a href="<?= BASE_URL ?>index.php" class="nav-item <?= ($activePage??'')==='dashboard' ? 'active':'' ?>">
                    <i class="fas fa-chart-pie"></i><span>Dashboard</span>
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Documents</span>
                <a href="<?= BASE_URL ?>pages/documents.php?type=facture" class="nav-item <?= ($activePage??'')==='factures' ? 'active':'' ?>">
                    <i class="fas fa-file-invoice-dollar"></i><span>Factures</span>
                </a>
                <a href="<?= BASE_URL ?>pages/documents.php?type=devis" class="nav-item <?= ($activePage??'')==='devis' ? 'active':'' ?>">
                    <i class="fas fa-file-alt"></i><span>Devis</span>
                </a>
                <a href="<?= BASE_URL ?>pages/documents.php?type=commande" class="nav-item <?= ($activePage??'')==='commandes' ? 'active':'' ?>">
                    <i class="fas fa-shopping-cart"></i><span>Bons de commande</span>
                </a>
                <a href="<?= BASE_URL ?>pages/documents.php?type=livraison" class="nav-item <?= ($activePage??'')==='livraisons' ? 'active':'' ?>">
                    <i class="fas fa-truck"></i><span>Bons de livraison</span>
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Gestion</span>
                <a href="<?= BASE_URL ?>pages/clients.php" class="nav-item <?= ($activePage??'')==='clients' ? 'active':'' ?>">
                    <i class="fas fa-users"></i><span>Clients</span>
                </a>
                <a href="<?= BASE_URL ?>pages/produits.php" class="nav-item <?= ($activePage??'')==='produits' ? 'active':'' ?>">
                    <i class="fas fa-boxes"></i><span>Produits</span>
                </a>
                <a href="<?= BASE_URL ?>pages/suivi.php" class="nav-item <?= ($activePage ?? '') === 'suivi' ? 'active' : '' ?>">
                    <i class="fas fa-truck"></i><span>Suivi</span>
                </a>
                <a href="<?= BASE_URL ?>pages/parametres.php" class="nav-item <?= ($activePage??'')==='parametres' ? 'active':'' ?>">
                    <i class="fas fa-cog"></i><span>Paramètres</span>
                </a>
            </div>
        </nav>

        <div class="sidebar-footer">
            <?php if ($_logoUrl): ?>
            <div class="sidebar-footer-logo">
                <img src="<?= htmlspecialchars($_logoUrl) ?>" alt="<?= htmlspecialchars($_ent['nom']??'') ?>">
            </div>
            <?php else: ?>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars(currentUser()['username']) ?></span>
            </div>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>logout.php" class="btn-logout" title="Déconnexion"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div class="page-title"><h1><?= htmlspecialchars($pageTitle ?? '') ?></h1></div>
            <?php if ($_logoUrl): ?>
            <div class="topbar-logo no-print">
                <img src="<?= htmlspecialchars($_logoUrl) ?>" alt="Logo" style="max-height:36px;max-width:120px;object-fit:contain;opacity:.85">
            </div>
            <?php endif; ?>
            <div class="topbar-actions"><?= $topbarActions ?? '' ?></div>
        </div>
        <div class="content-area">
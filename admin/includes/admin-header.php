<?php
/**
 * HOLY SAVEUR - Admin Header (Layout)
 */
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$adminPage = basename($_SERVER['PHP_SELF'], '.php');
$notifCount = countUnreadNotifications(null, 'admin');

// Stats rapides pour sidebar
$db = getDB();
$pendingOrders = $db->query("SELECT COUNT(*) as c FROM orders WHERE statut = 'en_attente'")->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | Admin' : 'Administration' ?> - <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-sidebar-header">
                <span class="brand-icon">🍽️</span>
                <span class="brand-text">Holy<span class="brand-accent">Saveur</span></span>
            </div>
            <nav class="admin-nav">
                <div class="admin-nav-section">
                    <div class="admin-nav-title">Principal</div>
                    <a href="<?= BASE_URL ?>/admin/" class="admin-nav-link <?= $adminPage === 'index' ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="<?= BASE_URL ?>/admin/orders.php" class="admin-nav-link <?= $adminPage === 'orders' ? 'active' : '' ?>">
                        <i class="fas fa-shopping-bag"></i> Commandes
                        <?php if ($pendingOrders > 0): ?>
                            <span class="admin-nav-badge"><?= $pendingOrders ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="admin-nav-section">
                    <div class="admin-nav-title">Catalogue</div>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="admin-nav-link <?= $adminPage === 'products' ? 'active' : '' ?>">
                        <i class="fas fa-hamburger"></i> Plats
                    </a>
                    <a href="<?= BASE_URL ?>/admin/categories.php" class="admin-nav-link <?= $adminPage === 'categories' ? 'active' : '' ?>">
                        <i class="fas fa-th-large"></i> Catégories
                    </a>
                </div>
                <div class="admin-nav-section">
                    <div class="admin-nav-title">Gestion</div>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="admin-nav-link <?= $adminPage === 'users' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i> Utilisateurs
                    </a>
                    <a href="<?= BASE_URL ?>/admin/notifications.php" class="admin-nav-link <?= $adminPage === 'notifications' ? 'active' : '' ?>">
                        <i class="fas fa-bell"></i> Notifications
                        <?php if ($notifCount > 0): ?>
                            <span class="admin-nav-badge"><?= $notifCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="admin-nav-section">
                    <div class="admin-nav-title">Autre</div>
                    <a href="<?= BASE_URL ?>/" class="admin-nav-link" target="_blank">
                        <i class="fas fa-external-link-alt"></i> Voir le site
                    </a>
                    <a href="<?= BASE_URL ?>/logout.php" class="admin-nav-link" style="color:var(--danger);">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main -->
        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button id="adminSidebarToggle" class="nav-action-btn" style="display:none;">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h2><?= $pageTitle ?? 'Administration' ?></h2>
                </div>
                <div class="admin-topbar-right">
                    <a href="<?= BASE_URL ?>/admin/notifications.php" class="nav-action-btn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($notifCount > 0): ?><span class="badge-count"><?= $notifCount ?></span><?php endif; ?>
                    </a>
                    <div class="nav-user-btn">
                        <div class="user-avatar-small"><?= strtoupper(substr($_SESSION['user_prenom'],0,1)) ?></div>
                        <span style="font-size:0.85rem;font-weight:500;"><?= clean($_SESSION['user_prenom']) ?></span>
                    </div>
                </div>
            </header>
            <div class="admin-content">
                <!-- Toast -->
                <div class="toast-container" id="toastContainer"><?php displayFlashMessages(); ?></div>

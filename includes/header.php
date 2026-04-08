<?php
/**
 * HOLY SAVEUR - Header commun
 * Navbar sticky + menu mobile + notifications
 */
require_once __DIR__ . '/functions.php';

$cartCount = isLoggedIn() ? getCartCount() : 0;
$notifCount = isLoggedIn() ? countUnreadNotifications($_SESSION['user_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= SITE_DESCRIPTION ?>">
    <title><?= isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' - ' . SITE_DESCRIPTION ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- CSS Principal -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <!-- Loader -->
    <div class="page-loader" id="pageLoader">
        <div class="loader-content">
            <div class="loader-logo">🍽️</div>
            <div class="loader-spinner"></div>
            <p>Chargement...</p>
        </div>
    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toastContainer">
        <?php displayFlashMessages(); ?>
    </div>

    <!-- Navbar -->
    <nav class="navbar" id="navbar">
        <div class="container navbar-container">
            <!-- Logo -->
            <a href="<?= BASE_URL ?>/" class="navbar-brand">
                <span class="brand-icon">🍽️</span>
                <span class="brand-text">Holy<span class="brand-accent">Saveur</span></span>
            </a>

            <!-- Navigation Links (Desktop) -->
            <ul class="navbar-menu" id="navMenu">
                <li><a href="<?= BASE_URL ?>/" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Accueil
                </a></li>
                <li><a href="<?= BASE_URL ?>/menu.php" class="nav-link <?= $currentPage === 'menu' ? 'active' : '' ?>">
                    <i class="fas fa-utensils"></i> Menu
                </a></li>
                <?php if (isLoggedIn()): ?>
                <li><a href="<?= BASE_URL ?>/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a></li>
                <?php endif; ?>
            </ul>

            <!-- Right Side Actions -->
            <div class="navbar-actions">
                <!-- Search Toggle -->
                <button class="nav-action-btn" id="searchToggle" title="Rechercher">
                    <i class="fas fa-search"></i>
                </button>

                <?php if (isLoggedIn()): ?>
                    <!-- Notifications -->
                    <div class="nav-dropdown" id="notifDropdown">
                        <button class="nav-action-btn" id="notifToggle" title="Notifications">
                            <i class="fas fa-bell"></i>
                            <?php if ($notifCount > 0): ?>
                                <span class="badge-count"><?= $notifCount ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu notif-dropdown" id="notifMenu">
                            <div class="dropdown-header">
                                <h4>Notifications</h4>
                                <?php if ($notifCount > 0): ?>
                                    <a href="<?= BASE_URL ?>/notifications.php?action=read_all" class="mark-read">Tout marquer comme lu</a>
                                <?php endif; ?>
                            </div>
                            <div class="dropdown-body" id="notifList">
                                <?php 
                                $notifications = getUnreadNotifications($_SESSION['user_id']);
                                if (empty($notifications)): ?>
                                    <div class="empty-notif">
                                        <i class="fas fa-bell-slash"></i>
                                        <p>Aucune notification</p>
                                    </div>
                                <?php else:
                                    foreach ($notifications as $notif): ?>
                                        <a href="<?= $notif['lien'] ? BASE_URL . '/' . $notif['lien'] : '#' ?>" class="notif-item <?= $notif['lue'] ? '' : 'unread' ?>">
                                            <div class="notif-icon">
                                                <?php 
                                                $icons = ['commande' => 'fa-shopping-bag', 'inscription' => 'fa-user-plus', 'livraison' => 'fa-truck', 'systeme' => 'fa-cog', 'promo' => 'fa-tag'];
                                                echo '<i class="fas ' . ($icons[$notif['type']] ?? 'fa-bell') . '"></i>';
                                                ?>
                                            </div>
                                            <div class="notif-content">
                                                <strong><?= clean($notif['titre']) ?></strong>
                                                <p><?= clean($notif['message']) ?></p>
                                                <small><?= timeAgo($notif['created_at']) ?></small>
                                            </div>
                                        </a>
                                    <?php endforeach;
                                endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Cart -->
                    <a href="<?= BASE_URL ?>/cart.php" class="nav-action-btn" title="Panier">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge-count cart-count" id="cartBadge" <?= $cartCount == 0 ? 'style="display:none"' : '' ?>><?= $cartCount ?></span>
                    </a>

                    <!-- User Menu -->
                    <div class="nav-dropdown" id="userDropdown">
                        <button class="nav-user-btn" id="userToggle">
                            <div class="user-avatar-small">
                                <?= strtoupper(substr($_SESSION['user_prenom'], 0, 1)) ?>
                            </div>
                            <span class="user-name-nav"><?= clean($_SESSION['user_prenom']) ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu user-dropdown">
                            <div class="dropdown-user-info">
                                <div class="user-avatar-medium">
                                    <?= strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <strong><?= clean($_SESSION['user_prenom']) . ' ' . clean($_SESSION['user_nom']) ?></strong>
                                    <small><?= clean($_SESSION['user_email']) ?></small>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a href="<?= BASE_URL ?>/profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i> Mon Profil
                            </a>
                            <a href="<?= BASE_URL ?>/dashboard.php" class="dropdown-item">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a href="<?= BASE_URL ?>/dashboard.php?tab=orders" class="dropdown-item">
                                <i class="fas fa-receipt"></i> Mes Commandes
                            </a>
                            <a href="<?= BASE_URL ?>/dashboard.php?tab=favorites" class="dropdown-item">
                                <i class="fas fa-heart"></i> Mes Favoris
                            </a>
                            <?php if (isAdmin()): ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= BASE_URL ?>/admin/" class="dropdown-item text-accent">
                                    <i class="fas fa-shield-alt"></i> Administration
                                </a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt"></i> Déconnexion
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Login/Register for guests -->
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline btn-sm nav-login-btn">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-sm nav-register-btn">
                        Inscription
                    </a>
                <?php endif; ?>

                <!-- Mobile Menu Toggle -->
                <button class="nav-action-btn mobile-toggle" id="mobileToggle">
                    <i class="fas fa-bars" id="menuIcon"></i>
                </button>
            </div>
        </div>

        <!-- Search Bar (expandable) -->
        <div class="search-overlay" id="searchOverlay">
            <div class="container">
                <form action="<?= BASE_URL ?>/menu.php" method="GET" class="search-form">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Rechercher un plat, une catégorie..." autocomplete="off" id="searchInput">
                    <button type="button" class="search-close" id="searchClose">
                        <i class="fas fa-times"></i>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar Menu -->
    <div class="mobile-sidebar" id="mobileSidebar">
        <div class="sidebar-overlay" id="sidebarOverlay"></div>
        <div class="sidebar-content">
            <div class="sidebar-header">
                <span class="brand-icon">🍽️</span>
                <span class="brand-text">Holy<span class="brand-accent">Saveur</span></span>
                <button class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
            </div>
            <?php if (isLoggedIn()): ?>
                <div class="sidebar-user">
                    <div class="user-avatar-medium">
                        <?= strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)) ?>
                    </div>
                    <div>
                        <strong><?= clean($_SESSION['user_prenom']) . ' ' . clean($_SESSION['user_nom']) ?></strong>
                        <small><?= clean($_SESSION['user_email']) ?></small>
                    </div>
                </div>
            <?php endif; ?>
            <ul class="sidebar-menu">
                <li><a href="<?= BASE_URL ?>/" class="<?= $currentPage === 'index' ? 'active' : '' ?>"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="<?= BASE_URL ?>/menu.php" class="<?= $currentPage === 'menu' ? 'active' : '' ?>"><i class="fas fa-utensils"></i> Menu</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?= BASE_URL ?>/cart.php" class="<?= $currentPage === 'cart' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Panier <span class="sidebar-badge"><?= $cartCount ?></span></a></li>
                    <li><a href="<?= BASE_URL ?>/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>/profile.php"><i class="fas fa-user"></i> Mon Profil</a></li>
                    <li><a href="<?= BASE_URL ?>/dashboard.php?tab=orders"><i class="fas fa-receipt"></i> Mes Commandes</a></li>
                    <li><a href="<?= BASE_URL ?>/dashboard.php?tab=favorites"><i class="fas fa-heart"></i> Mes Favoris</a></li>
                    <?php if (isAdmin()): ?>
                        <li class="sidebar-divider"></li>
                        <li><a href="<?= BASE_URL ?>/admin/" class="text-accent"><i class="fas fa-shield-alt"></i> Administration</a></li>
                    <?php endif; ?>
                    <li class="sidebar-divider"></li>
                    <li><a href="<?= BASE_URL ?>/logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                <?php else: ?>
                    <li class="sidebar-divider"></li>
                    <li><a href="<?= BASE_URL ?>/login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Main Content Container -->
    <main class="main-content">

<?php
/**
 * HOLY SAVEUR - Dashboard utilisateur
 */
$pageTitle = 'Dashboard';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

// Statistiques
$stmt = $db->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$stmt->execute([$userId]);
$totalOrders = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COALESCE(SUM(montant_final), 0) as total FROM orders WHERE user_id = ? AND statut != 'annulee'");
$stmt->execute([$userId]);
$totalSpent = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ? AND statut IN ('en_attente','confirmee','en_preparation','en_livraison')");
$stmt->execute([$userId]);
$activeOrders = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM favorites WHERE user_id = ?");
$stmt->execute([$userId]);
$totalFavs = $stmt->fetch()['total'];

// Commandes
$stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

// Favoris
$stmt = $db->prepare("SELECT p.*, c.nom as categorie_nom FROM favorites f JOIN products p ON f.product_id = p.id JOIN categories c ON p.category_id = c.id WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->execute([$userId]);
$favorites = $stmt->fetchAll();

// Notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE (user_id = ? OR destinataire = 'tous') AND destinataire != 'admin' ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$activeTab = $_GET['tab'] ?? 'overview';

require_once 'includes/header.php';
?>

<section class="dashboard-page">
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-welcome">
                <h1>Bonjour, <?= clean($_SESSION['user_prenom']) ?> 👋</h1>
                <p>Bienvenue sur votre tableau de bord</p>
            </div>
            <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary">
                <i class="fas fa-utensils"></i> Commander
            </a>
        </div>

        <!-- Stats -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-card-icon orange"><i class="fas fa-shopping-bag"></i></div>
                <div class="stat-value"><?= $totalOrders ?></div>
                <div class="stat-label">Commandes</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon green"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-value"><?= formatPrice($totalSpent) ?></div>
                <div class="stat-label">Total dépensé</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon blue"><i class="fas fa-spinner"></i></div>
                <div class="stat-value"><?= $activeOrders ?></div>
                <div class="stat-label">En cours</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon red"><i class="fas fa-heart"></i></div>
                <div class="stat-value"><?= $totalFavs ?></div>
                <div class="stat-label">Favoris</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="dashboard-tabs">
            <button class="tab-btn <?= $activeTab === 'overview' ? 'active' : '' ?>" data-tab="overview" onclick="switchTab('overview')">
                <i class="fas fa-home"></i> Aperçu
            </button>
            <button class="tab-btn <?= $activeTab === 'orders' ? 'active' : '' ?>" data-tab="orders" onclick="switchTab('orders')">
                <i class="fas fa-receipt"></i> Commandes
            </button>
            <button class="tab-btn <?= $activeTab === 'favorites' ? 'active' : '' ?>" data-tab="favorites" onclick="switchTab('favorites')">
                <i class="fas fa-heart"></i> Favoris
            </button>
            <button class="tab-btn <?= $activeTab === 'notifications' ? 'active' : '' ?>" data-tab="notifications" onclick="switchTab('notifications')">
                <i class="fas fa-bell"></i> Notifications
            </button>
        </div>

        <!-- Tab: Overview -->
        <div class="tab-content <?= $activeTab === 'overview' ? 'active' : '' ?>" id="tab-overview">
            <h3 style="margin-bottom:16px;">Commandes récentes</h3>
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h3>Aucune commande</h3>
                    <p>Vous n'avez pas encore passé de commande.</p>
                    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary">Découvrir le menu</a>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                            <tr>
                                <td><strong><?= $order['numero_commande'] ?></strong></td>
                                <td><?= formatDate($order['created_at']) ?></td>
                                <td><?= formatPrice($order['montant_final']) ?></td>
                                <td><?= orderStatusBadge($order['statut']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/order-detail.php?id=<?= $order['id'] ?>" class="action-btn" title="Voir">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Orders -->
        <div class="tab-content <?= $activeTab === 'orders' ? 'active' : '' ?>" id="tab-orders">
            <h3 style="margin-bottom:16px;">Toutes mes commandes</h3>
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>Aucune commande</h3>
                    <p>Votre historique de commandes est vide.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr><th>N° Commande</th><th>Date</th><th>Articles</th><th>Montant</th><th>Paiement</th><th>Statut</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): 
                                $stmt2 = $db->prepare("SELECT COUNT(*) as c FROM order_items WHERE order_id = ?");
                                $stmt2->execute([$order['id']]);
                                $nbItems = $stmt2->fetch()['c'];
                            ?>
                            <tr>
                                <td><strong><?= $order['numero_commande'] ?></strong></td>
                                <td><?= formatDate($order['created_at']) ?></td>
                                <td><?= $nbItems ?> article<?= $nbItems > 1 ? 's' : '' ?></td>
                                <td><strong><?= formatPrice($order['montant_final']) ?></strong></td>
                                <td><span class="badge badge-secondary"><?= ucfirst(str_replace('_',' ',$order['methode_paiement'])) ?></span></td>
                                <td><?= orderStatusBadge($order['statut']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/order-detail.php?id=<?= $order['id'] ?>" class="action-btn"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Favorites -->
        <div class="tab-content <?= $activeTab === 'favorites' ? 'active' : '' ?>" id="tab-favorites">
            <h3 style="margin-bottom:16px;">Mes favoris (<?= count($favorites) ?>)</h3>
            <?php if (empty($favorites)): ?>
                <div class="empty-state">
                    <i class="fas fa-heart"></i>
                    <h3>Aucun favori</h3>
                    <p>Ajoutez des plats à vos favoris pour les retrouver facilement.</p>
                    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary">Explorer le menu</a>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($favorites as $p): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $p['image'] ?>" alt="<?= clean($p['nom']) ?>"
                                 onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop'">
                            <button class="product-fav active" onclick="toggleFavorite(<?= $p['id'] ?>, this); setTimeout(()=>location.reload(),500);">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?= clean($p['categorie_nom']) ?></div>
                            <h3 class="product-name"><a href="<?= BASE_URL ?>/product.php?id=<?= $p['id'] ?>"><?= clean($p['nom']) ?></a></h3>
                            <div class="product-footer">
                                <span class="price-current"><?= formatPrice($p['prix_promo'] ?: $p['prix']) ?></span>
                                <button class="product-add-btn" onclick="addToCart(<?= $p['id'] ?>)"><i class="fas fa-plus"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Notifications -->
        <div class="tab-content <?= $activeTab === 'notifications' ? 'active' : '' ?>" id="tab-notifications">
            <h3 style="margin-bottom:16px;">Notifications</h3>
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>Aucune notification</h3>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                <div style="display:flex;align-items:flex-start;gap:14px;padding:16px;background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-md);margin-bottom:10px;<?= !$n['lue'] ? 'border-left:3px solid var(--primary);' : '' ?>">
                    <div class="notif-icon">
                        <?php
                        $icons = ['commande'=>'fa-shopping-bag','livraison'=>'fa-truck','systeme'=>'fa-cog','promo'=>'fa-tag','inscription'=>'fa-user-plus'];
                        echo '<i class="fas '.($icons[$n['type']] ?? 'fa-bell').'"></i>';
                        ?>
                    </div>
                    <div style="flex:1;">
                        <strong style="font-size:0.95rem;"><?= clean($n['titre']) ?></strong>
                        <p style="font-size:0.85rem;color:var(--text-muted);margin-top:4px;"><?= clean($n['message']) ?></p>
                        <small style="color:var(--text-muted);"><?= timeAgo($n['created_at']) ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

<?php
/**
 * HOLY SAVEUR - Admin Dashboard
 */
$pageTitle = 'Dashboard';
require_once 'includes/admin-header.php';

$db = getDB();

// Statistiques globales
$totalOrders = $db->query("SELECT COUNT(*) as c FROM orders")->fetch()['c'];
$totalRevenue = $db->query("SELECT COALESCE(SUM(montant_final), 0) as c FROM orders WHERE statut != 'annulee'")->fetch()['c'];
$totalUsers = $db->query("SELECT COUNT(*) as c FROM users WHERE role = 'user'")->fetch()['c'];
$totalProducts = $db->query("SELECT COUNT(*) as c FROM products")->fetch()['c'];
$pendingOrders = $db->query("SELECT COUNT(*) as c FROM orders WHERE statut = 'en_attente'")->fetch()['c'];
$todayOrders = $db->query("SELECT COUNT(*) as c FROM orders WHERE DATE(created_at) = CURDATE()")->fetch()['c'];
$todayRevenue = $db->query("SELECT COALESCE(SUM(montant_final), 0) as c FROM orders WHERE DATE(created_at) = CURDATE() AND statut != 'annulee'")->fetch()['c'];

// Commandes récentes
$recentOrders = $db->query("SELECT o.*, u.prenom, u.nom, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

// Produits populaires
$popularProducts = $db->query("SELECT p.nom, p.image, p.prix, COUNT(oi.id) as total_commandes, SUM(oi.quantite) as total_qty FROM order_items oi JOIN products p ON oi.product_id = p.id GROUP BY oi.product_id ORDER BY total_qty DESC LIMIT 5")->fetchAll();

// Nouveaux utilisateurs
$newUsers = $db->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<!-- Stats Cards -->
<div class="admin-stats-grid">
    <div class="admin-stat-card">
        <div class="admin-stat-icon" style="background:rgba(255,107,0,0.15);color:var(--primary);">
            <i class="fas fa-shopping-bag"></i>
        </div>
        <div class="admin-stat-info">
            <div class="stat-value"><?= $totalOrders ?></div>
            <div class="stat-label">Total commandes</div>
        </div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-icon" style="background:rgba(16,185,129,0.15);color:var(--success);">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="admin-stat-info">
            <div class="stat-value"><?= formatPrice($totalRevenue) ?></div>
            <div class="stat-label">Revenus totaux</div>
        </div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-icon" style="background:rgba(59,130,246,0.15);color:var(--info);">
            <i class="fas fa-users"></i>
        </div>
        <div class="admin-stat-info">
            <div class="stat-value"><?= $totalUsers ?></div>
            <div class="stat-label">Utilisateurs</div>
        </div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-icon" style="background:rgba(255,190,11,0.15);color:var(--warning);">
            <i class="fas fa-clock"></i>
        </div>
        <div class="admin-stat-info">
            <div class="stat-value"><?= $pendingOrders ?></div>
            <div class="stat-label">En attente</div>
        </div>
    </div>
</div>

<!-- Today Stats -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;">
    <div style="background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:var(--radius-lg);padding:24px;color:#fff;">
        <div style="font-size:0.85rem;opacity:0.8;margin-bottom:8px;"><i class="fas fa-calendar-day"></i> Aujourd'hui</div>
        <div style="font-size:2rem;font-weight:800;"><?= $todayOrders ?></div>
        <div style="font-size:0.9rem;">commandes</div>
    </div>
    <div style="background:linear-gradient(135deg,var(--success),var(--accent-light));border-radius:var(--radius-lg);padding:24px;color:#fff;">
        <div style="font-size:0.85rem;opacity:0.8;margin-bottom:8px;"><i class="fas fa-coins"></i> Revenus du jour</div>
        <div style="font-size:2rem;font-weight:800;"><?= formatPrice($todayRevenue) ?></div>
        <div style="font-size:0.9rem;">générés</div>
    </div>
</div>

<!-- Recent Orders + Side -->
<div style="display:grid;grid-template-columns:1fr 380px;gap:24px;">
    <!-- Recent Orders -->
    <div>
        <div class="table-header">
            <h3 style="font-size:1.1rem;"><i class="fas fa-receipt" style="color:var(--primary);"></i> Commandes récentes</h3>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr><th>N°</th><th>Client</th><th>Montant</th><th>Statut</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td><strong style="font-size:0.8rem;"><?= $o['numero_commande'] ?></strong></td>
                        <td>
                            <div style="font-weight:600;font-size:0.85rem;"><?= clean($o['prenom'] . ' ' . $o['nom']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?= clean($o['email']) ?></div>
                        </td>
                        <td><strong><?= formatPrice($o['montant_final']) ?></strong></td>
                        <td><?= orderStatusBadge($o['statut']) ?></td>
                        <td style="font-size:0.8rem;color:var(--text-muted);"><?= timeAgo($o['created_at']) ?></td>
                        <td><a href="<?= BASE_URL ?>/admin/orders.php?action=view&id=<?= $o['id'] ?>" class="action-btn"><i class="fas fa-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Side Panel -->
    <div>
        <!-- Popular Products -->
        <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;margin-bottom:20px;">
            <h4 style="font-size:0.95rem;margin-bottom:16px;"><i class="fas fa-fire" style="color:var(--primary);"></i> Plats populaires</h4>
            <?php foreach ($popularProducts as $pp): ?>
            <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--dark-border);">
                <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $pp['image'] ?>" style="width:40px;height:40px;border-radius:8px;object-fit:cover;"
                     onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=80&h=80&fit=crop'">
                <div style="flex:1;">
                    <div style="font-size:0.85rem;font-weight:600;"><?= clean($pp['nom']) ?></div>
                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= $pp['total_qty'] ?> vendus</div>
                </div>
                <span style="font-size:0.85rem;font-weight:600;color:var(--primary);"><?= formatPrice($pp['prix']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($popularProducts)): ?>
                <p style="color:var(--text-muted);font-size:0.85rem;text-align:center;padding:20px;">Aucune donnée</p>
            <?php endif; ?>
        </div>

        <!-- New Users -->
        <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;">
            <h4 style="font-size:0.95rem;margin-bottom:16px;"><i class="fas fa-user-plus" style="color:var(--success);"></i> Nouveaux inscrits</h4>
            <?php foreach ($newUsers as $nu): ?>
            <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--dark-border);">
                <div class="user-avatar-small"><?= strtoupper(substr($nu['prenom'],0,1)) ?></div>
                <div style="flex:1;">
                    <div style="font-size:0.85rem;font-weight:600;"><?= clean($nu['prenom'] . ' ' . $nu['nom']) ?></div>
                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= timeAgo($nu['created_at']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

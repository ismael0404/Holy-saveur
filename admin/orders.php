<?php
/**
 * HOLY SAVEUR - Admin Gestion des Commandes
 */
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Mettre à jour le statut
if ($action === 'status' && $id > 0 && isset($_GET['statut'])) {
    $newStatut = clean($_GET['statut']);
    $allowed = ['en_attente','confirmee','en_preparation','en_livraison','livree','annulee'];
    if (in_array($newStatut, $allowed)) {
        $stmt = $db->prepare("UPDATE orders SET statut = ? WHERE id = ?");
        $stmt->execute([$newStatut, $id]);

        // Récupérer info commande
        $stmt = $db->prepare("SELECT o.*, u.prenom FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if ($order) {
            $labels = ['en_attente'=>'en attente','confirmee'=>'confirmée','en_preparation'=>'en préparation','en_livraison'=>'en livraison','livree'=>'livrée','annulee'=>'annulée'];
            createNotification($order['user_id'], $newStatut === 'livree' ? 'livraison' : 'commande',
                'Commande ' . $labels[$newStatut], 
                "Votre commande {$order['numero_commande']} est maintenant " . $labels[$newStatut] . ".", 
                'user', 'dashboard.php?tab=orders');
        }
        setFlash('success', 'Statut mis à jour !');
    }
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

// Vue détaillée
if ($action === 'view' && $id > 0) {
    $stmt = $db->prepare("SELECT o.*, u.prenom, u.nom, u.email, u.telephone as user_tel FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if (!$order) { setFlash('error', 'Commande introuvable.'); header('Location: ' . BASE_URL . '/admin/orders.php'); exit; }

    $stmt = $db->prepare("SELECT oi.*, p.nom, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();

    $pageTitle = 'Détails Commande ' . $order['numero_commande'];
    require_once 'includes/admin-header.php';
    ?>

    <a href="<?= BASE_URL ?>/admin/orders.php" style="color:var(--text-muted);font-size:0.9rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:20px;">
        <i class="fas fa-arrow-left"></i> Retour
    </a>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;">
        <div>
            <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:24px;margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                    <div>
                        <h2 style="font-size:1.3rem;"><?= $order['numero_commande'] ?></h2>
                        <p style="color:var(--text-muted);font-size:0.85rem;"><?= formatDate($order['created_at']) ?></p>
                    </div>
                    <?= orderStatusBadge($order['statut']) ?>
                </div>

                <h4 style="margin-bottom:12px;font-size:0.95rem;">Articles</h4>
                <?php foreach ($items as $item): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--dark-border);">
                    <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $item['image'] ?>" style="width:50px;height:50px;border-radius:8px;object-fit:cover;"
                         onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=100&h=100&fit=crop'">
                    <div style="flex:1;"><strong style="font-size:0.9rem;"><?= clean($item['nom']) ?></strong><br><span style="font-size:0.8rem;color:var(--text-muted);"><?= formatPrice($item['prix_unitaire']) ?> × <?= $item['quantite'] ?></span></div>
                    <strong><?= formatPrice($item['sous_total']) ?></strong>
                </div>
                <?php endforeach; ?>

                <div style="margin-top:16px;">
                    <div class="summary-row"><span>Sous-total</span><span><?= formatPrice($order['montant_total']) ?></span></div>
                    <div class="summary-row"><span>Livraison</span><span><?= formatPrice($order['frais_livraison']) ?></span></div>
                    <div class="summary-row total"><span>Total</span><span class="summary-value"><?= formatPrice($order['montant_final']) ?></span></div>
                </div>
            </div>
        </div>

        <div>
            <!-- Client -->
            <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;margin-bottom:16px;">
                <h4 style="font-size:0.95rem;margin-bottom:12px;"><i class="fas fa-user" style="color:var(--primary);"></i> Client</h4>
                <p style="font-weight:600;"><?= clean($order['prenom'] . ' ' . $order['nom']) ?></p>
                <p style="font-size:0.85rem;color:var(--text-muted);"><?= clean($order['email']) ?></p>
                <p style="font-size:0.85rem;color:var(--text-muted);"><?= clean($order['user_tel'] ?? $order['telephone']) ?></p>
            </div>

            <!-- Livraison -->
            <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;margin-bottom:16px;">
                <h4 style="font-size:0.95rem;margin-bottom:12px;"><i class="fas fa-map-marker-alt" style="color:var(--success);"></i> Livraison</h4>
                <p style="font-size:0.9rem;"><?= clean($order['adresse_livraison']) ?></p>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-top:8px;">Paiement: <?= ucfirst(str_replace('_',' ',$order['methode_paiement'])) ?></p>
                <?php if ($order['notes']): ?>
                    <p style="font-size:0.85rem;color:var(--warning);margin-top:8px;"><i class="fas fa-sticky-note"></i> <?= clean($order['notes']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Changer statut -->
            <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;">
                <h4 style="font-size:0.95rem;margin-bottom:12px;"><i class="fas fa-exchange-alt" style="color:var(--warning);"></i> Changer le statut</h4>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <?php 
                    $statuts = ['en_attente'=>'En attente','confirmee'=>'Confirmée','en_preparation'=>'En préparation','en_livraison'=>'En livraison','livree'=>'Livrée','annulee'=>'Annulée'];
                    foreach ($statuts as $key => $label): ?>
                        <a href="<?= BASE_URL ?>/admin/orders.php?action=status&id=<?= $order['id'] ?>&statut=<?= $key ?>" 
                           class="btn btn-sm <?= $order['statut'] === $key ? 'btn-primary' : 'btn-secondary' ?>" style="justify-content:flex-start;">
                            <?= $label ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <?php require_once 'includes/admin-footer.php'; exit;
}

$pageTitle = 'Commandes';
require_once 'includes/admin-header.php';

// Filtres
$statusFilter = $_GET['status'] ?? '';
$where = '';
$params = [];
if ($statusFilter) {
    $where = "WHERE o.statut = ?";
    $params[] = $statusFilter;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$totalItems = $db->prepare("SELECT COUNT(*) FROM orders o $where");
$totalItems->execute($params);
$totalItems = $totalItems->fetchColumn();
$pagination = paginate($totalItems, $page, 15);

$stmt = $db->prepare("SELECT o.*, u.prenom, u.nom FROM orders o JOIN users u ON o.user_id = u.id $where ORDER BY o.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<!-- Filtres -->
<div class="table-header">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm <?= !$statusFilter ? 'btn-primary' : 'btn-secondary' ?>">Toutes</a>
        <a href="?status=en_attente" class="btn btn-sm <?= $statusFilter === 'en_attente' ? 'btn-primary' : 'btn-secondary' ?>">En attente</a>
        <a href="?status=confirmee" class="btn btn-sm <?= $statusFilter === 'confirmee' ? 'btn-primary' : 'btn-secondary' ?>">Confirmées</a>
        <a href="?status=en_preparation" class="btn btn-sm <?= $statusFilter === 'en_preparation' ? 'btn-primary' : 'btn-secondary' ?>">Préparation</a>
        <a href="?status=en_livraison" class="btn btn-sm <?= $statusFilter === 'en_livraison' ? 'btn-primary' : 'btn-secondary' ?>">Livraison</a>
        <a href="?status=livree" class="btn btn-sm <?= $statusFilter === 'livree' ? 'btn-primary' : 'btn-secondary' ?>">Livrées</a>
    </div>
    <div class="table-search">
        <i class="fas fa-search"></i>
        <input type="text" id="adminSearch" placeholder="Rechercher...">
    </div>
</div>

<div class="table-container">
    <table class="data-table">
        <thead>
            <tr><th>N° Commande</th><th>Client</th><th>Montant</th><th>Paiement</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td><strong style="font-size:0.85rem;"><?= $o['numero_commande'] ?></strong></td>
                <td><strong><?= clean($o['prenom'] . ' ' . $o['nom']) ?></strong></td>
                <td><strong><?= formatPrice($o['montant_final']) ?></strong></td>
                <td><span class="badge badge-secondary"><?= ucfirst(str_replace('_',' ',$o['methode_paiement'])) ?></span></td>
                <td><?= orderStatusBadge($o['statut']) ?></td>
                <td style="font-size:0.85rem;color:var(--text-muted);"><?= timeAgo($o['created_at']) ?></td>
                <td>
                    <div class="actions">
                        <a href="?action=view&id=<?= $o['id'] ?>" class="action-btn" title="Détails"><i class="fas fa-eye"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state"><i class="fas fa-shopping-bag"></i><h3>Aucune commande</h3></div>
<?php endif; ?>

<?= renderPagination($pagination, BASE_URL . '/admin/orders.php' . ($statusFilter ? "?status=$statusFilter" : '')) ?>

<?php require_once 'includes/admin-footer.php'; ?>

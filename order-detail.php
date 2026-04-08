<?php
/**
 * HOLY SAVEUR - Détail commande
 */
$pageTitle = 'Détail de la commande';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Commande introuvable.');
    header('Location: ' . BASE_URL . '/dashboard.php?tab=orders');
    exit;
}

$stmt = $db->prepare("SELECT oi.*, p.nom, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<section style="padding:40px 0;">
    <div class="container" style="max-width:800px;">
        <a href="<?= BASE_URL ?>/dashboard.php?tab=orders" style="color:var(--text-muted);font-size:0.9rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:24px;">
            <i class="fas fa-arrow-left"></i> Retour aux commandes
        </a>

        <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-xl);padding:32px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
                <div>
                    <h1 style="font-family:var(--font-display);font-size:1.5rem;"><?= $order['numero_commande'] ?></h1>
                    <p style="color:var(--text-muted);font-size:0.9rem;"><?= formatDate($order['created_at']) ?></p>
                </div>
                <?= orderStatusBadge($order['statut']) ?>
            </div>

            <!-- Progression -->
            <div style="display:flex;gap:4px;margin-bottom:32px;">
                <?php
                $steps = ['en_attente','confirmee','en_preparation','en_livraison','livree'];
                $currentIdx = array_search($order['statut'], $steps);
                if ($order['statut'] === 'annulee') $currentIdx = -1;
                foreach ($steps as $i => $s):
                    $active = $i <= $currentIdx;
                ?>
                <div style="flex:1;height:4px;border-radius:2px;background:<?= $active ? 'var(--primary)' : 'var(--dark-border)' ?>;"></div>
                <?php endforeach; ?>
            </div>

            <!-- Articles -->
            <h3 style="font-size:1rem;margin-bottom:16px;">Articles commandés</h3>
            <?php foreach ($items as $item): ?>
            <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--dark-border);">
                <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $item['image'] ?>" style="width:60px;height:60px;border-radius:10px;object-fit:cover;"
                     onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=100&h=100&fit=crop'">
                <div style="flex:1;">
                    <strong><?= clean($item['nom']) ?></strong>
                    <div style="font-size:0.85rem;color:var(--text-muted);"><?= formatPrice($item['prix_unitaire']) ?> x <?= $item['quantite'] ?></div>
                </div>
                <strong><?= formatPrice($item['sous_total']) ?></strong>
            </div>
            <?php endforeach; ?>

            <!-- Totaux -->
            <div style="margin-top:20px;">
                <div class="summary-row"><span>Sous-total</span><span><?= formatPrice($order['montant_total']) ?></span></div>
                <div class="summary-row"><span>Livraison</span><span><?= formatPrice($order['frais_livraison']) ?></span></div>
                <div class="summary-row total"><span>Total</span><span class="summary-value"><?= formatPrice($order['montant_final']) ?></span></div>
            </div>

            <!-- Infos -->
            <div style="margin-top:24px;display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div style="padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);">
                    <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:4px;"><i class="fas fa-map-marker-alt" style="color:var(--primary);"></i> Adresse</div>
                    <div style="font-size:0.9rem;"><?= clean($order['adresse_livraison']) ?></div>
                </div>
                <div style="padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);">
                    <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:4px;"><i class="fas fa-credit-card" style="color:var(--primary);"></i> Paiement</div>
                    <div style="font-size:0.9rem;"><?= ucfirst(str_replace('_',' ',$order['methode_paiement'])) ?></div>
                </div>
            </div>
            <?php if ($order['notes']): ?>
            <div style="margin-top:16px;padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);">
                <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:4px;"><i class="fas fa-sticky-note" style="color:var(--warning);"></i> Notes</div>
                <div style="font-size:0.9rem;"><?= clean($order['notes']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

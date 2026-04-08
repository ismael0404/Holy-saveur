<?php
/**
 * HOLY SAVEUR - Checkout (Passer commande)
 */
$pageTitle = 'Commander';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$user = getCurrentUser();
$cart = getCart($userId);
$items = $cart['items'];

if (empty($items)) {
    setFlash('warning', 'Votre panier est vide.');
    header('Location: ' . BASE_URL . '/menu.php');
    exit;
}

$sousTotal = 0;
foreach ($items as $it) $sousTotal += $it['sous_total'];
$fraisLivraison = $sousTotal >= LIVRAISON_GRATUITE ? 0 : FRAIS_LIVRAISON;
$total = $sousTotal + $fraisLivraison;

// Traitement de la commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresse = clean($_POST['adresse'] ?? '');
    $telephone = clean($_POST['telephone'] ?? '');
    $notes = clean($_POST['notes'] ?? '');
    $paiement = clean($_POST['paiement'] ?? 'especes');

    if (empty($adresse)) {
        setFlash('error', 'L\'adresse de livraison est requise.');
    } else {
        try {
            $db->beginTransaction();

            $numCommande = generateOrderNumber();

            // Créer la commande
            $stmt = $db->prepare("INSERT INTO orders (user_id, numero_commande, montant_total, frais_livraison, montant_final, adresse_livraison, telephone, notes, methode_paiement) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $numCommande, $sousTotal, $fraisLivraison, $total, $adresse, $telephone, $notes, $paiement]);
            $orderId = $db->lastInsertId();

            // Ajouter les articles
            foreach ($items as $item) {
                $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantite, prix_unitaire, sous_total) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$orderId, $item['product_id'], $item['quantite'], $item['prix_final'], $item['sous_total']]);
            }

            // Vider le panier
            $stmt = $db->prepare("DELETE FROM cart_items WHERE cart_id = ?");
            $stmt->execute([$cart['cart_id']]);

            // Notification utilisateur
            createNotification($userId, 'commande', 'Commande confirmée', "Votre commande $numCommande a été passée avec succès ! Montant: " . formatPrice($total), 'user', 'dashboard.php?tab=orders');
            
            // Notification admin
            createNotification($userId, 'commande', 'Nouvelle commande !', "Commande $numCommande de " . $user['prenom'] . ' ' . $user['nom'] . " - " . formatPrice($total), 'admin', 'orders.php');

            $db->commit();

            setFlash('success', "Commande $numCommande passée avec succès ! 🎉");
            header('Location: ' . BASE_URL . '/dashboard.php?tab=orders');
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            setFlash('error', 'Erreur lors de la commande. Veuillez réessayer.');
        }
    }
}

require_once 'includes/header.php';
?>

<section class="checkout-page">
    <div class="container">
        <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:32px;">
            <i class="fas fa-lock" style="color:var(--primary);"></i> Finaliser la commande
        </h1>

        <form method="POST">
            <div class="checkout-layout">
                <div>
                    <!-- Adresse -->
                    <div class="checkout-section">
                        <h3><i class="fas fa-map-marker-alt" style="color:var(--primary);"></i> Adresse de livraison</h3>
                        <div class="form-group">
                            <label class="form-label">Adresse complète *</label>
                            <textarea name="adresse" class="form-control" placeholder="Quartier, rue, bâtiment..." required><?= clean($user['adresse'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" placeholder="+225 07 00 00 00" value="<?= clean($user['telephone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Instructions spéciales</label>
                            <textarea name="notes" class="form-control" placeholder="Allergies, instructions de livraison..." rows="3"></textarea>
                        </div>
                    </div>

                    <!-- Paiement -->
                    <div class="checkout-section">
                        <h3><i class="fas fa-credit-card" style="color:var(--primary);"></i> Méthode de paiement</h3>
                        <div class="payment-options">
                            <label class="payment-option selected">
                                <input type="radio" name="paiement" value="especes" checked>
                                <i class="fas fa-money-bill-wave" style="font-size:1.3rem;color:var(--success);"></i>
                                <div>
                                    <strong>Paiement à la livraison</strong>
                                    <p style="font-size:0.8rem;color:var(--text-muted);">Payez en espèces à la réception</p>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="paiement" value="mobile_money">
                                <i class="fas fa-mobile-alt" style="font-size:1.3rem;color:var(--warning);"></i>
                                <div>
                                    <strong>Mobile Money</strong>
                                    <p style="font-size:0.8rem;color:var(--text-muted);">Orange Money, MTN, Moov Money</p>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="paiement" value="carte">
                                <i class="fas fa-credit-card" style="font-size:1.3rem;color:var(--info);"></i>
                                <div>
                                    <strong>Carte bancaire</strong>
                                    <p style="font-size:0.8rem;color:var(--text-muted);">Visa, Mastercard</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Résumé commande -->
                <div class="cart-summary">
                    <h3><i class="fas fa-receipt"></i> Résumé de la commande</h3>
                    
                    <?php foreach ($items as $item): ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--dark-border);">
                        <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $item['image'] ?>" 
                             style="width:50px;height:50px;border-radius:8px;object-fit:cover;"
                             onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=100&h=100&fit=crop'">
                        <div style="flex:1;">
                            <div style="font-size:0.85rem;font-weight:600;"><?= clean($item['nom']) ?></div>
                            <div style="font-size:0.8rem;color:var(--text-muted);">x<?= $item['quantite'] ?></div>
                        </div>
                        <div style="font-weight:600;font-size:0.9rem;"><?= formatPrice($item['sous_total']) ?></div>
                    </div>
                    <?php endforeach; ?>

                    <div class="summary-row" style="margin-top:12px;">
                        <span>Sous-total</span>
                        <span><?= formatPrice($sousTotal) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Livraison</span>
                        <span><?= $fraisLivraison == 0 ? '<span style="color:var(--success);">Gratuite</span>' : formatPrice($fraisLivraison) ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="summary-value"><?= formatPrice($total) ?></span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:20px;">
                        <i class="fas fa-check-circle"></i> Confirmer la commande
                    </button>
                    <p style="text-align:center;font-size:0.8rem;color:var(--text-muted);margin-top:12px;">
                        <i class="fas fa-shield-alt"></i> Paiement sécurisé
                    </p>
                </div>
            </div>
        </form>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

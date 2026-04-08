<?php
/**
 * HOLY SAVEUR - Panier
 */
require_once 'includes/functions.php';

// Traitement AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Veuillez vous connecter.', 'redirect' => BASE_URL . '/login.php']);
        exit;
    }

    $db = getDB();
    $action = $_POST['action'] ?? '';
    $userId = $_SESSION['user_id'];

    // Obtenir ou créer le panier
    $stmt = $db->prepare("SELECT id FROM carts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cart = $stmt->fetch();
    if (!$cart) {
        $stmt = $db->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $stmt->execute([$userId]);
        $cartId = $db->lastInsertId();
    } else {
        $cartId = $cart['id'];
    }

    switch ($action) {
        case 'add':
            $productId = (int)$_POST['product_id'];
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            // Vérifier si le produit existe et est disponible
            $stmt = $db->prepare("SELECT id, nom FROM products WHERE id = ? AND disponible = 1");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if (!$product) {
                echo json_encode(['success' => false, 'message' => 'Produit introuvable ou indisponible.']);
                exit;
            }

            // Vérifier si déjà dans le panier
            $stmt = $db->prepare("SELECT id, quantite FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->execute([$cartId, $productId]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $db->prepare("UPDATE cart_items SET quantite = quantite + ? WHERE id = ?");
                $stmt->execute([$quantity, $existing['id']]);
            } else {
                $stmt = $db->prepare("INSERT INTO cart_items (cart_id, product_id, quantite) VALUES (?, ?, ?)");
                $stmt->execute([$cartId, $productId, $quantity]);
            }

            echo json_encode([
                'success' => true,
                'message' => $product['nom'] . ' ajouté au panier !',
                'cart_count' => getCartCount()
            ]);
            exit;

        case 'update':
            $itemId = (int)$_POST['item_id'];
            $change = (int)$_POST['change'];
            
            $stmt = $db->prepare("SELECT ci.* FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE ci.id = ? AND c.user_id = ?");
            $stmt->execute([$itemId, $userId]);
            $item = $stmt->fetch();

            if ($item) {
                $newQty = $item['quantite'] + $change;
                if ($newQty <= 0) {
                    $stmt = $db->prepare("DELETE FROM cart_items WHERE id = ?");
                    $stmt->execute([$itemId]);
                } else {
                    $stmt = $db->prepare("UPDATE cart_items SET quantite = ? WHERE id = ?");
                    $stmt->execute([$newQty, $itemId]);
                }
            }

            echo json_encode(['success' => true, 'cart_count' => getCartCount()]);
            exit;

        case 'remove':
            $itemId = (int)$_POST['item_id'];
            $stmt = $db->prepare("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE ci.id = ? AND c.user_id = ?");
            $stmt->execute([$itemId, $userId]);
            echo json_encode(['success' => true, 'message' => 'Article supprimé du panier.', 'cart_count' => getCartCount()]);
            exit;
    }
    exit;
}

// Affichage de la page
$pageTitle = 'Mon Panier';
require_once 'includes/header.php';
requireLogin();

$cart = getCart($_SESSION['user_id']);
$items = $cart['items'];
$sousTotal = 0;
foreach ($items as $it) $sousTotal += $it['sous_total'];
$fraisLivraison = $sousTotal >= LIVRAISON_GRATUITE ? 0 : FRAIS_LIVRAISON;
$total = $sousTotal + $fraisLivraison;
?>

<section class="cart-page">
    <div class="container">
        <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:32px;">
            <i class="fas fa-shopping-cart" style="color:var(--primary);"></i> Mon Panier
            <?php if (count($items) > 0): ?>
                <span style="font-size:1rem;color:var(--text-muted);font-weight:400;">(<?= count($items) ?> article<?= count($items) > 1 ? 's' : '' ?>)</span>
            <?php endif; ?>
        </h1>

        <?php if (empty($items)): ?>
            <div class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <h2>Votre panier est vide</h2>
                <p>Ajoutez des plats délicieux à votre panier !</p>
                <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-utensils"></i> Voir le menu
                </a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($items as $item): ?>
                    <div class="cart-item" id="cart-item-<?= $item['id'] ?>">
                        <div class="cart-item-image">
                            <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $item['image'] ?>" 
                                 alt="<?= clean($item['nom']) ?>"
                                 onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=200&h=200&fit=crop'">
                        </div>
                        <div class="cart-item-info">
                            <h3 class="cart-item-name"><?= clean($item['nom']) ?></h3>
                            <div class="cart-item-price"><?= formatPrice($item['prix_final']) ?></div>
                            <div class="cart-item-actions">
                                <div class="quantity-control">
                                    <button class="qty-btn" onclick="updateCartQuantity(<?= $item['id'] ?>, -1)"><i class="fas fa-minus"></i></button>
                                    <span class="qty-value" style="padding:0 12px;"><?= $item['quantite'] ?></span>
                                    <button class="qty-btn" onclick="updateCartQuantity(<?= $item['id'] ?>, 1)"><i class="fas fa-plus"></i></button>
                                </div>
                                <span style="font-weight:700;color:var(--text-primary);"><?= formatPrice($item['sous_total']) ?></span>
                                <button class="cart-item-remove" onclick="removeFromCart(<?= $item['id'] ?>)">
                                    <i class="fas fa-trash-alt"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h3><i class="fas fa-receipt"></i> Résumé</h3>
                    <div class="summary-row">
                        <span>Sous-total</span>
                        <span><?= formatPrice($sousTotal) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Livraison</span>
                        <span><?= $fraisLivraison == 0 ? '<span style="color:var(--success);">Gratuite</span>' : formatPrice($fraisLivraison) ?></span>
                    </div>
                    <?php if ($sousTotal < LIVRAISON_GRATUITE && $fraisLivraison > 0): ?>
                    <div style="padding:10px 0;font-size:0.8rem;color:var(--text-muted);">
                        <i class="fas fa-info-circle" style="color:var(--info);"></i>
                        Livraison gratuite à partir de <?= formatPrice(LIVRAISON_GRATUITE) ?>
                    </div>
                    <?php endif; ?>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="summary-value"><?= formatPrice($total) ?></span>
                    </div>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block btn-lg" style="margin-top:20px;">
                        <i class="fas fa-lock"></i> Commander
                    </a>
                    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-secondary btn-block" style="margin-top:10px;">
                        <i class="fas fa-arrow-left"></i> Continuer les achats
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

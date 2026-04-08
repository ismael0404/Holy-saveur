<?php
/**
 * HOLY SAVEUR - Page détail produit
 */
require_once 'includes/functions.php';

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT p.*, c.nom as categorie_nom FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Produit introuvable.');
    header('Location: ' . BASE_URL . '/menu.php');
    exit;
}

$pageTitle = $product['nom'];

// Produits similaires
$stmt = $db->prepare("SELECT p.*, c.nom as categorie_nom FROM products p JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? AND p.id != ? AND p.disponible = 1 ORDER BY RAND() LIMIT 4");
$stmt->execute([$product['category_id'], $id]);
$similarProducts = $stmt->fetchAll();

// Avis
$stmt = $db->prepare("SELECT r.*, u.prenom, u.nom FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC LIMIT 10");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

// Vérifier favori
$isFav = false;
if (isLoggedIn()) {
    $s = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $s->execute([$_SESSION['user_id'], $id]);
    $isFav = (bool)$s->fetch();
}

// Traitement avis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review'])) {
    requireLogin();
    $note = (int)$_POST['note'];
    $commentaire = clean($_POST['commentaire'] ?? '');
    if ($note >= 1 && $note <= 5) {
        $stmt = $db->prepare("INSERT INTO reviews (user_id, product_id, note, commentaire) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $id, $note, $commentaire]);
        // Mettre à jour la note moyenne
        $stmt = $db->prepare("UPDATE products SET note_moyenne = (SELECT AVG(note) FROM reviews WHERE product_id = ?), nombre_avis = (SELECT COUNT(*) FROM reviews WHERE product_id = ?) WHERE id = ?");
        $stmt->execute([$id, $id, $id]);
        setFlash('success', 'Merci pour votre avis !');
        header('Location: ' . BASE_URL . '/product.php?id=' . $id);
        exit;
    }
}

require_once 'includes/header.php';
?>

<section class="product-detail">
    <div class="container">
        <!-- Breadcrumb -->
        <div style="margin-bottom:24px;font-size:0.9rem;color:var(--text-muted);">
            <a href="<?= BASE_URL ?>/" style="color:var(--text-muted);">Accueil</a>
            <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
            <a href="<?= BASE_URL ?>/menu.php" style="color:var(--text-muted);">Menu</a>
            <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
            <span style="color:var(--primary);"><?= clean($product['nom']) ?></span>
        </div>

        <div class="product-detail-grid">
            <!-- Image -->
            <div class="detail-image-container">
                <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $product['image'] ?>" 
                     alt="<?= clean($product['nom']) ?>"
                     onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600&h=400&fit=crop'">
                <?php if ($product['prix_promo']): ?>
                    <span class="product-badge-promo" style="position:absolute;top:16px;left:16px;padding:8px 16px;font-size:0.9rem;">
                        -<?= round((1-$product['prix_promo']/$product['prix'])*100) ?>% PROMO
                    </span>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div class="detail-content">
                <div class="product-category" style="font-size:0.85rem;margin-bottom:8px;"><?= clean($product['categorie_nom']) ?></div>
                <h1><?= clean($product['nom']) ?></h1>
                
                <div class="product-meta" style="margin:16px 0;">
                    <div class="product-rating" style="font-size:1rem;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color:<?= $i <= round($product['note_moyenne']) ? 'var(--warning)' : 'var(--dark-border)' ?>;"></i>
                        <?php endfor; ?>
                        <span style="margin-left:8px;"><?= number_format($product['note_moyenne'], 1) ?></span>
                        <span style="color:var(--text-muted);">(<?= $product['nombre_avis'] ?> avis)</span>
                    </div>
                    <div class="product-time" style="font-size:0.95rem;">
                        <i class="far fa-clock"></i> <?= $product['temps_preparation'] ?> min
                    </div>
                </div>

                <p style="color:var(--text-secondary);line-height:1.8;margin-bottom:24px;font-size:1rem;">
                    <?= clean($product['description']) ?>
                </p>

                <div class="product-price" style="margin-bottom:24px;">
                    <span class="price-current" style="font-size:2rem;"><?= formatPrice($product['prix_promo'] ?: $product['prix']) ?></span>
                    <?php if ($product['prix_promo']): ?>
                        <span class="price-old" style="font-size:1.2rem;"><?= formatPrice($product['prix']) ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($product['disponible']): ?>
                <div class="detail-actions">
                    <div class="quantity-control">
                        <button class="qty-btn qty-minus" type="button"><i class="fas fa-minus"></i></button>
                        <input type="number" class="qty-value" value="1" min="1" max="99" id="productQty">
                        <button class="qty-btn qty-plus" type="button"><i class="fas fa-plus"></i></button>
                    </div>
                    <button class="btn btn-primary btn-lg" onclick="addToCart(<?= $product['id'] ?>, document.getElementById('productQty').value)" style="flex:1;">
                        <i class="fas fa-shopping-cart"></i> Ajouter au panier
                    </button>
                    <button class="btn btn-secondary btn-icon <?= $isFav ? 'active' : '' ?>" 
                            onclick="toggleFavorite(<?= $product['id'] ?>, this)" 
                            style="width:52px;height:52px;<?= $isFav ? 'color:var(--danger);' : '' ?>">
                        <i class="<?= $isFav ? 'fas' : 'far' ?> fa-heart" style="font-size:1.2rem;"></i>
                    </button>
                </div>
                <?php else: ?>
                    <div class="badge badge-danger" style="font-size:1rem;padding:12px 24px;">Indisponible</div>
                <?php endif; ?>

                <!-- Infos supplémentaires -->
                <div style="margin-top:32px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div style="padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);display:flex;align-items:center;gap:12px;">
                        <i class="fas fa-truck" style="color:var(--primary);font-size:1.2rem;"></i>
                        <div>
                            <div style="font-weight:600;font-size:0.9rem;">Livraison</div>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?= formatPrice(FRAIS_LIVRAISON) ?></div>
                        </div>
                    </div>
                    <div style="padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);display:flex;align-items:center;gap:12px;">
                        <i class="fas fa-clock" style="color:var(--success);font-size:1.2rem;"></i>
                        <div>
                            <div style="font-weight:600;font-size:0.9rem;">Préparation</div>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?= $product['temps_preparation'] ?> minutes</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Avis -->
        <div style="margin-top:60px;">
            <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:24px;">
                <i class="fas fa-star" style="color:var(--warning);"></i> Avis clients (<?= count($reviews) ?>)
            </h2>
            
            <?php if (isLoggedIn()): ?>
            <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:24px;margin-bottom:24px;">
                <h3 style="font-size:1rem;margin-bottom:16px;">Donner votre avis</h3>
                <form method="POST">
                    <input type="hidden" name="review" value="1">
                    <div class="form-group">
                        <label class="form-label">Note</label>
                        <select name="note" class="form-control" style="max-width:200px;" required>
                            <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                            <option value="4">⭐⭐⭐⭐ Très bien</option>
                            <option value="3">⭐⭐⭐ Bien</option>
                            <option value="2">⭐⭐ Moyen</option>
                            <option value="1">⭐ Mauvais</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <textarea name="commentaire" class="form-control" placeholder="Votre commentaire (optionnel)..." rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer</button>
                </form>
            </div>
            <?php endif; ?>

            <?php if (empty($reviews)): ?>
                <p style="color:var(--text-muted);text-align:center;padding:40px;">Aucun avis pour le moment. Soyez le premier !</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-md);padding:20px;margin-bottom:12px;">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
                        <div class="user-avatar-small"><?= strtoupper(substr($review['prenom'],0,1)) ?></div>
                        <div>
                            <strong style="font-size:0.95rem;"><?= clean($review['prenom']) . ' ' . clean($review['nom']) ?></strong>
                            <div style="color:var(--warning);font-size:0.8rem;">
                                <?php for ($i=0;$i<$review['note'];$i++) echo '⭐'; ?>
                            </div>
                        </div>
                        <small style="margin-left:auto;color:var(--text-muted);"><?= timeAgo($review['created_at']) ?></small>
                    </div>
                    <?php if ($review['commentaire']): ?>
                        <p style="color:var(--text-secondary);font-size:0.9rem;"><?= clean($review['commentaire']) ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Produits similaires -->
        <?php if (!empty($similarProducts)): ?>
        <div style="margin-top:60px;">
            <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:24px;">Vous aimerez aussi</h2>
            <div class="products-grid">
                <?php foreach ($similarProducts as $p): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $p['image'] ?>" alt="<?= clean($p['nom']) ?>"
                             onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop'">
                    </div>
                    <div class="product-info">
                        <div class="product-category"><?= clean($p['categorie_nom']) ?></div>
                        <h3 class="product-name"><a href="<?= BASE_URL ?>/product.php?id=<?= $p['id'] ?>"><?= clean($p['nom']) ?></a></h3>
                        <div class="product-footer">
                            <div class="product-price">
                                <span class="price-current"><?= formatPrice($p['prix_promo'] ?: $p['prix']) ?></span>
                            </div>
                            <button class="product-add-btn" onclick="addToCart(<?= $p['id'] ?>)"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

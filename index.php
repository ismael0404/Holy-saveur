<?php
/**
 * HOLY SAVEUR - Page d'accueil
 */
$pageTitle = 'Accueil';
require_once 'includes/header.php';

// Récupérer les données
$categories = getActiveCategories();
$popularProducts = getPopularProducts(8);

// Icônes des catégories
$catIcons = ['🍔','🍕','🍗','🥗','🍰','🥤','🍲','🔥'];
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-orb hero-orb-1"></div>
    <div class="hero-orb hero-orb-2"></div>
    <div class="container hero-container">
        <div class="hero-content">
            <div class="hero-badge">
                <i class="fas fa-fire"></i> #1 de la livraison à Abidjan
            </div>
            <h1 class="hero-title">
                Savourez<br>l'<span class="highlight">Excellence</span><br>Culinaire
            </h1>
            <p class="hero-text">
                Découvrez une sélection de plats exquis préparés avec passion par nos chefs. 
                Commandez en quelques clics et faites-vous livrer rapidement.
            </p>
            <div class="hero-actions">
                <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-utensils"></i> Voir le Menu
                </a>
                <a href="#popular" class="btn btn-outline btn-lg">
                    <i class="fas fa-star"></i> Populaires
                </a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Plats</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-number">30min</div>
                    <div class="stat-label">Livraison</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-number">4.8</div>
                    <div class="stat-label">Note ⭐</div>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img src="<?= BASE_URL ?>/assets/images/hero-food.png" alt="Plats Holy Saveur" class="hero-image-main" 
                 onerror="this.src='https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=500&h=500&fit=crop'">
            <div class="hero-float hero-float-1">
                <div class="float-icon">🍔</div>
                <div class="float-text">Burgers</div>
                <div class="float-sub">À partir de 3 500 FCFA</div>
            </div>
            <div class="hero-float hero-float-2">
                <div class="float-icon">⭐</div>
                <div class="float-text">4.8/5</div>
                <div class="float-sub">+1200 avis</div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section" id="categories">
    <div class="container">
        <div class="section-header">
            <div class="section-badge"><i class="fas fa-th-large"></i> Catégories</div>
            <h2 class="section-title">Explorez nos catégories</h2>
            <p class="section-desc">Trouvez exactement ce dont vous avez envie parmi notre sélection variée</p>
        </div>
        <div class="categories-grid">
            <?php foreach ($categories as $i => $cat): ?>
            <a href="<?= BASE_URL ?>/menu.php?category=<?= $cat['id'] ?>" class="category-card">
                <div class="category-icon"><?= $catIcons[$i] ?? '🍽️' ?></div>
                <div class="category-name"><?= clean($cat['nom']) ?></div>
                <div class="category-count"><?= $cat['nb_produits'] ?> plats</div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Popular Products Section -->
<section class="section" id="popular" style="background: var(--secondary);">
    <div class="container">
        <div class="section-header">
            <div class="section-badge"><i class="fas fa-fire"></i> Populaires</div>
            <h2 class="section-title">Les plus demandés</h2>
            <p class="section-desc">Nos plats les plus appréciés par nos clients</p>
        </div>
        <div class="products-grid">
            <?php foreach ($popularProducts as $product): ?>
            <div class="product-card" data-category="<?= $product['category_id'] ?>">
                <div class="product-image">
                    <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $product['image'] ?>" 
                         alt="<?= clean($product['nom']) ?>"
                         onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop'">
                    <div class="product-badges">
                        <?php if ($product['prix_promo']): ?>
                            <span class="product-badge-promo">PROMO</span>
                        <?php endif; ?>
                        <?php if ($product['populaire']): ?>
                            <span class="product-badge-popular">⭐ Populaire</span>
                        <?php endif; ?>
                    </div>
                    <button class="product-fav" onclick="toggleFavorite(<?= $product['id'] ?>, this)" title="Ajouter aux favoris">
                        <i class="far fa-heart"></i>
                    </button>
                </div>
                <div class="product-info">
                    <div class="product-category"><?= clean($product['categorie_nom']) ?></div>
                    <h3 class="product-name">
                        <a href="<?= BASE_URL ?>/product.php?id=<?= $product['id'] ?>"><?= clean($product['nom']) ?></a>
                    </h3>
                    <p class="product-desc"><?= clean($product['description']) ?></p>
                    <div class="product-meta">
                        <div class="product-rating">
                            <span class="stars"><i class="fas fa-star"></i></span>
                            <span><?= number_format($product['note_moyenne'], 1) ?></span>
                        </div>
                        <div class="product-time">
                            <i class="far fa-clock"></i> <?= $product['temps_preparation'] ?> min
                        </div>
                    </div>
                    <div class="product-footer">
                        <div class="product-price">
                            <span class="price-current"><?= formatPrice($product['prix_promo'] ?: $product['prix']) ?></span>
                            <?php if ($product['prix_promo']): ?>
                                <span class="price-old"><?= formatPrice($product['prix']) ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="product-add-btn" onclick="addToCart(<?= $product['id'] ?>)" title="Ajouter au panier">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align: center; margin-top: 40px;">
            <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary btn-lg">
                <i class="fas fa-utensils"></i> Voir tout le menu
            </a>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-badge"><i class="fas fa-heart"></i> Pourquoi nous ?</div>
            <h2 class="section-title">L'excellence à chaque bouchée</h2>
        </div>
        <div class="categories-grid" style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <div class="category-card" style="cursor: default;">
                <div class="category-icon">👨‍🍳</div>
                <div class="category-name">Chefs experts</div>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-top:8px;">Nos chefs passionnés préparent chaque plat avec amour.</p>
            </div>
            <div class="category-card" style="cursor: default;">
                <div class="category-icon">🚀</div>
                <div class="category-name">Livraison rapide</div>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-top:8px;">Livraison en 30 minutes dans tout Abidjan.</p>
            </div>
            <div class="category-card" style="cursor: default;">
                <div class="category-icon">🌿</div>
                <div class="category-name">Ingrédients frais</div>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-top:8px;">Produits frais et de qualité sélectionnés chaque jour.</p>
            </div>
            <div class="category-card" style="cursor: default;">
                <div class="category-icon">💰</div>
                <div class="category-name">Prix abordables</div>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-top:8px;">Des plats d'exception à des prix accessibles à tous.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

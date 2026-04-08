<?php
/**
 * HOLY SAVEUR - Page Menu
 */
$pageTitle = 'Notre Menu';
require_once 'includes/header.php';

$db = getDB();
$categories = getActiveCategories();
$catIcons = ['🍔','🍕','🍗','🥗','🍰','🥤','🍲','🔥'];

// Filtres
$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;

// Construire la requête
$where = ["p.disponible = 1", "c.statut = 'actif'"];
$params = [];

if ($categoryFilter > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryFilter;
}
if ($search) {
    $where[] = "(p.nom LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Compter le total
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM products p JOIN categories c ON p.category_id = c.id WHERE $whereClause");
$countStmt->execute($params);
$totalItems = $countStmt->fetch()['total'];
$pagination = paginate($totalItems, $page, $perPage);

// Récupérer les produits
$stmt = $db->prepare("
    SELECT p.*, c.nom as categorie_nom 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE $whereClause 
    ORDER BY p.populaire DESC, p.created_at DESC 
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Vérifier les favoris de l'utilisateur
$userFavorites = [];
if (isLoggedIn()) {
    $favStmt = $db->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $favStmt->execute([$_SESSION['user_id']]);
    $userFavorites = array_column($favStmt->fetchAll(), 'product_id');
}
?>

<section class="section" style="padding-top:40px;">
    <div class="container">
        <!-- Page Header -->
        <div class="section-header" style="margin-bottom:32px;">
            <div class="section-badge"><i class="fas fa-utensils"></i> Menu</div>
            <h1 class="section-title">Notre Menu</h1>
            <p class="section-desc">Découvrez tous nos plats préparés avec passion</p>
        </div>

        <!-- Search Bar -->
        <div style="max-width:500px;margin:0 auto 32px;">
            <form method="GET" class="search-form" style="position:relative;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="menuSearch" placeholder="Rechercher un plat..." 
                       value="<?= $search ?>" class="form-control" style="padding-left:40px;">
                <?php if ($categoryFilter): ?>
                    <input type="hidden" name="category" value="<?= $categoryFilter ?>">
                <?php endif; ?>
            </form>
        </div>

        <!-- Categories Filter -->
        <div class="categories-grid" style="margin-bottom:40px;">
            <a href="<?= BASE_URL ?>/menu.php" class="category-card <?= !$categoryFilter ? 'active' : '' ?>" data-category="all">
                <div class="category-icon">🍽️</div>
                <div class="category-name">Tout</div>
                <div class="category-count"><?= $totalItems ?> plats</div>
            </a>
            <?php foreach ($categories as $i => $cat): ?>
            <a href="<?= BASE_URL ?>/menu.php?category=<?= $cat['id'] ?>" 
               class="category-card <?= $categoryFilter == $cat['id'] ? 'active' : '' ?>"
               data-category="<?= $cat['id'] ?>">
                <div class="category-icon"><?= $catIcons[$i] ?? '🍽️' ?></div>
                <div class="category-name"><?= clean($cat['nom']) ?></div>
                <div class="category-count"><?= $cat['nb_produits'] ?> plats</div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>Aucun plat trouvé</h3>
                <p>Essayez de modifier vos filtres ou votre recherche.</p>
                <a href="<?= BASE_URL ?>/menu.php" class="btn btn-primary">Voir tout le menu</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): 
                    $isFav = in_array($product['id'], $userFavorites);
                ?>
                <div class="product-card" data-category="<?= $product['category_id'] ?>">
                    <div class="product-image">
                        <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $product['image'] ?>" 
                             alt="<?= clean($product['nom']) ?>"
                             onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop'">
                        <div class="product-badges">
                            <?php if ($product['prix_promo']): ?>
                                <span class="product-badge-promo">-<?= round((1-$product['prix_promo']/$product['prix'])*100) ?>%</span>
                            <?php endif; ?>
                            <?php if ($product['populaire']): ?>
                                <span class="product-badge-popular">⭐ Populaire</span>
                            <?php endif; ?>
                        </div>
                        <button class="product-fav <?= $isFav ? 'active' : '' ?>" 
                                onclick="toggleFavorite(<?= $product['id'] ?>, this)">
                            <i class="<?= $isFav ? 'fas' : 'far' ?> fa-heart"></i>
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

            <?= renderPagination($pagination, BASE_URL . '/menu.php' . ($categoryFilter ? "?category=$categoryFilter" : '')) ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

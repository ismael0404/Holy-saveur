<?php
/**
 * HOLY SAVEUR - Admin Gestion des Plats
 */
$pageTitle = 'Gestion des Plats';
require_once 'includes/admin-header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = clean($_POST['nom']);
    $description = clean($_POST['description'] ?? '');
    $prix = (float)$_POST['prix'];
    $prix_promo = !empty($_POST['prix_promo']) ? (float)$_POST['prix_promo'] : null;
    $category_id = (int)$_POST['category_id'];
    $disponible = isset($_POST['disponible']) ? 1 : 0;
    $populaire = isset($_POST['populaire']) ? 1 : 0;
    $temps = (int)($_POST['temps_preparation'] ?? 30);

    // Upload image
    $image = $_POST['current_image'] ?? 'default-food.png';
    if (!empty($_FILES['image']['name'])) {
        $result = uploadImage($_FILES['image'], 'products');
        if ($result['success']) $image = $result['filename'];
    }

    if (isset($_POST['edit_id']) && $_POST['edit_id'] > 0) {
        // Modifier
        $stmt = $db->prepare("UPDATE products SET nom=?, description=?, prix=?, prix_promo=?, image=?, category_id=?, disponible=?, populaire=?, temps_preparation=? WHERE id=?");
        $stmt->execute([$nom, $description, $prix, $prix_promo, $image, $category_id, $disponible, $populaire, $temps, $_POST['edit_id']]);
        setFlash('success', 'Plat modifié avec succès !');
    } else {
        // Ajouter
        $stmt = $db->prepare("INSERT INTO products (nom, description, prix, prix_promo, image, category_id, disponible, populaire, temps_preparation) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$nom, $description, $prix, $prix_promo, $image, $category_id, $disponible, $populaire, $temps]);
        setFlash('success', 'Plat ajouté avec succès !');
    }
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Suppression
if ($action === 'delete' && $id > 0) {
    $db->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    setFlash('success', 'Plat supprimé.');
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Catégories pour le formulaire
$categories = $db->query("SELECT * FROM categories WHERE statut = 'actif' ORDER BY nom")->fetchAll();

// Édition
$editProduct = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $editProduct = $stmt->fetch();
}

// Liste des produits
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$totalItems = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pagination = paginate($totalItems, $page, $perPage);

$products = $db->query("SELECT p.*, c.nom as categorie_nom FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}")->fetchAll();
?>

<!-- Header -->
<div class="table-header">
    <h3><i class="fas fa-hamburger" style="color:var(--primary);"></i> Plats (<?= $totalItems ?>)</h3>
    <div style="display:flex;gap:12px;">
        <div class="table-search">
            <i class="fas fa-search"></i>
            <input type="text" id="adminSearch" placeholder="Rechercher un plat...">
        </div>
        <button class="btn btn-primary btn-sm" onclick="openModal('productModal')">
            <i class="fas fa-plus"></i> Ajouter
        </button>
    </div>
</div>

<!-- Table -->
<div class="table-container">
    <table class="data-table">
        <thead>
            <tr><th>Image</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Promo</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td>
                    <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $p['image'] ?>" 
                         style="width:50px;height:50px;border-radius:8px;object-fit:cover;"
                         onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=100&h=100&fit=crop'">
                </td>
                <td>
                    <strong><?= clean($p['nom']) ?></strong>
                    <?php if ($p['populaire']): ?><span class="badge badge-warning" style="margin-left:4px;">⭐</span><?php endif; ?>
                </td>
                <td><span class="badge badge-primary"><?= clean($p['categorie_nom'] ?? 'N/A') ?></span></td>
                <td><strong><?= formatPrice($p['prix']) ?></strong></td>
                <td><?= $p['prix_promo'] ? '<strong style="color:var(--danger);">' . formatPrice($p['prix_promo']) . '</strong>' : '-' ?></td>
                <td><?= $p['disponible'] ? '<span class="badge badge-success">Dispo</span>' : '<span class="badge badge-danger">Indispo</span>' ?></td>
                <td>
                    <div class="actions">
                        <a href="<?= BASE_URL ?>/admin/products.php?action=edit&id=<?= $p['id'] ?>" class="action-btn" title="Modifier"><i class="fas fa-edit"></i></a>
                        <a href="<?= BASE_URL ?>/admin/products.php?action=delete&id=<?= $p['id'] ?>" class="action-btn danger" title="Supprimer" onclick="return confirmDelete()"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= renderPagination($pagination, BASE_URL . '/admin/products.php') ?>

<!-- Modal Ajout/Édition -->
<div class="modal-overlay <?= ($action === 'edit' || $action === 'add') && $editProduct ? 'active' : '' ?>" id="productModal">
    <div class="modal" style="max-width:640px;">
        <div class="modal-header">
            <h3><?= $editProduct ? 'Modifier le plat' : 'Ajouter un plat' ?></h3>
            <button class="modal-close" onclick="closeModal('productModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="edit_id" value="<?= $editProduct['id'] ?>">
                    <input type="hidden" name="current_image" value="<?= $editProduct['image'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Nom du plat *</label>
                    <input type="text" name="nom" class="form-control" value="<?= clean($editProduct['nom'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= clean($editProduct['description'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Prix (FCFA) *</label>
                        <input type="number" name="prix" class="form-control" value="<?= $editProduct['prix'] ?? '' ?>" step="100" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prix promo (FCFA)</label>
                        <input type="number" name="prix_promo" class="form-control" value="<?= $editProduct['prix_promo'] ?? '' ?>" step="100">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Catégorie *</label>
                        <select name="category_id" class="form-control" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= clean($cat['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Temps (min)</label>
                        <input type="number" name="temps_preparation" class="form-control" value="<?= $editProduct['temps_preparation'] ?? 30 ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this,'imgPreview')">
                    <img id="imgPreview" src="<?= $editProduct ? BASE_URL.'/assets/uploads/products/'.$editProduct['image'] : '' ?>" style="max-height:100px;margin-top:10px;border-radius:8px;<?= $editProduct ? '' : 'display:none;' ?>">
                </div>
                <div style="display:flex;gap:20px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="disponible" <?= ($editProduct['disponible'] ?? 1) ? 'checked' : '' ?> style="accent-color:var(--primary);">
                        Disponible
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="populaire" <?= ($editProduct['populaire'] ?? 0) ? 'checked' : '' ?> style="accent-color:var(--warning);">
                        ⭐ Populaire
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('productModal')">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editProduct): ?>
<script>openModal('productModal');</script>
<?php endif; ?>

<?php require_once 'includes/admin-footer.php'; ?>

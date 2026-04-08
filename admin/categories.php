<?php
/**
 * HOLY SAVEUR - Admin Gestion des Catégories
 */
$pageTitle = 'Catégories';
require_once 'includes/admin-header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = clean($_POST['nom']);
    $description = clean($_POST['description'] ?? '');
    $ordre = (int)($_POST['ordre'] ?? 0);
    $statut = $_POST['statut'] ?? 'actif';

    $image = $_POST['current_image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $result = uploadImage($_FILES['image'], 'categories');
        if ($result['success']) $image = $result['filename'];
    }

    if (isset($_POST['edit_id']) && $_POST['edit_id'] > 0) {
        $stmt = $db->prepare("UPDATE categories SET nom=?, description=?, image=?, ordre=?, statut=? WHERE id=?");
        $stmt->execute([$nom, $description, $image, $ordre, $statut, $_POST['edit_id']]);
        setFlash('success', 'Catégorie modifiée !');
    } else {
        $stmt = $db->prepare("INSERT INTO categories (nom, description, image, ordre, statut) VALUES (?,?,?,?,?)");
        $stmt->execute([$nom, $description, $image, $ordre, $statut]);
        setFlash('success', 'Catégorie ajoutée !');
    }
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

// Suppression
if ($action === 'delete' && $id > 0) {
    // Vérifier s'il y a des produits
    $count = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $count->execute([$id]);
    if ($count->fetchColumn() > 0) {
        setFlash('error', 'Impossible de supprimer : cette catégorie contient des produits.');
    } else {
        $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        setFlash('success', 'Catégorie supprimée.');
    }
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

// Édition
$editCat = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $editCat = $stmt->fetch();
}

// Liste
$categories = $db->query("SELECT c.*, COUNT(p.id) as nb_produits FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id ORDER BY c.ordre ASC")->fetchAll();
$catIcons = ['🍔','🍕','🍗','🥗','🍰','🥤','🍲','🔥','🍱','🥘'];
?>

<div class="table-header">
    <h3><i class="fas fa-th-large" style="color:var(--primary);"></i> Catégories (<?= count($categories) ?>)</h3>
    <button class="btn btn-primary btn-sm" onclick="openModal('catModal')"><i class="fas fa-plus"></i> Ajouter</button>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
    <?php foreach ($categories as $i => $cat): ?>
    <div style="background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-lg);padding:20px;transition:var(--transition);">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <span style="font-size:2rem;"><?= $catIcons[$i] ?? '🍽️' ?></span>
            <div style="flex:1;">
                <h4 style="font-size:1rem;"><?= clean($cat['nom']) ?></h4>
                <span class="badge <?= $cat['statut'] === 'actif' ? 'badge-success' : 'badge-danger' ?>"><?= $cat['statut'] ?></span>
            </div>
            <span style="font-size:0.85rem;color:var(--text-muted);">#<?= $cat['ordre'] ?></span>
        </div>
        <?php if ($cat['description']): ?>
            <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;"><?= clean($cat['description']) ?></p>
        <?php endif; ?>
        <div style="display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:0.85rem;color:var(--text-muted);"><?= $cat['nb_produits'] ?> produits</span>
            <div class="actions">
                <a href="<?= BASE_URL ?>/admin/categories.php?action=edit&id=<?= $cat['id'] ?>" class="action-btn"><i class="fas fa-edit"></i></a>
                <a href="<?= BASE_URL ?>/admin/categories.php?action=delete&id=<?= $cat['id'] ?>" class="action-btn danger" onclick="return confirmDelete('Supprimer cette catégorie ?')"><i class="fas fa-trash"></i></a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal -->
<div class="modal-overlay <?= $editCat ? 'active' : '' ?>" id="catModal">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editCat ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h3>
            <button class="modal-close" onclick="closeModal('catModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <?php if ($editCat): ?>
                    <input type="hidden" name="edit_id" value="<?= $editCat['id'] ?>">
                    <input type="hidden" name="current_image" value="<?= $editCat['image'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" value="<?= clean($editCat['nom'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= clean($editCat['description'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Ordre d'affichage</label>
                        <input type="number" name="ordre" class="form-control" value="<?= $editCat['ordre'] ?? 0 ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control">
                            <option value="actif" <?= ($editCat['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                            <option value="inactif" <?= ($editCat['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('catModal')">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editCat): ?><script>openModal('catModal');</script><?php endif; ?>
<?php require_once 'includes/admin-footer.php'; ?>

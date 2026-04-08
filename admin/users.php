<?php
/**
 * HOLY SAVEUR - Admin Gestion des Utilisateurs
 */
$pageTitle = 'Utilisateurs';
require_once 'includes/admin-header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Activer/Désactiver
if ($action === 'toggle' && $id > 0) {
    $stmt = $db->prepare("SELECT statut FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if ($user) {
        $newStatut = $user['statut'] === 'actif' ? 'inactif' : 'actif';
        $db->prepare("UPDATE users SET statut = ? WHERE id = ?")->execute([$newStatut, $id]);
        setFlash('success', "Compte " . ($newStatut === 'actif' ? 'activé' : 'désactivé') . ' !');
    }
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Supprimer
if ($action === 'delete' && $id > 0) {
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if ($user && $user['role'] !== 'admin') {
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        setFlash('success', 'Utilisateur supprimé.');
    } else {
        setFlash('error', 'Impossible de supprimer un administrateur.');
    }
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Liste
$page = max(1, (int)($_GET['page'] ?? 1));
$totalItems = $db->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$pagination = paginate($totalItems, $page, 15);

$users = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as nb_commandes,
           (SELECT COALESCE(SUM(montant_final), 0) FROM orders WHERE user_id = u.id AND statut != 'annulee') as total_depense
    FROM users u 
    WHERE u.role = 'user'
    ORDER BY u.created_at DESC 
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
")->fetchAll();
?>

<div class="table-header">
    <h3><i class="fas fa-users" style="color:var(--primary);"></i> Utilisateurs (<?= $totalItems ?>)</h3>
    <div class="table-search">
        <i class="fas fa-search"></i>
        <input type="text" id="adminSearch" placeholder="Rechercher un utilisateur...">
    </div>
</div>

<div class="table-container">
    <table class="data-table">
        <thead>
            <tr><th>Utilisateur</th><th>Email</th><th>Téléphone</th><th>Commandes</th><th>Total dépensé</th><th>Statut</th><th>Inscrit le</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="user-avatar-small"><?= strtoupper(substr($u['prenom'],0,1)) ?></div>
                        <strong><?= clean($u['prenom'] . ' ' . $u['nom']) ?></strong>
                    </div>
                </td>
                <td style="font-size:0.85rem;"><?= clean($u['email']) ?></td>
                <td style="font-size:0.85rem;"><?= clean($u['telephone'] ?? '-') ?></td>
                <td><span class="badge badge-primary"><?= $u['nb_commandes'] ?></span></td>
                <td><strong><?= formatPrice($u['total_depense']) ?></strong></td>
                <td><?= $u['statut'] === 'actif' ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                <td style="font-size:0.8rem;color:var(--text-muted);"><?= formatDate($u['created_at']) ?></td>
                <td>
                    <div class="actions">
                        <a href="?action=toggle&id=<?= $u['id'] ?>" class="action-btn <?= $u['statut'] === 'actif' ? 'danger' : 'success' ?>" 
                           title="<?= $u['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?>">
                            <i class="fas <?= $u['statut'] === 'actif' ? 'fa-ban' : 'fa-check' ?>"></i>
                        </a>
                        <a href="?action=delete&id=<?= $u['id'] ?>" class="action-btn danger" title="Supprimer" onclick="return confirmDelete('Supprimer cet utilisateur et toutes ses données ?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($users)): ?>
    <div class="empty-state"><i class="fas fa-users"></i><h3>Aucun utilisateur</h3></div>
<?php endif; ?>

<?= renderPagination($pagination, BASE_URL . '/admin/users.php') ?>

<?php require_once 'includes/admin-footer.php'; ?>

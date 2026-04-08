<?php
/**
 * HOLY SAVEUR - Admin Notifications
 */
$pageTitle = 'Notifications';
require_once 'includes/admin-header.php';

$db = getDB();

// Marquer comme lu
if (isset($_GET['read']) && $_GET['read'] === 'all') {
    $db->query("UPDATE notifications SET lue = 1 WHERE destinataire IN ('admin','tous')");
    setFlash('success', 'Toutes les notifications marquées comme lues.');
    header('Location: ' . BASE_URL . '/admin/notifications.php');
    exit;
}

if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $db->prepare("UPDATE notifications SET lue = 1 WHERE id = ?")->execute([(int)$_GET['read']]);
    header('Location: ' . BASE_URL . '/admin/notifications.php');
    exit;
}

// Supprimer
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM notifications WHERE id = ?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Notification supprimée.');
    header('Location: ' . BASE_URL . '/admin/notifications.php');
    exit;
}

// Liste
$notifications = $db->query("SELECT n.*, u.prenom, u.nom FROM notifications n LEFT JOIN users u ON n.user_id = u.id WHERE n.destinataire IN ('admin','tous') ORDER BY n.created_at DESC LIMIT 50")->fetchAll();
$unreadCount = $db->query("SELECT COUNT(*) FROM notifications WHERE destinataire IN ('admin','tous') AND lue = 0")->fetchColumn();
?>

<div class="table-header">
    <h3><i class="fas fa-bell" style="color:var(--primary);"></i> Notifications (<?= $unreadCount ?> non lues)</h3>
    <?php if ($unreadCount > 0): ?>
        <a href="?read=all" class="btn btn-sm btn-outline"><i class="fas fa-check-double"></i> Tout marquer comme lu</a>
    <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
    <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <h3>Aucune notification</h3>
        <p>Les nouvelles notifications apparaîtront ici.</p>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php 
        $icons = ['commande'=>'fa-shopping-bag','inscription'=>'fa-user-plus','livraison'=>'fa-truck','systeme'=>'fa-cog','promo'=>'fa-tag'];
        $colors = ['commande'=>'var(--primary)','inscription'=>'var(--success)','livraison'=>'var(--info)','systeme'=>'var(--text-muted)','promo'=>'var(--warning)'];
        foreach ($notifications as $n): 
        ?>
        <div style="display:flex;align-items:flex-start;gap:14px;padding:16px 20px;background:var(--dark-card);border:1px solid var(--dark-border);border-radius:var(--radius-md);<?= !$n['lue'] ? 'border-left:3px solid var(--primary);background:rgba(255,107,0,0.03);' : '' ?>">
            <div style="width:42px;height:42px;border-radius:50%;background:rgba(255,107,0,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:<?= $colors[$n['type']] ?? 'var(--primary)' ?>;">
                <i class="fas <?= $icons[$n['type']] ?? 'fa-bell' ?>"></i>
            </div>
            <div style="flex:1;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                    <div>
                        <strong style="font-size:0.95rem;"><?= clean($n['titre']) ?></strong>
                        <?php if (!$n['lue']): ?>
                            <span class="badge badge-primary" style="margin-left:6px;font-size:0.65rem;">Nouveau</span>
                        <?php endif; ?>
                    </div>
                    <small style="color:var(--text-muted);white-space:nowrap;"><?= timeAgo($n['created_at']) ?></small>
                </div>
                <p style="font-size:0.85rem;color:var(--text-secondary);margin-top:4px;"><?= clean($n['message']) ?></p>
                <?php if ($n['prenom']): ?>
                    <div style="font-size:0.8rem;color:var(--text-muted);margin-top:6px;">
                        <i class="fas fa-user" style="font-size:0.7rem;"></i> <?= clean($n['prenom'] . ' ' . $n['nom']) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <?php if (!$n['lue']): ?>
                    <a href="?read=<?= $n['id'] ?>" class="action-btn success" title="Marquer comme lu"><i class="fas fa-check"></i></a>
                <?php endif; ?>
                <a href="?delete=<?= $n['id'] ?>" class="action-btn danger" title="Supprimer" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/admin-footer.php'; ?>

<?php
/**
 * HOLY SAVEUR - Profil utilisateur
 */
$pageTitle = 'Mon Profil';
require_once 'includes/auth.php';
requireLogin();

$user = getCurrentUser();
$auth = new Auth();

// Mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $result = $auth->updateProfile($_SESSION['user_id'], $_POST);
    if ($result['success']) {
        setFlash('success', $result['message']);
        header('Location: ' . BASE_URL . '/profile.php');
        exit;
    } else {
        $errors = $result['errors'];
    }
}

// Changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $result = $auth->changePassword(
        $_SESSION['user_id'],
        $_POST['current_password'],
        $_POST['new_password'],
        $_POST['confirm_password']
    );
    if ($result['success']) {
        setFlash('success', $result['message']);
    } else {
        setFlash('error', $result['error']);
    }
    header('Location: ' . BASE_URL . '/profile.php');
    exit;
}

// Upload photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $result = uploadImage($_FILES['photo'], 'users');
    if ($result['success']) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET photo = ? WHERE id = ?");
        $stmt->execute([$result['filename'], $_SESSION['user_id']]);
        setFlash('success', 'Photo mise à jour !');
    } else {
        setFlash('error', $result['error']);
    }
    header('Location: ' . BASE_URL . '/profile.php');
    exit;
}

require_once 'includes/header.php';
$user = getCurrentUser(); // Refresh after potential update
?>

<section class="profile-page">
    <div class="container">
        <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:32px;">
            <i class="fas fa-user" style="color:var(--primary);"></i> Mon Profil
        </h1>

        <div class="profile-layout">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <?= strtoupper(substr($user['prenom'],0,1) . substr($user['nom'],0,1)) ?>
                </div>
                <h3 class="profile-name"><?= clean($user['prenom']) . ' ' . clean($user['nom']) ?></h3>
                <p class="profile-email"><?= clean($user['email']) ?></p>
                <p style="color:var(--text-muted);font-size:0.85rem;margin-top:8px;">
                    Membre depuis <?= formatDate($user['created_at']) ?>
                </p>
                <form method="POST" enctype="multipart/form-data" style="margin-top:20px;">
                    <label class="btn btn-outline btn-sm" style="cursor:pointer;">
                        <i class="fas fa-camera"></i> Changer la photo
                        <input type="file" name="photo" accept="image/*" style="display:none;" onchange="this.form.submit()">
                    </label>
                </form>
            </div>

            <!-- Content -->
            <div>
                <!-- Informations -->
                <div class="profile-content" style="margin-bottom:24px;">
                    <h2><i class="fas fa-edit" style="color:var(--primary);"></i> Informations personnelles</h2>
                    
                    <?php if (!empty($errors ?? [])): ?>
                        <ul class="error-list">
                            <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Nom</label>
                                <input type="text" name="nom" class="form-control" value="<?= clean($user['nom']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Prénom</label>
                                <input type="text" name="prenom" class="form-control" value="<?= clean($user['prenom']) ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= clean($user['email']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" value="<?= clean($user['telephone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" class="form-control" rows="3"><?= clean($user['adresse'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                    </form>
                </div>

                <!-- Mot de passe -->
                <div class="profile-content">
                    <h2><i class="fas fa-lock" style="color:var(--warning);"></i> Changer le mot de passe</h2>
                    <form method="POST">
                        <input type="hidden" name="change_password" value="1">
                        <div class="form-group">
                            <label class="form-label">Mot de passe actuel</label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="current_password" class="form-control" required>
                                <span class="toggle-password"><i class="fas fa-eye"></i></span>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Nouveau mot de passe</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirmer</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-secondary"><i class="fas fa-key"></i> Modifier le mot de passe</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

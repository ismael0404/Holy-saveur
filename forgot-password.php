<?php
/**
 * HOLY SAVEUR - Mot de passe oublié
 */
$pageTitle = 'Mot de passe oublié';
require_once 'includes/auth.php';

$message = '';
$showReset = false;
$token = $_GET['token'] ?? '';

if ($token) {
    $showReset = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
        $auth = new Auth();
        $result = $auth->resetPassword($token, $_POST['new_password'], $_POST['confirm_password']);
        if ($result['success']) {
            setFlash('success', $result['message']);
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        $message = $result['error'];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    $result = $auth->forgotPassword($_POST['email'] ?? '');
    if ($result['success'] && isset($result['token'])) {
        $message = 'Un lien de réinitialisation a été généré. <a href="' . BASE_URL . '/forgot-password.php?token=' . $result['token'] . '" style="color:var(--primary);font-weight:600;">Cliquez ici pour réinitialiser</a>';
    } else {
        $message = $result['message'];
    }
}

require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <?php if ($showReset): ?>
            <div class="auth-header">
                <div class="auth-icon">🔑</div>
                <h1>Nouveau mot de passe</h1>
                <p>Entrez votre nouveau mot de passe</p>
            </div>
            <?php if ($message): ?><ul class="error-list"><li><?= $message ?></li></ul><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="reset" value="1">
                <div class="form-group">
                    <label class="form-label">Nouveau mot de passe</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="new_password" class="form-control" placeholder="Min. 6 caractères" required minlength="6">
                        <span class="toggle-password"><i class="fas fa-eye"></i></span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmer</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer le mot de passe" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fas fa-save"></i> Réinitialiser</button>
            </form>
        <?php else: ?>
            <div class="auth-header">
                <div class="auth-icon">📧</div>
                <h1>Mot de passe oublié</h1>
                <p>Entrez votre email pour recevoir un lien de réinitialisation</p>
            </div>
            <?php if ($message): ?>
                <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);border-radius:var(--radius-md);padding:14px;margin-bottom:20px;font-size:0.9rem;color:var(--success);">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Adresse email</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" placeholder="votre@email.com" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fas fa-paper-plane"></i> Envoyer</button>
            </form>
        <?php endif; ?>
        <div class="auth-footer" style="margin-top:24px;">
            <a href="<?= BASE_URL ?>/login.php"><i class="fas fa-arrow-left"></i> Retour à la connexion</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

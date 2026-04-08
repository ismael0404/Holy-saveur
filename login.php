<?php
/**
 * HOLY SAVEUR - Page de connexion
 */
$pageTitle = 'Connexion';
require_once 'includes/auth.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    $result = $auth->login($_POST['email'] ?? '', $_POST['password'] ?? '');
    
    if ($result['success']) {
        $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . '/';
        unset($_SESSION['redirect_after_login']);
        
        if ($result['user']['role'] === 'admin') {
            header('Location: ' . BASE_URL . '/admin/');
        } else {
            header('Location: ' . $redirect);
        }
        exit;
    } else {
        $error = $result['error'];
    }
}

require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">🔐</div>
            <h1>Connexion</h1>
            <p>Accédez à votre compte Holy Saveur</p>
        </div>

        <?php if ($error): ?>
            <ul class="error-list"><li><?= clean($error) ?></li></ul>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="form-group">
                <label class="form-label">Adresse email</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="votre@email.com" 
                           value="<?= clean($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" class="form-control" placeholder="Votre mot de passe" required>
                    <span class="toggle-password"><i class="fas fa-eye"></i></span>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;font-size:0.9rem;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--text-secondary);cursor:pointer;">
                    <input type="checkbox" name="remember" style="accent-color:var(--primary);">
                    Se souvenir de moi
                </label>
                <a href="<?= BASE_URL ?>/forgot-password.php" style="color:var(--primary);font-weight:500;">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </button>
        </form>

        <div class="auth-divider">ou</div>

        <div class="auth-footer">
            Pas encore de compte ? <a href="<?= BASE_URL ?>/register.php">Créer un compte</a>
        </div>

        <div style="margin-top:20px;padding:16px;background:var(--dark-surface);border-radius:var(--radius-md);font-size:0.8rem;color:var(--text-muted);">
            <strong style="color:var(--primary);">Comptes de test :</strong><br>
            Admin : admin@holysaveur.com<br>
            User : jean@test.com<br>
            Mot de passe : password
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

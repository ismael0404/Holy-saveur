<?php
/**
 * HOLY SAVEUR - Page d'inscription
 */
$pageTitle = 'Inscription';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    $auth = new Auth();
    $result = $auth->register($_POST);
    
    if ($result['success']) {
        setFlash('success', 'Bienvenue sur Holy Saveur ! Votre compte a été créé avec succès.');
        header('Location: ' . BASE_URL . '/');
        exit;
    } else {
        $errors = $result['errors'];
    }
}

require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">🍽️</div>
            <h1>Créer un compte</h1>
            <p>Rejoignez Holy Saveur et commandez vos plats préférés</p>
        </div>

        <?php if (!empty($errors)): ?>
            <ul class="error-list">
                <?php foreach ($errors as $err): ?>
                    <li><?= clean($err) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" id="registerForm">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nom</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="nom" class="form-control" placeholder="Votre nom" 
                               value="<?= clean($old['nom'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Prénom</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="prenom" class="form-control" placeholder="Votre prénom" 
                               value="<?= clean($old['prenom'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Adresse email</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="votre@email.com" 
                           value="<?= clean($old['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-phone input-icon"></i>
                    <input type="tel" name="telephone" class="form-control" placeholder="+225 07 00 00 00" 
                           value="<?= clean($old['telephone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Mot de passe</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" class="form-control" placeholder="Min. 6 caractères" required>
                        <span class="toggle-password"><i class="fas fa-eye"></i></span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmer</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Adresse de livraison</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-map-marker-alt input-icon"></i>
                    <input type="text" name="adresse" class="form-control" placeholder="Votre adresse complète" 
                           value="<?= clean($old['adresse'] ?? '') ?>">
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:flex;align-items:flex-start;gap:8px;color:var(--text-secondary);font-size:0.85rem;cursor:pointer;">
                    <input type="checkbox" required style="accent-color:var(--primary);margin-top:3px;">
                    J'accepte les <a href="#" style="color:var(--primary);">conditions d'utilisation</a> et la 
                    <a href="#" style="color:var(--primary);">politique de confidentialité</a>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-user-plus"></i> Créer mon compte
            </button>
        </form>

        <div class="auth-divider">ou</div>

        <div class="auth-footer">
            Déjà un compte ? <a href="<?= BASE_URL ?>/login.php">Se connecter</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

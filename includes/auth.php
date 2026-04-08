<?php
/**
 * HOLY SAVEUR - Gestion de l'authentification
 * Inscription, connexion, déconnexion, mot de passe oublié
 */

require_once __DIR__ . '/functions.php';

class Auth {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Inscription d'un nouvel utilisateur
     */
    public function register($data) {
        $errors = $this->validateRegistration($data);
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Vérifier si l'email existe déjà
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        
        if ($stmt->fetch()) {
            return ['success' => false, 'errors' => ['Cette adresse email est déjà utilisée.']];
        }

        // Hasher le mot de passe
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        // Insérer l'utilisateur
        $stmt = $this->db->prepare("
            INSERT INTO users (nom, prenom, email, telephone, password, adresse) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            clean($data['nom']),
            clean($data['prenom']),
            clean($data['email']),
            clean($data['telephone'] ?? ''),
            $hashedPassword,
            clean($data['adresse'] ?? '')
        ]);

        $userId = $this->db->lastInsertId();

        // Créer une notification pour l'admin
        createNotification(
            $userId,
            'inscription',
            'Nouvel utilisateur inscrit',
            clean($data['prenom']) . ' ' . clean($data['nom']) . ' vient de s\'inscrire.',
            'admin',
            'users.php'
        );

        // Connecter automatiquement l'utilisateur
        $this->setSession($userId, clean($data['prenom']), clean($data['nom']), clean($data['email']), 'user');

        return ['success' => true, 'user_id' => $userId];
    }

    /**
     * Connexion utilisateur
     */
    public function login($email, $password) {
        $email = clean($email);

        if (empty($email) || empty($password)) {
            return ['success' => false, 'error' => 'Veuillez remplir tous les champs.'];
        }

        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'error' => 'Email ou mot de passe incorrect.'];
        }

        if ($user['statut'] !== 'actif') {
            return ['success' => false, 'error' => 'Votre compte a été désactivé. Contactez l\'administrateur.'];
        }

        // Définir la session
        $this->setSession($user['id'], $user['prenom'], $user['nom'], $user['email'], $user['role']);

        return ['success' => true, 'user' => $user];
    }

    /**
     * Déconnexion
     */
    public function logout() {
        session_unset();
        session_destroy();
    }

    /**
     * Mot de passe oublié - Générer token
     */
    public function forgotPassword($email) {
        $email = clean($email);

        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Ne pas révéler si l'email existe ou non (sécurité)
            return ['success' => true, 'message' => 'Si cette adresse email existe, un email de réinitialisation a été envoyé.'];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
        $stmt->execute([$token, $expires, $user['id']]);

        // En production, envoyer un email avec le lien
        // Pour la démonstration, on stocke le token en session
        $_SESSION['reset_token_demo'] = $token;
        $_SESSION['reset_email_demo'] = $email;

        return ['success' => true, 'message' => 'Un lien de réinitialisation a été généré.', 'token' => $token];
    }

    /**
     * Réinitialiser le mot de passe
     */
    public function resetPassword($token, $newPassword, $confirmPassword) {
        if (empty($token) || empty($newPassword)) {
            return ['success' => false, 'error' => 'Données manquantes.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'Les mots de passe ne correspondent pas.'];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'error' => 'Le mot de passe doit contenir au moins 6 caractères.'];
        }

        $stmt = $this->db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'error' => 'Lien de réinitialisation invalide ou expiré.'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $this->db->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $stmt->execute([$hashedPassword, $user['id']]);

        return ['success' => true, 'message' => 'Mot de passe réinitialisé avec succès.'];
    }

    /**
     * Modifier le mot de passe
     */
    public function changePassword($userId, $currentPassword, $newPassword, $confirmPassword) {
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'Les nouveaux mots de passe ne correspondent pas.'];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'error' => 'Le mot de passe doit contenir au moins 6 caractères.'];
        }

        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'error' => 'Le mot de passe actuel est incorrect.'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);

        return ['success' => true, 'message' => 'Mot de passe modifié avec succès.'];
    }

    /**
     * Mettre à jour le profil
     */
    public function updateProfile($userId, $data) {
        $errors = [];

        if (empty($data['nom'])) $errors[] = 'Le nom est requis.';
        if (empty($data['prenom'])) $errors[] = 'Le prénom est requis.';
        if (empty($data['email'])) $errors[] = 'L\'email est requis.';

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Vérifier si l'email est utilisé par un autre utilisateur
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([clean($data['email']), $userId]);
        if ($stmt->fetch()) {
            return ['success' => false, 'errors' => ['Cette adresse email est déjà utilisée par un autre compte.']];
        }

        $stmt = $this->db->prepare("
            UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?
        ");
        $stmt->execute([
            clean($data['nom']),
            clean($data['prenom']),
            clean($data['email']),
            clean($data['telephone'] ?? ''),
            clean($data['adresse'] ?? ''),
            $userId
        ]);

        // Mettre à jour la session
        $_SESSION['user_prenom'] = clean($data['prenom']);
        $_SESSION['user_nom'] = clean($data['nom']);
        $_SESSION['user_email'] = clean($data['email']);

        return ['success' => true, 'message' => 'Profil mis à jour avec succès.'];
    }

    /**
     * Définir les variables de session
     */
    private function setSession($id, $prenom, $nom, $email, $role) {
        $_SESSION['user_id'] = $id;
        $_SESSION['user_prenom'] = $prenom;
        $_SESSION['user_nom'] = $nom;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = $role;
        $_SESSION['logged_in'] = true;
    }

    /**
     * Valider les données d'inscription
     */
    private function validateRegistration($data) {
        $errors = [];

        if (empty($data['nom'])) $errors[] = 'Le nom est requis.';
        if (empty($data['prenom'])) $errors[] = 'Le prénom est requis.';
        
        if (empty($data['email'])) {
            $errors[] = 'L\'email est requis.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L\'adresse email n\'est pas valide.';
        }

        if (empty($data['password'])) {
            $errors[] = 'Le mot de passe est requis.';
        } elseif (strlen($data['password']) < 6) {
            $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }

        if ($data['password'] !== ($data['confirm_password'] ?? '')) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        return $errors;
    }
}

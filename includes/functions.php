<?php
/**
 * HOLY SAVEUR - Fonctions utilitaires
 * Fonctions globales réutilisables
 */

require_once __DIR__ . '/../config/database.php';

// =============================================
// FONCTIONS DE SÉCURITÉ
// =============================================

/**
 * Nettoyer les entrées utilisateur
 */
function clean($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Générer un token CSRF
 */
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifier le token CSRF
 */
function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Générer un numéro de commande unique
 */
function generateOrderNumber() {
    return 'HS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// =============================================
// FONCTIONS UTILISATEUR
// =============================================

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifier si l'utilisateur est admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Obtenir les infos de l'utilisateur connecté
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND statut = 'actif'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Rediriger si non connecté
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = "Veuillez vous connecter pour accéder à cette page.";
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Rediriger si non admin
 */
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        $_SESSION['flash_error'] = "Accès non autorisé.";
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

// =============================================
// FONCTIONS FLASH MESSAGES
// =============================================

/**
 * Définir un message flash
 */
function setFlash($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Obtenir et supprimer un message flash
 */
function getFlash($type) {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $message = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $message;
    }
    return null;
}

/**
 * Afficher les messages flash (HTML)
 */
function displayFlashMessages() {
    $types = ['success', 'error', 'warning', 'info'];
    $icons = [
        'success' => 'fa-check-circle',
        'error' => 'fa-exclamation-circle',
        'warning' => 'fa-exclamation-triangle',
        'info' => 'fa-info-circle'
    ];
    
    foreach ($types as $type) {
        $message = getFlash($type);
        if ($message) {
            echo '<div class="toast-notification toast-' . $type . '" id="toast-' . $type . '">
                    <div class="toast-icon"><i class="fas ' . $icons[$type] . '"></i></div>
                    <div class="toast-content">
                        <p>' . $message . '</p>
                    </div>
                    <button class="toast-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                  </div>';
        }
    }
}

// =============================================
// FONCTIONS PANIER
// =============================================

/**
 * Obtenir le nombre d'articles dans le panier
 */
function getCartCount() {
    if (!isLoggedIn()) return 0;
    
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(ci.quantite), 0) as total
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    return (int)$result['total'];
}

/**
 * Obtenir le panier de l'utilisateur
 */
function getCart($userId) {
    $db = getDB();
    
    // Créer le panier s'il n'existe pas
    $stmt = $db->prepare("SELECT id FROM carts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cart = $stmt->fetch();
    
    if (!$cart) {
        $stmt = $db->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $stmt->execute([$userId]);
        $cartId = $db->lastInsertId();
    } else {
        $cartId = $cart['id'];
    }
    
    // Récupérer les articles
    $stmt = $db->prepare("
        SELECT ci.*, p.nom, p.prix, p.prix_promo, p.image, p.disponible,
               COALESCE(p.prix_promo, p.prix) as prix_final,
               (ci.quantite * COALESCE(p.prix_promo, p.prix)) as sous_total
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.cart_id = ?
        ORDER BY ci.created_at DESC
    ");
    $stmt->execute([$cartId]);
    
    return [
        'cart_id' => $cartId,
        'items' => $stmt->fetchAll(),
    ];
}

/**
 * Calculer le total du panier
 */
function getCartTotal($userId) {
    $cart = getCart($userId);
    $total = 0;
    foreach ($cart['items'] as $item) {
        $total += $item['sous_total'];
    }
    return $total;
}

// =============================================
// FONCTIONS NOTIFICATIONS
// =============================================

/**
 * Créer une notification
 */
function createNotification($userId, $type, $titre, $message, $destinataire = 'user', $lien = null) {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, type, titre, message, destinataire, lien)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $type, $titre, $message, $destinataire, $lien]);
}

/**
 * Obtenir les notifications non lues
 */
function getUnreadNotifications($userId = null, $destinataire = 'user') {
    $db = getDB();
    
    if ($destinataire === 'admin') {
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE (destinataire = 'admin' OR destinataire = 'tous') AND lue = 0
            ORDER BY created_at DESC
            LIMIT 20
        ");
        $stmt->execute();
    } else {
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE (user_id = ? OR destinataire = 'tous') AND lue = 0 AND destinataire != 'admin'
            ORDER BY created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$userId]);
    }
    
    return $stmt->fetchAll();
}

/**
 * Compter les notifications non lues
 */
function countUnreadNotifications($userId = null, $destinataire = 'user') {
    $db = getDB();
    
    if ($destinataire === 'admin') {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total FROM notifications 
            WHERE (destinataire = 'admin' OR destinataire = 'tous') AND lue = 0
        ");
        $stmt->execute();
    } else {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total FROM notifications 
            WHERE (user_id = ? OR destinataire = 'tous') AND lue = 0 AND destinataire != 'admin'
        ");
        $stmt->execute([$userId]);
    }
    
    $result = $stmt->fetch();
    return (int)$result['total'];
}

// =============================================
// FONCTIONS PRODUITS
// =============================================

/**
 * Obtenir les produits populaires
 */
function getPopularProducts($limit = 8) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, c.nom as categorie_nom
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.disponible = 1 AND p.populaire = 1 AND c.statut = 'actif'
        ORDER BY p.note_moyenne DESC, p.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Obtenir les catégories actives
 */
function getActiveCategories() {
    $db = getDB();
    $stmt = $db->query("
        SELECT c.*, COUNT(p.id) as nb_produits
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id AND p.disponible = 1
        WHERE c.statut = 'actif'
        GROUP BY c.id
        ORDER BY c.ordre ASC
    ");
    return $stmt->fetchAll();
}

// =============================================
// FONCTIONS UTILITAIRES
// =============================================

/**
 * Formater le prix
 */
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' ' . DEVISE;
}

/**
 * Formater la date
 */
function formatDate($date) {
    $timestamp = strtotime($date);
    $months = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    $month = $months[date('n', $timestamp) - 1];
    return date('d', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp);
}

/**
 * Formater la date relative
 */
function timeAgo($date) {
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'À l\'instant';
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return floor($diff / 3600) . ' h';
    if ($diff < 604800) return floor($diff / 86400) . ' j';
    return formatDate($date);
}

/**
 * Statut commande en badge HTML
 */
function orderStatusBadge($statut) {
    $badges = [
        'en_attente' => ['label' => 'En attente', 'class' => 'badge-warning'],
        'confirmee' => ['label' => 'Confirmée', 'class' => 'badge-info'],
        'en_preparation' => ['label' => 'En préparation', 'class' => 'badge-primary'],
        'en_livraison' => ['label' => 'En livraison', 'class' => 'badge-accent'],
        'livree' => ['label' => 'Livrée', 'class' => 'badge-success'],
        'annulee' => ['label' => 'Annulée', 'class' => 'badge-danger'],
    ];
    
    $badge = $badges[$statut] ?? ['label' => $statut, 'class' => 'badge-secondary'];
    return '<span class="badge ' . $badge['class'] . '">' . $badge['label'] . '</span>';
}

/**
 * Upload d'image sécurisé
 */
function uploadImage($file, $directory = 'products') {
    $targetDir = UPLOADS_PATH . $directory . '/';
    
    // Créer le dossier s'il n'existe pas
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Vérifier le type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Type de fichier non autorisé. Utilisez JPG, PNG, GIF ou WebP.'];
    }
    
    // Vérifier la taille (5 Mo max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => 'Le fichier est trop volumineux (5 Mo maximum).'];
    }
    
    // Générer un nom unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $targetFile = $targetDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'error' => 'Erreur lors de l\'upload du fichier.'];
}

/**
 * Pagination
 */
function paginate($totalItems, $currentPage, $perPage = 10) {
    $totalPages = ceil($totalItems / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'per_page' => $perPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
    ];
}

/**
 * Afficher la pagination HTML
 */
function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<div class="pagination">';
    
    // Bouton précédent
    if ($pagination['has_prev']) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($pagination['current_page'] - 1) . '" class="page-btn"><i class="fas fa-chevron-left"></i></a>';
    }
    
    // Pages
    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        if ($i == $pagination['current_page']) {
            $html .= '<span class="page-btn active">' . $i . '</span>';
        } else if ($i <= 2 || $i >= $pagination['total_pages'] - 1 || abs($i - $pagination['current_page']) <= 1) {
            $html .= '<a href="' . $baseUrl . '?page=' . $i . '" class="page-btn">' . $i . '</a>';
        } else if ($i == 3 || $i == $pagination['total_pages'] - 2) {
            $html .= '<span class="page-dots">...</span>';
        }
    }
    
    // Bouton suivant
    if ($pagination['has_next']) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($pagination['current_page'] + 1) . '" class="page-btn"><i class="fas fa-chevron-right"></i></a>';
    }
    
    $html .= '</div>';
    return $html;
}

<?php
/**
 * HOLY SAVEUR - Favoris (AJAX)
 */
require_once 'includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Connectez-vous pour ajouter aux favoris.', 'redirect' => BASE_URL . '/login.php']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $userId = $_SESSION['user_id'];
    $db = getDB();

    // Vérifier si déjà en favori
    $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $db->prepare("DELETE FROM favorites WHERE id = ?");
        $stmt->execute([$existing['id']]);
        echo json_encode(['success' => true, 'is_favorite' => false, 'message' => 'Retiré des favoris']);
    } else {
        $stmt = $db->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        echo json_encode(['success' => true, 'is_favorite' => true, 'message' => 'Ajouté aux favoris ❤️']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Requête invalide.']);

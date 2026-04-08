<?php
/**
 * HOLY SAVEUR - Notifications (AJAX endpoint)
 */
require_once 'includes/functions.php';

// Marquer tout comme lu
if (isset($_GET['action']) && $_GET['action'] === 'read_all' && isLoggedIn()) {
    $db = getDB();
    if (isAdmin()) {
        $stmt = $db->prepare("UPDATE notifications SET lue = 1 WHERE destinataire IN ('admin','tous')");
        $stmt->execute();
    } else {
        $stmt = $db->prepare("UPDATE notifications SET lue = 1 WHERE (user_id = ? OR destinataire = 'tous') AND destinataire != 'admin'");
        $stmt->execute([$_SESSION['user_id']]);
    }
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard.php?tab=notifications');
    exit;
}

// Check AJAX
if (isset($_GET['action']) && $_GET['action'] === 'check') {
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        echo json_encode(['count' => 0]);
        exit;
    }
    $count = isAdmin() 
        ? countUnreadNotifications(null, 'admin') 
        : countUnreadNotifications($_SESSION['user_id']);
    echo json_encode(['count' => $count]);
    exit;
}

// Redirection
header('Location: ' . BASE_URL . '/dashboard.php?tab=notifications');
exit;

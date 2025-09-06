<?php
/*
===============================================
JOB-ACCESS - API NOTIFICATIONS
Smart-Geeks-Innovation 2025
Gestion des notifications utilisateur
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier l'authentification
if (!isAuthenticated()) {
    sendErrorResponse('Authentification requise', 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    switch ($method) {
        case 'GET':
            getNotifications($conn, $userId);
            break;
        case 'PUT':
            markAsRead($conn, $userId);
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur API notifications: " . $e->getMessage());
    sendErrorResponse('Erreur serveur', 500);
}

function getNotifications($conn, $userId) {
    $limit = min(50, max(10, intval($_GET['limit'] ?? 20)));
    
    $stmt = $conn->prepare("
        SELECT n.*, u.prenom, u.nom, u.avatar
        FROM notifications n
        LEFT JOIN utilisateurs u ON n.expediteur_id = u.id
        WHERE n.utilisateur_id = ?
        ORDER BY n.date_creation DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    $notifications = $stmt->fetchAll();
    
    foreach ($notifications as &$notification) {
        if ($notification['expediteur_id']) {
            $notification['sender'] = [
                'name' => $notification['prenom'] . ' ' . $notification['nom'],
                'avatar' => $notification['avatar']
            ];
        }
        unset($notification['prenom'], $notification['nom'], $notification['avatar']);
    }
    
    sendSuccessResponse($notifications);
}

function markAsRead($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $notificationId = $input['id'] ?? null;
    
    if ($notificationId) {
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET lu = 1, date_lecture = NOW()
            WHERE id = ? AND utilisateur_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
    } else {
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET lu = 1, date_lecture = NOW()
            WHERE utilisateur_id = ? AND lu = 0
        ");
        $stmt->execute([$userId]);
    }
    
    sendSuccessResponse([], 'Notification(s) marquée(s) comme lue(s)');
}

?>

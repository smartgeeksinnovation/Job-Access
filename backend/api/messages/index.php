<?php
/*
===============================================
JOB-ACCESS - API MESSAGERIE
Smart-Geeks-Innovation 2025
Système de messagerie interne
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
            if (isset($_GET['conversation_id'])) {
                getMessages($conn, $userId, $_GET['conversation_id']);
            } else {
                getConversations($conn, $userId);
            }
            break;
        case 'POST':
            sendMessage($conn, $userId);
            break;
        case 'PUT':
            markAsRead($conn, $userId);
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur API messages: " . $e->getMessage());
    sendErrorResponse('Erreur serveur', 500);
}

function getConversations($conn, $userId) {
    $stmt = $conn->prepare("
        SELECT DISTINCT
            CASE 
                WHEN m.expediteur_id = ? THEN m.destinataire_id 
                ELSE m.expediteur_id 
            END as contact_id,
            u.prenom, u.nom, u.avatar, u.type_compte,
            MAX(m.date_envoi) as last_message_date,
            (SELECT contenu FROM messages m2 
             WHERE (m2.expediteur_id = ? AND m2.destinataire_id = contact_id)
                OR (m2.expediteur_id = contact_id AND m2.destinataire_id = ?)
             ORDER BY m2.date_envoi DESC LIMIT 1) as last_message,
            COUNT(CASE WHEN m.destinataire_id = ? AND m.lu = 0 THEN 1 END) as unread_count
        FROM messages m
        JOIN utilisateurs u ON u.id = CASE 
            WHEN m.expediteur_id = ? THEN m.destinataire_id 
            ELSE m.expediteur_id 
        END
        WHERE (m.expediteur_id = ? OR m.destinataire_id = ?)
        AND u.statut = 'actif'
        GROUP BY contact_id, u.prenom, u.nom, u.avatar, u.type_compte
        ORDER BY last_message_date DESC
    ");
    
    $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId]);
    $conversations = $stmt->fetchAll();
    
    sendSuccessResponse($conversations);
}

function getMessages($conn, $userId, $conversationId) {
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(10, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $stmt = $conn->prepare("
        SELECT m.*, u.prenom, u.nom, u.avatar
        FROM messages m
        JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE (
            (m.expediteur_id = ? AND m.destinataire_id = ?)
            OR (m.expediteur_id = ? AND m.destinataire_id = ?)
        )
        ORDER BY m.date_envoi DESC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->execute([$userId, $conversationId, $conversationId, $userId, $limit, $offset]);
    $messages = $stmt->fetchAll();
    
    // Marquer les messages comme lus
    $stmt = $conn->prepare("
        UPDATE messages 
        SET lu = 1, date_lecture = NOW()
        WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0
    ");
    $stmt->execute([$conversationId, $userId]);
    
    sendSuccessResponse(array_reverse($messages));
}

function sendMessage($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $recipientId = intval($input['recipient_id'] ?? 0);
    $content = sanitizeInput($input['content'] ?? '');
    
    if (!$recipientId || empty($content)) {
        sendErrorResponse('Destinataire et contenu requis', 400);
    }
    
    // Vérifier que le destinataire existe
    $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE id = ? AND statut = 'actif'");
    $stmt->execute([$recipientId]);
    if (!$stmt->fetch()) {
        sendErrorResponse('Destinataire non trouvé', 404);
    }
    
    $stmt = $conn->prepare("
        INSERT INTO messages (expediteur_id, destinataire_id, contenu, date_envoi)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$userId, $recipientId, $content]);
    
    $messageId = $conn->lastInsertId();
    
    // Créer une notification pour le destinataire
    $stmt = $conn->prepare("
        INSERT INTO notifications (
            utilisateur_id, expediteur_id, type, message, 
            reference_id, date_creation
        ) VALUES (?, ?, 'message', 'Vous avez reçu un nouveau message', ?, NOW())
    ");
    $stmt->execute([$recipientId, $userId, $messageId]);
    
    logActivity($userId, 'message_sent', ['recipient_id' => $recipientId]);
    
    sendSuccessResponse(['message_id' => $messageId], 'Message envoyé');
}

function markAsRead($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $senderId = intval($input['sender_id'] ?? 0);
    
    if (!$senderId) {
        sendErrorResponse('ID expéditeur requis', 400);
    }
    
    $stmt = $conn->prepare("
        UPDATE messages 
        SET lu = 1, date_lecture = NOW()
        WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0
    ");
    $stmt->execute([$senderId, $userId]);
    
    sendSuccessResponse([], 'Messages marqués comme lus');
}

?>

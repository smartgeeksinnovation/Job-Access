<?php
/*
===============================================
JOB-ACCESS - API CRÉATION PUBLICATIONS
Smart-Geeks-Innovation 2025
Création de publications avec médias
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier l'authentification
if (!isAuthenticated()) {
    sendErrorResponse('Authentification requise', 401);
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendErrorResponse('Méthode non autorisée', 405);
}

try {
    $userId = $_SESSION['user_id'];
    $input = json_decode(file_get_contents('php://input'), true);
    
    $content = sanitizeInput($input['content'] ?? '');
    $type = sanitizeInput($input['type'] ?? 'text');
    $visibility = sanitizeInput($input['visibility'] ?? 'public');
    $attachments = $input['attachments'] ?? [];
    
    // Validations
    if (empty($content)) {
        sendErrorResponse('Contenu requis', 400);
    }
    
    $validTypes = ['text', 'job_offer', 'event', 'article'];
    if (!in_array($type, $validTypes)) {
        sendErrorResponse('Type de publication invalide', 400);
    }
    
    $validVisibility = ['public', 'connections', 'private'];
    if (!in_array($visibility, $validVisibility)) {
        sendErrorResponse('Visibilité invalide', 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $db->beginTransaction();
    
    try {
        // Créer la publication
        $stmt = $conn->prepare("
            INSERT INTO publications (
                utilisateur_id, contenu, type_publication, visibilite, 
                date_creation, date_modification
            ) VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->execute([$userId, $content, $type, $visibility]);
        $postId = $conn->lastInsertId();
        
        // Traiter les pièces jointes
        if (!empty($attachments)) {
            foreach ($attachments as $attachment) {
                $stmt = $conn->prepare("
                    INSERT INTO medias (
                        publication_id, nom_fichier, chemin_fichier, type_media,
                        taille_fichier, date_upload
                    ) VALUES (?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $postId,
                    $attachment['name'],
                    $attachment['path'],
                    $attachment['type'],
                    $attachment['size']
                ]);
            }
        }
        
        $db->commit();
        
        logActivity($userId, 'post_created', ['post_id' => $postId, 'type' => $type]);
        
        sendSuccessResponse(['post_id' => $postId], 'Publication créée avec succès');
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    logError("Erreur création publication: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la création', 500);
}

?>

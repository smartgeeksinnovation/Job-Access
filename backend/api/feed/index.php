<?php
/*
===============================================
JOB-ACCESS - API FIL D'ACTUALITÉ
Smart-Geeks-Innovation 2025
Récupération du fil d'actualité personnalisé
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier l'authentification
if (!isAuthenticated()) {
    sendErrorResponse('Authentification requise', 401);
}

// Vérifier que c'est une requête GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendErrorResponse('Méthode non autorisée', 405);
}

try {
    $userId = $_SESSION['user_id'];
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(20, max(5, intval($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    // Récupérer les publications du fil d'actualité
    $stmt = $conn->prepare("
        SELECT 
            p.id, p.contenu, p.type_publication, p.visibilite, p.date_creation,
            u.id as author_id, u.prenom, u.nom, u.avatar, u.type_compte,
            COUNT(DISTINCT l.id) as likes_count,
            COUNT(DISTINCT c.id) as comments_count,
            MAX(CASE WHEN l.utilisateur_id = ? THEN 1 ELSE 0 END) as is_liked
        FROM publications p
        JOIN utilisateurs u ON p.utilisateur_id = u.id
        LEFT JOIN likes l ON p.id = l.publication_id
        LEFT JOIN commentaires c ON p.id = c.publication_id
        WHERE (
            p.visibilite = 'public' 
            OR (p.visibilite = 'connections' AND EXISTS (
                SELECT 1 FROM suivis s WHERE s.suiveur_id = ? AND s.suivi_id = p.utilisateur_id
            ))
            OR p.utilisateur_id = ?
        )
        AND u.statut = 'actif'
        GROUP BY p.id, u.id
        ORDER BY p.date_creation DESC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->execute([$userId, $userId, $userId, $limit, $offset]);
    $posts = $stmt->fetchAll();
    
    // Enrichir les données des publications
    foreach ($posts as &$post) {
        // Récupérer les médias
        $stmt = $conn->prepare("
            SELECT nom_fichier, chemin_fichier, type_media, taille_fichier
            FROM medias 
            WHERE publication_id = ?
            ORDER BY date_upload
        ");
        $stmt->execute([$post['id']]);
        $post['attachments'] = $stmt->fetchAll();
        
        // Formater les données auteur
        $post['author'] = [
            'id' => $post['author_id'],
            'name' => $post['prenom'] . ' ' . $post['nom'],
            'avatar' => $post['avatar'],
            'type' => $post['type_compte']
        ];
        
        // Nettoyer les champs redondants
        unset($post['author_id'], $post['prenom'], $post['nom'], $post['avatar'], $post['type_compte']);
    }
    
    // Vérifier s'il y a plus de publications
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total
        FROM publications p
        JOIN utilisateurs u ON p.utilisateur_id = u.id
        WHERE (
            p.visibilite = 'public' 
            OR (p.visibilite = 'connections' AND EXISTS (
                SELECT 1 FROM suivis s WHERE s.suiveur_id = ? AND s.suivi_id = p.utilisateur_id
            ))
            OR p.utilisateur_id = ?
        )
        AND u.statut = 'actif'
    ");
    $stmt->execute([$userId, $userId]);
    $total = $stmt->fetchColumn();
    
    $hasMore = ($offset + $limit) < $total;
    
    sendSuccessResponse([
        'posts' => $posts,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'hasMore' => $hasMore
        ]
    ]);
    
} catch (Exception $e) {
    logError("Erreur récupération fil: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la récupération du fil', 500);
}

?>

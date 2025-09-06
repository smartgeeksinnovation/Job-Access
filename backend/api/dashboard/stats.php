<?php
/*
===============================================
JOB-ACCESS - API STATISTIQUES DASHBOARD
Smart-Geeks-Innovation 2025
Récupération des statistiques utilisateur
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
    $user = getCurrentUser();
    
    if (!$user) {
        sendErrorResponse('Utilisateur non trouvé', 404);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $stats = [];
    
    // Statistiques selon le type de compte
    switch ($user['type_compte']) {
        case 'job_seeker':
        case 'freelancer':
            $stats = getJobSeekerStats($conn, $userId);
            break;
        case 'company':
        case 'enterprise':
            $stats = getCompanyStats($conn, $userId);
            break;
    }
    
    // Ajouter les statistiques communes
    $stats = array_merge($stats, getCommonStats($conn, $userId));
    
    sendSuccessResponse($stats, 'Statistiques récupérées');
    
} catch (Exception $e) {
    logError("Erreur récupération stats: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la récupération des statistiques', 500);
}

function getJobSeekerStats($conn, $userId) {
    $stats = [];
    
    // Nombre de candidatures
    $stmt = $conn->prepare("SELECT COUNT(*) FROM candidatures WHERE utilisateur_id = ?");
    $stmt->execute([$userId]);
    $stats['applications'] = $stmt->fetchColumn();
    
    // Candidatures par statut
    $stmt = $conn->prepare("
        SELECT statut, COUNT(*) as count 
        FROM candidatures 
        WHERE utilisateur_id = ? 
        GROUP BY statut
    ");
    $stmt->execute([$userId]);
    $applicationBreakdown = ['pending' => 0, 'accepted' => 0, 'rejected' => 0];
    while ($row = $stmt->fetch()) {
        $applicationBreakdown[$row['statut']] = $row['count'];
    }
    $stats['applicationsBreakdown'] = $applicationBreakdown;
    
    // Vues du profil (derniers 30 jours)
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM vues_profil 
        WHERE profil_utilisateur_id = ? 
        AND date_vue >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute([$userId]);
    $stats['profileViews'] = $stmt->fetchColumn();
    
    // Historique des vues (derniers 7 jours)
    $stmt = $conn->prepare("
        SELECT DATE(date_vue) as date, COUNT(*) as views
        FROM vues_profil 
        WHERE profil_utilisateur_id = ? 
        AND date_vue >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(date_vue)
        ORDER BY date
    ");
    $stmt->execute([$userId]);
    $viewsHistory = ['labels' => [], 'data' => []];
    while ($row = $stmt->fetch()) {
        $viewsHistory['labels'][] = date('d/m', strtotime($row['date']));
        $viewsHistory['data'][] = $row['views'];
    }
    $stats['profileViewsHistory'] = $viewsHistory;
    
    return $stats;
}

function getCompanyStats($conn, $userId) {
    $stats = [];
    
    // Nombre d'offres publiées
    $stmt = $conn->prepare("SELECT COUNT(*) FROM offres WHERE entreprise_id = ?");
    $stmt->execute([$userId]);
    $stats['jobPosts'] = $stmt->fetchColumn();
    
    // Candidatures reçues
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM candidatures c
        JOIN offres o ON c.offre_id = o.id
        WHERE o.entreprise_id = ?
    ");
    $stmt->execute([$userId]);
    $stats['applicationsReceived'] = $stmt->fetchColumn();
    
    // Vues des offres
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM vues_offre vo
        JOIN offres o ON vo.offre_id = o.id
        WHERE o.entreprise_id = ?
    ");
    $stmt->execute([$userId]);
    $stats['jobViews'] = $stmt->fetchColumn();
    
    return $stats;
}

function getCommonStats($conn, $userId) {
    $stats = [];
    
    // Messages non lus
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM messages 
        WHERE destinataire_id = ? AND lu = 0
    ");
    $stmt->execute([$userId]);
    $stats['unreadMessages'] = $stmt->fetchColumn();
    
    // Connexions/Suivis
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM suivis 
        WHERE suiveur_id = ?
    ");
    $stmt->execute([$userId]);
    $stats['connections'] = $stmt->fetchColumn();
    
    // Notifications non lues
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM notifications 
        WHERE utilisateur_id = ? AND lu = 0
    ");
    $stmt->execute([$userId]);
    $stats['unreadNotifications'] = $stmt->fetchColumn();
    
    return $stats;
}

?>

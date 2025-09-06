<?php
/*
===============================================
JOB-ACCESS - API DÉCONNEXION
Smart-Geeks-Innovation 2025
Gestion de la déconnexion des utilisateurs
===============================================
*/

require_once __DIR__ . '/../config/config.php';

try {
    $userId = $_SESSION['user_id'] ?? null;
    
    if ($userId) {
        // Logger l'activité de déconnexion
        logActivity($userId, 'logout', [
            'session_duration' => isset($_SESSION['login_time']) ? (time() - $_SESSION['login_time']) : 0
        ]);
        
        // Supprimer le token "remember me" si présent
        if (isset($_COOKIE['remember_token'])) {
            $db = new Database();
            $conn = $db->getConnection();
            
            $stmt = $conn->prepare("DELETE FROM sessions_remember WHERE utilisateur_id = ?");
            $stmt->execute([$userId]);
            
            // Supprimer le cookie
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        }
    }
    
    // Détruire la session
    session_destroy();
    
    // Supprimer tous les cookies de session
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    sendSuccessResponse([], 'Déconnexion réussie');
    
} catch (Exception $e) {
    logError("Erreur lors de la déconnexion: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la déconnexion', 500);
}

?>

<?php
/*
===============================================
JOB-ACCESS - GESTION SÉCURITÉ CSRF
Smart-Geeks-Innovation 2025
Protection contre les attaques CSRF
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier l'authentification
if (!isAuthenticated()) {
    sendErrorResponse('Authentification requise', 401);
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            getCSRFToken();
            break;
        case 'POST':
            validateCSRFToken();
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur CSRF: " . $e->getMessage());
    sendErrorResponse('Erreur de sécurité', 500);
}

function getCSRFToken() {
    $token = generateCSRFToken();
    
    sendSuccessResponse([
        'csrf_token' => $token,
        'expires_in' => CSRF_TOKEN_EXPIRY
    ]);
}

function validateCSRFToken() {
    $input = json_decode(file_get_contents('php://input'), true);
    $token = $input['token'] ?? '';
    
    if (empty($token)) {
        sendErrorResponse('Token CSRF requis', 400);
    }
    
    if (verifyCSRFToken($token)) {
        sendSuccessResponse(['valid' => true], 'Token CSRF valide');
    } else {
        sendErrorResponse('Token CSRF invalide ou expiré', 403);
    }
}

?>

<?php
/*
===============================================
JOB-ACCESS - API MISE À JOUR PROFIL
Smart-Geeks-Innovation 2025
Gestion des mises à jour de profil utilisateur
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
    $section = $_GET['section'] ?? 'basic';
    
    // Récupérer les données
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    switch ($section) {
        case 'basic':
            updateBasicInfo($conn, $userId, $input);
            break;
        case 'about':
            updateAboutInfo($conn, $userId, $input);
            break;
        case 'contact':
            updateContactInfo($conn, $userId, $input);
            break;
        default:
            sendErrorResponse('Section invalide', 400);
    }
    
} catch (Exception $e) {
    logError("Erreur mise à jour profil: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la mise à jour', 500);
}

function updateBasicInfo($conn, $userId, $input) {
    $firstName = sanitizeInput($input['firstName'] ?? '');
    $lastName = sanitizeInput($input['lastName'] ?? '');
    
    if (empty($firstName) || empty($lastName)) {
        sendErrorResponse('Prénom et nom requis', 400);
    }
    
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET prenom = ?, nom = ?, date_modification = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$firstName, $lastName, $userId]);
    
    logActivity($userId, 'profile_updated', ['section' => 'basic']);
    
    sendSuccessResponse([
        'firstName' => $firstName,
        'lastName' => $lastName
    ], 'Informations de base mises à jour');
}

function updateAboutInfo($conn, $userId, $input) {
    $bio = sanitizeInput($input['bio'] ?? '');
    $website = sanitizeInput($input['website'] ?? '');
    $linkedin = sanitizeInput($input['linkedin'] ?? '');
    
    $stmt = $conn->prepare("
        UPDATE profils 
        SET bio = ?, site_web = ?, linkedin = ?, date_modification = NOW()
        WHERE utilisateur_id = ?
    ");
    $stmt->execute([$bio, $website, $linkedin, $userId]);
    
    logActivity($userId, 'profile_updated', ['section' => 'about']);
    
    sendSuccessResponse([
        'bio' => $bio,
        'website' => $website,
        'linkedin' => $linkedin
    ], 'Section À propos mise à jour');
}

function updateContactInfo($conn, $userId, $input) {
    $phone = preg_replace('/\s+/', '', $input['phone'] ?? '');
    $location = sanitizeInput($input['location'] ?? '');
    
    if (!empty($phone) && !isValidCameroonPhone($phone)) {
        sendErrorResponse('Numéro de téléphone invalide', 400);
    }
    
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET telephone = ?, date_modification = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$phone, $userId]);
    
    $stmt = $conn->prepare("
        UPDATE profils 
        SET localisation = ?, date_modification = NOW()
        WHERE utilisateur_id = ?
    ");
    $stmt->execute([$location, $userId]);
    
    logActivity($userId, 'profile_updated', ['section' => 'contact']);
    
    sendSuccessResponse([
        'phone' => $phone,
        'location' => $location
    ], 'Informations de contact mises à jour');
}

?>

<?php
/*
===============================================
JOB-ACCESS - API GESTION EXPÉRIENCES
Smart-Geeks-Innovation 2025
CRUD des expériences professionnelles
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
            if (isset($_GET['id'])) {
                getExperience($conn, $userId, $_GET['id']);
            } else {
                getExperiences($conn, $userId);
            }
            break;
        case 'POST':
            createExperience($conn, $userId);
            break;
        case 'PUT':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                sendErrorResponse('ID requis pour la mise à jour', 400);
            }
            updateExperience($conn, $userId, $id);
            break;
        case 'DELETE':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                sendErrorResponse('ID requis pour la suppression', 400);
            }
            deleteExperience($conn, $userId, $id);
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur API expérience: " . $e->getMessage());
    sendErrorResponse('Erreur serveur', 500);
}

function getExperiences($conn, $userId) {
    $stmt = $conn->prepare("
        SELECT * FROM experiences 
        WHERE utilisateur_id = ? 
        ORDER BY date_debut DESC, en_cours DESC
    ");
    $stmt->execute([$userId]);
    $experiences = $stmt->fetchAll();
    
    sendSuccessResponse($experiences);
}

function getExperience($conn, $userId, $id) {
    $stmt = $conn->prepare("
        SELECT * FROM experiences 
        WHERE id = ? AND utilisateur_id = ?
    ");
    $stmt->execute([$id, $userId]);
    $experience = $stmt->fetch();
    
    if (!$experience) {
        sendErrorResponse('Expérience non trouvée', 404);
    }
    
    sendSuccessResponse($experience);
}

function createExperience($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $position = sanitizeInput($input['position'] ?? '');
    $company = sanitizeInput($input['company'] ?? '');
    $location = sanitizeInput($input['location'] ?? '');
    $startDate = $input['startDate'] ?? '';
    $endDate = $input['endDate'] ?? null;
    $current = isset($input['current']) ? (bool)$input['current'] : false;
    $description = sanitizeInput($input['description'] ?? '');
    
    // Validations
    if (empty($position) || empty($company) || empty($startDate)) {
        sendErrorResponse('Poste, entreprise et date de début requis', 400);
    }
    
    if (!validateDate($startDate)) {
        sendErrorResponse('Date de début invalide', 400);
    }
    
    if ($endDate && !validateDate($endDate)) {
        sendErrorResponse('Date de fin invalide', 400);
    }
    
    if ($endDate && $startDate >= $endDate && !$current) {
        sendErrorResponse('La date de fin doit être postérieure à la date de début', 400);
    }
    
    $stmt = $conn->prepare("
        INSERT INTO experiences (
            utilisateur_id, poste, entreprise, lieu, date_debut, 
            date_fin, en_cours, description, date_creation
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $userId, $position, $company, $location, $startDate,
        $current ? null : $endDate, $current, $description
    ]);
    
    $experienceId = $conn->lastInsertId();
    
    logActivity($userId, 'experience_added', ['experience_id' => $experienceId]);
    
    sendSuccessResponse(['id' => $experienceId], 'Expérience ajoutée avec succès');
}

function updateExperience($conn, $userId, $id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Vérifier que l'expérience appartient à l'utilisateur
    $stmt = $conn->prepare("SELECT id FROM experiences WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        sendErrorResponse('Expérience non trouvée', 404);
    }
    
    $position = sanitizeInput($input['position'] ?? '');
    $company = sanitizeInput($input['company'] ?? '');
    $location = sanitizeInput($input['location'] ?? '');
    $startDate = $input['startDate'] ?? '';
    $endDate = $input['endDate'] ?? null;
    $current = isset($input['current']) ? (bool)$input['current'] : false;
    $description = sanitizeInput($input['description'] ?? '');
    
    // Validations
    if (empty($position) || empty($company) || empty($startDate)) {
        sendErrorResponse('Poste, entreprise et date de début requis', 400);
    }
    
    $stmt = $conn->prepare("
        UPDATE experiences SET 
            poste = ?, entreprise = ?, lieu = ?, date_debut = ?,
            date_fin = ?, en_cours = ?, description = ?, date_modification = NOW()
        WHERE id = ? AND utilisateur_id = ?
    ");
    
    $stmt->execute([
        $position, $company, $location, $startDate,
        $current ? null : $endDate, $current, $description, $id, $userId
    ]);
    
    logActivity($userId, 'experience_updated', ['experience_id' => $id]);
    
    sendSuccessResponse([], 'Expérience mise à jour avec succès');
}

function deleteExperience($conn, $userId, $id) {
    $stmt = $conn->prepare("DELETE FROM experiences WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $userId]);
    
    if ($stmt->rowCount() === 0) {
        sendErrorResponse('Expérience non trouvée', 404);
    }
    
    logActivity($userId, 'experience_deleted', ['experience_id' => $id]);
    
    sendSuccessResponse([], 'Expérience supprimée avec succès');
}

function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

?>

<?php
/*
===============================================
JOB-ACCESS - API GESTION COMPÉTENCES
Smart-Geeks-Innovation 2025
CRUD des compétences utilisateur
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
            getSkills($conn, $userId);
            break;
        case 'POST':
            createSkill($conn, $userId);
            break;
        case 'DELETE':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                sendErrorResponse('ID requis pour la suppression', 400);
            }
            deleteSkill($conn, $userId, $id);
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur API compétence: " . $e->getMessage());
    sendErrorResponse('Erreur serveur', 500);
}

function getSkills($conn, $userId) {
    $stmt = $conn->prepare("
        SELECT c.*, cat.nom as categorie_nom
        FROM competences c
        LEFT JOIN categories_competences cat ON c.categorie_id = cat.id
        WHERE c.utilisateur_id = ? 
        ORDER BY c.niveau DESC, c.nom ASC
    ");
    $stmt->execute([$userId]);
    $skills = $stmt->fetchAll();
    
    sendSuccessResponse($skills);
}

function createSkill($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = sanitizeInput($input['name'] ?? '');
    $level = sanitizeInput($input['level'] ?? '');
    $category = sanitizeInput($input['category'] ?? '');
    
    // Validations
    if (empty($name)) {
        sendErrorResponse('Nom de la compétence requis', 400);
    }
    
    $validLevels = ['debutant', 'intermediaire', 'avance', 'expert'];
    if (!in_array($level, $validLevels)) {
        sendErrorResponse('Niveau de compétence invalide', 400);
    }
    
    // Vérifier si la compétence existe déjà
    $stmt = $conn->prepare("SELECT id FROM competences WHERE utilisateur_id = ? AND nom = ?");
    $stmt->execute([$userId, $name]);
    if ($stmt->fetch()) {
        sendErrorResponse('Cette compétence existe déjà', 409);
    }
    
    // Gérer la catégorie
    $categoryId = null;
    if (!empty($category)) {
        $stmt = $conn->prepare("SELECT id FROM categories_competences WHERE nom = ?");
        $stmt->execute([$category]);
        $categoryData = $stmt->fetch();
        
        if (!$categoryData) {
            // Créer la catégorie si elle n'existe pas
            $stmt = $conn->prepare("INSERT INTO categories_competences (nom, date_creation) VALUES (?, NOW())");
            $stmt->execute([$category]);
            $categoryId = $conn->lastInsertId();
        } else {
            $categoryId = $categoryData['id'];
        }
    }
    
    $stmt = $conn->prepare("
        INSERT INTO competences (utilisateur_id, nom, niveau, categorie_id, date_creation)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([$userId, $name, $level, $categoryId]);
    
    $skillId = $conn->lastInsertId();
    
    logActivity($userId, 'skill_added', ['skill_id' => $skillId, 'skill_name' => $name]);
    
    sendSuccessResponse(['id' => $skillId], 'Compétence ajoutée avec succès');
}

function deleteSkill($conn, $userId, $id) {
    $stmt = $conn->prepare("DELETE FROM competences WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $userId]);
    
    if ($stmt->rowCount() === 0) {
        sendErrorResponse('Compétence non trouvée', 404);
    }
    
    logActivity($userId, 'skill_deleted', ['skill_id' => $id]);
    
    sendSuccessResponse([], 'Compétence supprimée avec succès');
}

?>

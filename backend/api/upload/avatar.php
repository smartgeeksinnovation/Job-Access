<?php
/*
===============================================
JOB-ACCESS - API UPLOAD AVATAR
Smart-Geeks-Innovation 2025
Gestion de l'upload d'avatar utilisateur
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
    
    // Vérifier qu'un fichier a été uploadé
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        sendErrorResponse('Aucun fichier reçu ou erreur d\'upload', 400);
    }
    
    $file = $_FILES['file'];
    
    // Validations
    if ($file['size'] > MAX_FILE_SIZE) {
        sendErrorResponse('Fichier trop volumineux (max 5MB)', 400);
    }
    
    if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
        sendErrorResponse('Type de fichier non supporté', 400);
    }
    
    // Vérifier que c'est vraiment une image
    $imageInfo = getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        sendErrorResponse('Le fichier n\'est pas une image valide', 400);
    }
    
    // Générer un nom unique pour le fichier
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $uploadPath = UPLOAD_PATH . '/avatars/' . $fileName;
    
    // Créer le dossier si nécessaire
    if (!is_dir(UPLOAD_PATH . '/avatars')) {
        mkdir(UPLOAD_PATH . '/avatars', 0755, true);
    }
    
    // Redimensionner et optimiser l'image
    $optimizedImage = resizeAndOptimizeImage($file['tmp_name'], $imageInfo, 300, 300);
    
    if (!$optimizedImage) {
        sendErrorResponse('Erreur lors du traitement de l\'image', 500);
    }
    
    // Sauvegarder l'image optimisée
    if (!imagejpeg($optimizedImage, $uploadPath, 85)) {
        sendErrorResponse('Erreur lors de la sauvegarde', 500);
    }
    
    imagedestroy($optimizedImage);
    
    // Mettre à jour la base de données
    $db = new Database();
    $conn = $db->getConnection();
    
    // Récupérer l'ancien avatar pour le supprimer
    $stmt = $conn->prepare("SELECT avatar FROM utilisateurs WHERE id = ?");
    $stmt->execute([$userId]);
    $oldAvatar = $stmt->fetchColumn();
    
    // Mettre à jour avec le nouvel avatar
    $avatarUrl = UPLOAD_URL . '/avatars/' . $fileName;
    $stmt = $conn->prepare("UPDATE utilisateurs SET avatar = ?, date_modification = NOW() WHERE id = ?");
    $stmt->execute([$avatarUrl, $userId]);
    
    // Supprimer l'ancien avatar s'il existe
    if ($oldAvatar && strpos($oldAvatar, '/avatars/') !== false) {
        $oldFile = str_replace(UPLOAD_URL, UPLOAD_PATH, $oldAvatar);
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }
    
    logActivity($userId, 'avatar_updated', ['file_name' => $fileName]);
    
    sendSuccessResponse([
        'url' => $avatarUrl,
        'fileName' => $fileName
    ], 'Avatar mis à jour avec succès');
    
} catch (Exception $e) {
    logError("Erreur upload avatar: " . $e->getMessage());
    sendErrorResponse('Erreur lors de l\'upload', 500);
}

function resizeAndOptimizeImage($sourcePath, $imageInfo, $maxWidth, $maxHeight) {
    $sourceWidth = $imageInfo[0];
    $sourceHeight = $imageInfo[1];
    $mimeType = $imageInfo['mime'];
    
    // Calculer les nouvelles dimensions en gardant le ratio
    $ratio = min($maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
    $newWidth = round($sourceWidth * $ratio);
    $newHeight = round($sourceHeight * $ratio);
    
    // Créer l'image source
    switch ($mimeType) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($sourcePath);
            break;
        case 'image/gif':
            $sourceImage = imagecreatefromgif($sourcePath);
            break;
        case 'image/webp':
            $sourceImage = imagecreatefromwebp($sourcePath);
            break;
        default:
            return false;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    // Créer l'image de destination
    $destImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Conserver la transparence pour PNG et GIF
    if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
        imagealphablending($destImage, false);
        imagesavealpha($destImage, true);
        $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
        imagefilledrectangle($destImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Redimensionner
    imagecopyresampled($destImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $sourceWidth, $sourceHeight);
    
    imagedestroy($sourceImage);
    
    return $destImage;
}

?>

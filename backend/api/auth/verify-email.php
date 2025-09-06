<?php
/*
===============================================
JOB-ACCESS - API VÉRIFICATION EMAIL
Smart-Geeks-Innovation 2025
Vérification des codes email
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendErrorResponse('Méthode non autorisée', 405);
}

try {
    // Récupérer les données
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $email = strtolower(trim($input['email'] ?? ''));
    $code = trim($input['code'] ?? '');
    
    // Validations
    if (empty($email) || empty($code)) {
        sendErrorResponse('Email et code requis', 400);
    }
    
    if (!isValidEmail($email)) {
        sendErrorResponse('Adresse email invalide', 400);
    }
    
    if (!preg_match('/^\d{6}$/', $code)) {
        sendErrorResponse('Code de vérification invalide', 400);
    }
    
    // Connexion à la base de données
    $db = new Database();
    $conn = $db->getConnection();
    
    // Rechercher l'utilisateur avec le code
    $stmt = $conn->prepare("
        SELECT id, prenom, nom, email, code_verification_email, expiration_code_email, email_verifie
        FROM utilisateurs 
        WHERE email = ? AND statut != 'supprime'
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendErrorResponse('Utilisateur non trouvé', 404);
    }
    
    if ($user['email_verifie']) {
        sendErrorResponse('Email déjà vérifié', 400);
    }
    
    // Vérifier le code et son expiration
    if ($user['code_verification_email'] !== $code) {
        logActivity($user['id'], 'email_verification_failed', ['reason' => 'invalid_code']);
        sendErrorResponse('Code de vérification incorrect', 400);
    }
    
    if (strtotime($user['expiration_code_email']) < time()) {
        sendErrorResponse('Code de vérification expiré', 400);
    }
    
    // Marquer l'email comme vérifié
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET email_verifie = 1, 
            statut = 'actif',
            code_verification_email = NULL,
            expiration_code_email = NULL,
            date_verification_email = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);
    
    // Logger l'activité
    logActivity($user['id'], 'email_verified', ['email' => $email]);
    
    // Envoyer email de bienvenue
    sendWelcomeEmail($user['email'], $user['prenom']);
    
    sendSuccessResponse([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'verified' => true
    ], 'Email vérifié avec succès !');
    
} catch (Exception $e) {
    logError("Erreur lors de la vérification email: " . $e->getMessage());
    sendErrorResponse('Erreur lors de la vérification', 500);
}

function sendWelcomeEmail($email, $firstName) {
    try {
        $subject = "Bienvenue sur Job-Access !";
        $message = "
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .cta { text-align: center; margin: 20px 0; }
                .btn { background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Bienvenue sur Job-Access !</h1>
                </div>
                <div class='content'>
                    <h2>Félicitations {$firstName} !</h2>
                    <p>Votre compte Job-Access est maintenant activé. Vous pouvez commencer à explorer les opportunités qui vous attendent.</p>
                    <div class='cta'>
                        <a href='" . APP_URL . "/dashboard.html' class='btn'>Accéder à mon tableau de bord</a>
                    </div>
                    <p>Prochaines étapes :</p>
                    <ul>
                        <li>Complétez votre profil</li>
                        <li>Ajoutez vos compétences et expériences</li>
                        <li>Explorez les offres disponibles</li>
                        <li>Connectez-vous avec d'autres professionnels</li>
                    </ul>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
            'Reply-To: ' . SMTP_FROM_EMAIL
        ];
        
        return mail($email, $subject, $message, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        logError("Erreur envoi email bienvenue: " . $e->getMessage());
        return false;
    }
}

?>

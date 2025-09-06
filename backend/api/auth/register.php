<?php
/*
===============================================
JOB-ACCESS - API INSCRIPTION
Smart-Geeks-Innovation 2025
Gestion de l'inscription des utilisateurs
===============================================
*/

// Headers CORS obligatoires
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/config.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendErrorResponse('Méthode non autorisée', 405);
}

// Désactiver temporairement CSRF pour les tests
// $headers = getallheaders();
// $csrfToken = $headers['X-CSRF-TOKEN'] ?? $_POST['csrf_token'] ?? '';
// if (!verifyCSRFToken($csrfToken)) {
//     sendErrorResponse('Token CSRF invalide', 403);
// }

try {
    // Récupérer et valider les données
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $requiredFields = ['accountType', 'firstName', 'lastName', 'email', 'phone', 'password', 'confirmPassword'];
    
    foreach ($requiredFields as $field) {
        if (!isset($input[$field]) || empty(trim($input[$field]))) {
            sendErrorResponse("Le champ {$field} est requis", 400);
        }
    }
    
    // Nettoyer les données
    $accountType = sanitizeInput($input['accountType']);
    $firstName = sanitizeInput($input['firstName']);
    $lastName = sanitizeInput($input['lastName']);
    $email = strtolower(trim($input['email']));
    $phone = preg_replace('/\s+/', '', $input['phone']);
    $password = $input['password'];
    $confirmPassword = $input['confirmPassword'];
    $terms = isset($input['terms']) ? (bool)$input['terms'] : false;
    $newsletter = isset($input['newsletter']) ? (bool)$input['newsletter'] : false;
    
    // Validations
    $validAccountTypes = ['job_seeker', 'freelancer', 'company', 'enterprise'];
    if (!in_array($accountType, $validAccountTypes)) {
        sendErrorResponse('Type de compte invalide', 400);
    }
    
    if (!isValidEmail($email)) {
        sendErrorResponse('Adresse email invalide', 400);
    }
    
    if (!isValidCameroonPhone($phone)) {
        sendErrorResponse('Numéro de téléphone invalide', 400);
    }
    
    if (strlen($password) < 8) {
        sendErrorResponse('Le mot de passe doit contenir au moins 8 caractères', 400);
    }
    
    if ($password !== $confirmPassword) {
        sendErrorResponse('Les mots de passe ne correspondent pas', 400);
    }
    
    if (!$terms) {
        sendErrorResponse('Vous devez accepter les conditions d\'utilisation', 400);
    }
    
    // Vérifier la force du mot de passe
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        sendErrorResponse('Le mot de passe doit contenir au moins une minuscule, une majuscule et un chiffre', 400);
    }
    
    // Connexion à la base de données
    $db = new Database();
    $conn = $db->getConnection();
    
    // Vérifier si l'email existe déjà
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        sendErrorResponse('Cette adresse email est déjà utilisée', 409);
    }
    
    // Vérifier si le téléphone existe déjà
    $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    
    if ($stmt->fetch()) {
        sendErrorResponse('Ce numéro de téléphone est déjà utilisé', 409);
    }
    
    // Commencer une transaction
    $db->beginTransaction();
    
    try {
        // Hasher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Générer un code de vérification email
        $verificationCode = sprintf('%06d', mt_rand(100000, 999999));
        $verificationExpiry = date('Y-m-d H:i:s', time() + EMAIL_VERIFICATION_EXPIRY);
        
        // Insérer l'utilisateur
        $stmt = $conn->prepare("
            INSERT INTO users (
                user_type, first_name, last_name, email, phone, password,
                verification_token, is_verified, is_active,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, NOW())
        ");
        
        $stmt->execute([
            $accountType, $firstName, $lastName, $email, $phone,
            $hashedPassword, $verificationCode
        ]);
        
        $userId = $conn->lastInsertId();
        
        // Envoyer l'email de vérification
        $emailSent = sendVerificationEmail($email, $firstName, $verificationCode);
        
        if (!$emailSent) {
            logError("Échec de l'envoi de l'email de vérification", ['email' => $email, 'user_id' => $userId]);
        }
        
        // Logger l'activité
        logActivity($userId, 'user_registered', [
            'account_type' => $accountType,
            'email' => $email,
            'verification_email_sent' => $emailSent
        ]);
        
        // Valider la transaction
        $db->commit();
        
        // Réponse de succès
        sendSuccessResponse([
            'user_id' => $userId,
            'email' => $email,
            'verification_required' => true,
            'verification_email_sent' => $emailSent
        ], 'Inscription réussie ! Vérifiez votre email pour activer votre compte.');
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    logError("Erreur lors de l'inscription: " . $e->getMessage(), [
        'email' => $email ?? 'unknown',
        'trace' => $e->getTraceAsString()
    ]);
    
    sendErrorResponse('Erreur lors de l\'inscription. Veuillez réessayer.', 500);
}

/**
 * Envoyer l'email de vérification
 */
function sendVerificationEmail($email, $firstName, $code) {
    try {
        // Configuration PHPMailer (à adapter selon vos besoins)
        $subject = "Vérification de votre compte Job-Access";
        $message = "
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .code { font-size: 24px; font-weight: bold; color: #2563eb; text-align: center; padding: 20px; background: white; margin: 20px 0; border-radius: 8px; }
                .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Bienvenue sur Job-Access !</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour {$firstName},</h2>
                    <p>Merci de vous être inscrit sur Job-Access, la plateforme qui connecte talents et opportunités au Cameroun.</p>
                    <p>Pour activer votre compte, veuillez utiliser le code de vérification suivant :</p>
                    <div class='code'>{$code}</div>
                    <p>Ce code expire dans 24 heures.</p>
                    <p>Si vous n'avez pas créé de compte, ignorez cet email.</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 Job-Access - Smart-Geeks-Innovation</p>
                    <p>Cameroun | www.job-access.cm</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
            'Reply-To: ' . SMTP_FROM_EMAIL,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        return mail($email, $subject, $message, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        logError("Erreur envoi email: " . $e->getMessage());
        return false;
    }
}

?>

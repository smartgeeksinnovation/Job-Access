<?php
/*
===============================================
JOB-ACCESS - API CONNEXION
Smart-Geeks-Innovation 2025
Gestion de la connexion des utilisateurs
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendErrorResponse('Méthode non autorisée', 405);
}

// Vérifier le token CSRF
$headers = getallheaders();
$csrfToken = $headers['X-CSRF-TOKEN'] ?? $_POST['csrf_token'] ?? '';

if (!verifyCSRFToken($csrfToken)) {
    sendErrorResponse('Token CSRF invalide', 403);
}

try {
    // Récupérer et valider les données
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $email = strtolower(trim($input['email'] ?? ''));
    $password = $input['password'] ?? '';
    $remember = isset($input['remember']) ? (bool)$input['remember'] : false;
    
    // Validations de base
    if (empty($email) || empty($password)) {
        sendErrorResponse('Email et mot de passe requis', 400);
    }
    
    if (!isValidEmail($email)) {
        sendErrorResponse('Adresse email invalide', 400);
    }
    
    // Connexion à la base de données
    $db = new Database();
    $conn = $db->getConnection();
    
    // Rechercher l'utilisateur
    $stmt = $conn->prepare("
        SELECT id, user_type, first_name, last_name, email, phone, password, 
               is_active, is_verified, is_premium, profile_picture,
               login_attempts, last_login,
               created_at, updated_at
        FROM users 
        WHERE email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Simuler le temps de vérification pour éviter l'énumération d'emails
        password_verify('dummy', '$2y$10$dummy.hash.to.prevent.timing.attacks');
        sendErrorResponse('Identifiants incorrects', 401);
    }
    
    // Vérifier si le compte est bloqué (trop de tentatives)
    if ($user['login_attempts'] >= 5) {
        $lastAttempt = strtotime($user['last_login']);
        $lockoutTime = 15 * 60; // 15 minutes
        
        if (time() - $lastAttempt < $lockoutTime) {
            $remainingTime = $lockoutTime - (time() - $lastAttempt);
            sendErrorResponse("Compte temporairement bloqué. Réessayez dans " . ceil($remainingTime / 60) . " minutes.", 429);
        } else {
            // Réinitialiser les tentatives après le délai
            $stmt = $conn->prepare("UPDATE users SET login_attempts = 0 WHERE id = ?");
            $stmt->execute([$user['id']]);
            $user['login_attempts'] = 0;
        }
    }
    
    // Vérifier le mot de passe
    if (!password_verify($password, $user['password'])) {
        // Incrémenter les tentatives de connexion
        $stmt = $conn->prepare("
            UPDATE users 
            SET login_attempts = login_attempts + 1,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);
        
        logActivity($user['id'], 'login_failed', ['reason' => 'invalid_password']);
        sendErrorResponse('Identifiants incorrects', 401);
    }
    
    // Vérifier le statut du compte
    if (!$user['is_active']) {
        sendErrorResponse('Votre compte a été désactivé. Contactez le support.', 403);
    }
    
    // Vérifier si l'email est vérifié
    if (!$user['is_verified']) {
        // Générer un nouveau code de vérification
        $verificationCode = sprintf('%06d', mt_rand(100000, 999999));
        $verificationExpiry = date('Y-m-d H:i:s', time() + EMAIL_VERIFICATION_EXPIRY);
        
        $stmt = $conn->prepare("
            UPDATE users 
            SET verification_token = ?, email_verified_at = ?
            WHERE id = ?
        ");
        $stmt->execute([$verificationCode, $verificationExpiry, $user['id']]);
        
        // Envoyer le code par email
        sendVerificationEmail($user['email'], $user['first_name'], $verificationCode);
        
        sendErrorResponse('Email non vérifié. Un nouveau code de vérification a été envoyé.', 403, [
            'needs_verification' => true,
            'email' => $user['email']
        ]);
    }
    
    // Connexion réussie - Réinitialiser les tentatives et mettre à jour la dernière connexion
    $stmt = $conn->prepare("
        UPDATE users 
        SET login_attempts = 0,
            last_login = NOW(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);
    
    // Créer la session
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['is_premium'] = ($user['is_premium'] == 1);
    $_SESSION['login_time'] = time();
    
    // Gestion du "Se souvenir de moi"
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', time() + (30 * 24 * 3600)); // 30 jours
        
        // Stocker le token en base
        $stmt = $conn->prepare("
            INSERT INTO user_sessions (id, user_id, created_at, last_activity)
            VALUES (?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE last_activity = NOW()
        ");
        $stmt->execute([hash('sha256', $token), $user['id']]);
        
        // Créer le cookie
        setcookie('remember_token', $token, time() + (30 * 24 * 3600), '/', '', false, true);
    }
    
    // Logger l'activité
    logActivity($user['id'], 'login_success', [
        'remember_me' => $remember,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ]);
    
    // Préparer les données utilisateur pour la réponse
    $userData = [
        'id' => $user['id'],
        'firstName' => $user['first_name'],
        'lastName' => $user['last_name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'accountType' => $user['user_type'],
        'isPremium' => ($user['is_premium'] == 1),
        'avatar' => $user['profile_picture'],
        'memberSince' => $user['created_at']
    ];
    
    // Déterminer l'URL de redirection selon le type de compte
    $redirectUrl = 'dashboard.html';
    switch ($user['user_type']) {
        case 'job_seeker':
        case 'freelancer':
            $redirectUrl = 'dashboard.html';
            break;
        case 'company':
        case 'enterprise':
            $redirectUrl = 'dashboard.html';
            break;
    }
    
    // Réponse de succès
    sendSuccessResponse([
        'user' => $userData,
        'redirectUrl' => $redirectUrl,
        'sessionId' => session_id()
    ], 'Connexion réussie !');
    
} catch (Exception $e) {
    logError("Erreur lors de la connexion: " . $e->getMessage(), [
        'email' => $email ?? 'unknown',
        'trace' => $e->getTraceAsString()
    ]);
    
    sendErrorResponse('Erreur lors de la connexion. Veuillez réessayer.', 500);
}

/**
 * Envoyer l'email de vérification
 */
function sendVerificationEmail($email, $firstName, $code) {
    try {
        $subject = "Code de vérification Job-Access";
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
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Vérification de votre email</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour {$firstName},</h2>
                    <p>Voici votre code de vérification pour accéder à votre compte Job-Access :</p>
                    <div class='code'>{$code}</div>
                    <p>Ce code expire dans 24 heures.</p>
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

<?php
/*
===============================================
JOB-ACCESS - CONFIGURATION GÉNÉRALE
Smart-Geeks-Innovation 2025
Configuration générale de l'application
===============================================
*/

// Inclure la configuration de la base de données
require_once 'database.php';
// require_once 'constants.php'; // Fichier supprimé - constantes consolidées ici

// Configuration de l'application
define('APP_NAME', 'Job-Access');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/Job-Access');
define('API_URL', APP_URL . '/api');
define('UPLOAD_URL', APP_URL . '/uploads');

// Chemins des dossiers
define('ROOT_PATH', dirname(dirname(__DIR__)));
define('API_PATH', ROOT_PATH . '/api');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('LOGS_PATH', ROOT_PATH . '/logs');

// Configuration des uploads
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// Configuration de sécurité
define('JWT_SECRET', 'your-secret-key-change-in-production');
define('JWT_EXPIRY', 3600 * 24); // 24 heures
define('CSRF_TOKEN_EXPIRY', 3600); // 1 heure
define('EMAIL_VERIFICATION_EXPIRY', 3600 * 24); // 24 heures
define('PASSWORD_RESET_EXPIRY', 3600); // 1 heure

// Configuration email
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@job-access.cm');
define('SMTP_FROM_NAME', 'Job-Access');

// Configuration des paiements
define('ORANGE_MONEY_API_URL', 'https://api.orange.com/orange-money-webpay/cm/v1');
define('ORANGE_MONEY_MERCHANT_KEY', 'your-orange-money-key');
define('MTN_MOMO_API_URL', 'https://sandbox.momodeveloper.mtn.com');
define('MTN_MOMO_SUBSCRIPTION_KEY', 'your-mtn-subscription-key');

// Configuration des abonnements
define('PREMIUM_PRICES', [
    'weekly' => 500,   // 500 FCFA
    'monthly' => 2000, // 2000 FCFA
    'yearly' => 15000  // 15000 FCFA
]);

// Configuration des limites
define('FREE_ACCOUNT_LIMITS', [
    'applications_per_month' => 10,
    'messages_per_day' => 20,
    'profile_views_per_day' => 50,
    'job_posts_per_month' => 2
]);

define('PREMIUM_ACCOUNT_LIMITS', [
    'applications_per_month' => -1, // illimité
    'messages_per_day' => -1,
    'profile_views_per_day' => -1,
    'job_posts_per_month' => -1
]);

// Headers de sécurité
function setSecurityHeaders() {
    // Protection CSRF
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // CORS pour les requêtes AJAX
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        $allowed_origins = [
            'http://localhost',
            'http://127.0.0.1',
            APP_URL
        ];
        
        if (in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
            header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
        }
    }
    
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');
    header('Access-Control-Allow-Credentials: true');
    
    // Gérer les requêtes OPTIONS (preflight)
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// Fonction pour créer les dossiers nécessaires
function createRequiredDirectories() {
    $directories = [
        UPLOAD_PATH,
        UPLOAD_PATH . '/avatars',
        UPLOAD_PATH . '/posts',
        UPLOAD_PATH . '/documents',
        UPLOAD_PATH . '/temp',
        LOGS_PATH
    ];
    
    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            
            // Créer un fichier .htaccess pour sécuriser les uploads
            if (strpos($dir, 'uploads') !== false) {
                $htaccess = $dir . '/.htaccess';
                if (!file_exists($htaccess)) {
                    file_put_contents($htaccess, "Options -Indexes\nOptions -ExecCGI\nAddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi");
                }
            }
        }
    }
}

// Fonction pour générer un token CSRF
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time']) || 
        (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_EXPIRY) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

// Fonction pour vérifier un token CSRF
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    if ((time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_EXPIRY) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Fonction pour nettoyer les données d'entrée
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fonction pour valider un email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Fonction pour valider un numéro de téléphone camerounais
function isValidCameroonPhone($phone) {
    $phone = preg_replace('/\s+/', '', $phone);
    return preg_match('/^[6-9]\d{8}$/', $phone);
}

// Fonction pour générer un mot de passe sécurisé
function generateSecurePassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    return substr(str_shuffle($chars), 0, $length);
}

// Fonction pour logger les erreurs
function logError($message, $context = []) {
    $logFile = LOGS_PATH . '/app_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = "[{$timestamp}] ERROR: {$message}{$contextStr}" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Fonction pour logger les activités
function logActivity($userId, $action, $details = []) {
    $logFile = LOGS_PATH . '/user_activities.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $logData = [
        'timestamp' => $timestamp,
        'user_id' => $userId,
        'action' => $action,
        'ip' => $ip,
        'user_agent' => $userAgent,
        'details' => $details
    ];
    
    $logMessage = json_encode($logData) . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Fonction pour envoyer une réponse JSON
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Fonction pour envoyer une réponse d'erreur
function sendErrorResponse($message, $statusCode = 400, $details = []) {
    $response = [
        'success' => false,
        'message' => $message,
        'error_code' => $statusCode
    ];
    
    if (!empty($details) && ENVIRONMENT === 'development') {
        $response['details'] = $details;
    }
    
    sendJsonResponse($response, $statusCode);
}

// Fonction pour envoyer une réponse de succès
function sendSuccessResponse($data = [], $message = 'Opération réussie') {
    $response = [
        'success' => true,
        'message' => $message,
        'data' => $data
    ];
    
    sendJsonResponse($response, 200);
}

// Initialisation de l'application
function initializeApp() {
    // Définir les headers de sécurité
    setSecurityHeaders();
    
    // Créer les dossiers nécessaires
    createRequiredDirectories();
    
    // Générer le token CSRF pour les requêtes qui en ont besoin
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        generateCSRFToken();
    }
}

// Fonction pour vérifier si l'utilisateur est authentifié
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fonction pour obtenir l'utilisateur actuel
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        
        return $stmt->fetch();
    } catch (Exception $e) {
        logError("Erreur lors de la récupération de l'utilisateur: " . $e->getMessage());
        return null;
    }
}

// Fonction pour vérifier les permissions
function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    // Logique de vérification des permissions selon le type de compte
    switch ($permission) {
        case 'post_job':
            return in_array($user['user_type'], ['company', 'enterprise']);
        case 'apply_job':
            return in_array($user['user_type'], ['job_seeker', 'freelancer']);
        case 'premium_features':
            return $user['is_premium'] == 1;
        default:
            return true;
    }
}

// Initialiser l'application
initializeApp();

?>

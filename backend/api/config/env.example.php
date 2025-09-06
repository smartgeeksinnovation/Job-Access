<?php
/*
===============================================
JOB-ACCESS - VARIABLES D'ENVIRONNEMENT
Smart-Geeks-Innovation 2025
Configuration des variables d'environnement
===============================================
*/

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_access');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'environnement
define('ENVIRONMENT', 'development'); // development, staging, production

// Configuration des emails
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM_EMAIL', 'noreply@job-access.com');
define('MAIL_FROM_NAME', 'Job-Access');

// Configuration des paiements Orange Money
define('ORANGE_MONEY_BASE_URL', 'https://api.orange.com/orange-money-webpay/dev/v1');
define('ORANGE_MONEY_MERCHANT_KEY', 'your-orange-money-merchant-key');
define('ORANGE_MONEY_CLIENT_ID', 'your-orange-money-client-id');
define('ORANGE_MONEY_CLIENT_SECRET', 'your-orange-money-client-secret');

// Configuration des paiements MTN Mobile Money
define('MTN_MOMO_BASE_URL', 'https://sandbox.momodeveloper.mtn.com');
define('MTN_MOMO_PRIMARY_KEY', 'your-mtn-momo-primary-key');
define('MTN_MOMO_SECONDARY_KEY', 'your-mtn-momo-secondary-key');
define('MTN_MOMO_API_USER', 'your-mtn-momo-api-user');
define('MTN_MOMO_API_KEY', 'your-mtn-momo-api-key');

// Configuration des uploads
define('UPLOAD_MAX_SIZE', 5242880); // 5MB en bytes
define('UPLOAD_ALLOWED_TYPES', 'jpg,jpeg,png,gif,pdf,doc,docx');
define('UPLOAD_PATH', __DIR__ . '/../../../uploads/');

// Configuration de sécurité
define('JWT_SECRET', 'your-jwt-secret-key-change-this-in-production');
define('CSRF_SECRET', 'your-csrf-secret-key-change-this-in-production');
define('PASSWORD_SALT', 'your-password-salt-change-this-in-production');

// Configuration des sessions
define('SESSION_LIFETIME', 3600); // 1 heure
define('REMEMBER_ME_LIFETIME', 2592000); // 30 jours

// Configuration des limites
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes
define('API_RATE_LIMIT', 100); // Requêtes par minute

// URLs de l'application
define('BASE_URL', 'http://localhost/Job-Access');
define('FRONTEND_URL', BASE_URL . '/frontend');
define('BACKEND_URL', BASE_URL . '/backend');
define('API_URL', BACKEND_URL . '/api');

// Configuration des notifications
define('NOTIFICATION_TYPES', [
    'message' => 'Nouveau message',
    'like' => 'J\'aime',
    'comment' => 'Commentaire',
    'connection' => 'Nouvelle connexion',
    'job' => 'Offre d\'emploi',
    'system' => 'Notification système'
]);

// Configuration des abonnements premium
define('PREMIUM_PLANS', [
    'weekly' => [
        'name' => 'Hebdomadaire',
        'price' => 500,
        'duration' => 7,
        'currency' => 'XAF'
    ],
    'monthly' => [
        'name' => 'Mensuel',
        'price' => 2000,
        'duration' => 30,
        'currency' => 'XAF'
    ],
    'yearly' => [
        'name' => 'Annuel',
        'price' => 15000,
        'duration' => 365,
        'currency' => 'XAF'
    ]
]);

// Configuration du cache
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 3600); // 1 heure
define('CACHE_PATH', __DIR__ . '/../../../cache/');

// Configuration des logs
define('LOG_ENABLED', true);
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('LOG_PATH', __DIR__ . '/../../../logs/');
define('LOG_MAX_SIZE', 10485760); // 10MB

?>

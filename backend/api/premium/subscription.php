<?php
/*
===============================================
JOB-ACCESS - API ABONNEMENT PREMIUM
Smart-Geeks-Innovation 2025
Gestion des abonnements premium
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
            getSubscriptionStatus($conn, $userId);
            break;
        case 'POST':
            handleSubscriptionAction($conn, $userId);
            break;
        default:
            sendErrorResponse('Méthode non autorisée', 405);
    }
    
} catch (Exception $e) {
    logError("Erreur API premium: " . $e->getMessage());
    sendErrorResponse('Erreur serveur', 500);
}

function getSubscriptionStatus($conn, $userId) {
    $stmt = $conn->prepare("
        SELECT 
            u.abonnement_premium,
            u.date_debut_premium,
            u.date_fin_premium,
            u.type_compte,
            CASE 
                WHEN u.date_fin_premium > NOW() THEN 'actif'
                WHEN u.date_fin_premium <= NOW() THEN 'expire'
                ELSE 'inactif'
            END as statut_premium,
            DATEDIFF(u.date_fin_premium, NOW()) as jours_restants
        FROM utilisateurs u
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $subscription = $stmt->fetch();
    
    if (!$subscription) {
        sendErrorResponse('Utilisateur non trouvé', 404);
    }
    
    // Récupérer les statistiques d'utilisation
    $stats = getPremiumUsageStats($conn, $userId);
    
    // Récupérer l'historique des paiements
    $stmt = $conn->prepare("
        SELECT 
            montant, devise, plan_abonnement, statut,
            date_creation, date_validation
        FROM paiements 
        WHERE utilisateur_id = ? 
        ORDER BY date_creation DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $paymentHistory = $stmt->fetchAll();
    
    sendSuccessResponse([
        'subscription' => $subscription,
        'usage_stats' => $stats,
        'payment_history' => $paymentHistory,
        'premium_features' => getPremiumFeatures(),
        'pricing' => PREMIUM_PRICES
    ]);
}

function handleSubscriptionAction($conn, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = sanitizeInput($input['action'] ?? '');
    
    switch ($action) {
        case 'cancel':
            cancelSubscription($conn, $userId);
            break;
        case 'renew':
            renewSubscription($conn, $userId, $input);
            break;
        case 'upgrade':
            upgradeSubscription($conn, $userId, $input);
            break;
        default:
            sendErrorResponse('Action non reconnue', 400);
    }
}

function cancelSubscription($conn, $userId) {
    // Vérifier que l'utilisateur a un abonnement actif
    $stmt = $conn->prepare("
        SELECT abonnement_premium, date_fin_premium 
        FROM utilisateurs 
        WHERE id = ? AND abonnement_premium = 'actif'
    ");
    $stmt->execute([$userId]);
    $subscription = $stmt->fetch();
    
    if (!$subscription) {
        sendErrorResponse('Aucun abonnement actif trouvé', 404);
    }
    
    // Marquer l'abonnement comme annulé (reste actif jusqu'à expiration)
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET abonnement_premium = 'annule'
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    
    // Créer une notification
    $stmt = $conn->prepare("
        INSERT INTO notifications (
            utilisateur_id, type, message, date_creation
        ) VALUES (?, 'subscription_cancelled', 'Votre abonnement premium a été annulé. Il restera actif jusqu\\'à expiration.', NOW())
    ");
    $stmt->execute([$userId]);
    
    logActivity($userId, 'subscription_cancelled');
    
    sendSuccessResponse([], 'Abonnement annulé avec succès');
}

function renewSubscription($conn, $userId, $input) {
    $plan = sanitizeInput($input['plan'] ?? '');
    
    if (!array_key_exists($plan, PREMIUM_PRICES)) {
        sendErrorResponse('Plan d\'abonnement invalide', 400);
    }
    
    // Calculer la nouvelle date d'expiration
    $stmt = $conn->prepare("SELECT date_fin_premium FROM utilisateurs WHERE id = ?");
    $stmt->execute([$userId]);
    $currentExpiry = $stmt->fetchColumn();
    
    $newExpiry = calculateNewExpiryDate($currentExpiry, $plan);
    
    // Mettre à jour l'abonnement
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET abonnement_premium = 'actif',
            date_fin_premium = ?
        WHERE id = ?
    ");
    $stmt->execute([$newExpiry, $userId]);
    
    logActivity($userId, 'subscription_renewed', ['plan' => $plan]);
    
    sendSuccessResponse([
        'new_expiry' => $newExpiry,
        'plan' => $plan
    ], 'Abonnement renouvelé avec succès');
}

function upgradeSubscription($conn, $userId, $input) {
    $newPlan = sanitizeInput($input['plan'] ?? '');
    
    if (!array_key_exists($newPlan, PREMIUM_PRICES)) {
        sendErrorResponse('Plan d\'abonnement invalide', 400);
    }
    
    // Récupérer l'abonnement actuel
    $stmt = $conn->prepare("
        SELECT abonnement_premium, date_debut_premium, date_fin_premium 
        FROM utilisateurs 
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    $current = $stmt->fetch();
    
    if (!$current || $current['abonnement_premium'] !== 'actif') {
        sendErrorResponse('Aucun abonnement actif trouvé', 404);
    }
    
    // Calculer le crédit restant et le nouveau prix
    $remainingDays = max(0, (strtotime($current['date_fin_premium']) - time()) / 86400);
    $credit = calculateProRataCredit($remainingDays, $current['plan'] ?? 'monthly');
    $upgradeCost = PREMIUM_PRICES[$newPlan] - $credit;
    
    sendSuccessResponse([
        'current_plan' => $current['plan'] ?? 'monthly',
        'new_plan' => $newPlan,
        'remaining_days' => round($remainingDays),
        'credit' => $credit,
        'upgrade_cost' => max(0, $upgradeCost),
        'requires_payment' => $upgradeCost > 0
    ], 'Détails de mise à niveau calculés');
}

function getPremiumUsageStats($conn, $userId) {
    $stats = [];
    
    // Messages envoyés ce mois
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM messages 
        WHERE expediteur_id = ? 
        AND MONTH(date_envoi) = MONTH(NOW()) 
        AND YEAR(date_envoi) = YEAR(NOW())
    ");
    $stmt->execute([$userId]);
    $stats['messages_sent'] = $stmt->fetchColumn();
    
    // Publications créées ce mois
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM publications 
        WHERE auteur_id = ? 
        AND MONTH(date_creation) = MONTH(NOW()) 
        AND YEAR(date_creation) = YEAR(NOW())
    ");
    $stmt->execute([$userId]);
    $stats['posts_created'] = $stmt->fetchColumn();
    
    // Candidatures envoyées ce mois
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM candidatures 
        WHERE candidat_id = ? 
        AND MONTH(date_candidature) = MONTH(NOW()) 
        AND YEAR(date_candidature) = YEAR(NOW())
    ");
    $stmt->execute([$userId]);
    $stats['applications_sent'] = $stmt->fetchColumn();
    
    return $stats;
}

function getPremiumFeatures() {
    return [
        'messaging' => [
            'unlimited_messages' => true,
            'file_attachments' => true,
            'group_messaging' => true
        ],
        'profile' => [
            'premium_badge' => true,
            'advanced_analytics' => true,
            'custom_url' => true
        ],
        'search' => [
            'advanced_filters' => true,
            'saved_searches' => true,
            'priority_in_results' => true
        ],
        'applications' => [
            'unlimited_applications' => true,
            'application_tracking' => true,
            'auto_apply' => true
        ],
        'support' => [
            'priority_support' => true,
            'phone_support' => true
        ]
    ];
}

function calculateNewExpiryDate($currentExpiry, $plan) {
    $baseDate = $currentExpiry && strtotime($currentExpiry) > time() 
        ? $currentExpiry 
        : date('Y-m-d H:i:s');
    
    switch ($plan) {
        case 'weekly':
            return date('Y-m-d H:i:s', strtotime($baseDate . ' +1 week'));
        case 'monthly':
            return date('Y-m-d H:i:s', strtotime($baseDate . ' +1 month'));
        case 'yearly':
            return date('Y-m-d H:i:s', strtotime($baseDate . ' +1 year'));
        default:
            return date('Y-m-d H:i:s', strtotime($baseDate . ' +1 month'));
    }
}

function calculateProRataCredit($remainingDays, $currentPlan) {
    $dailyRate = PREMIUM_PRICES[$currentPlan] / getPlanDays($currentPlan);
    return $remainingDays * $dailyRate;
}

function getPlanDays($plan) {
    switch ($plan) {
        case 'weekly': return 7;
        case 'monthly': return 30;
        case 'yearly': return 365;
        default: return 30;
    }
}

?>

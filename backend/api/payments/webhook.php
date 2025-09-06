<?php
/*
===============================================
JOB-ACCESS - WEBHOOK PAIEMENTS
Smart-Geeks-Innovation 2025
Traitement des notifications de paiement
===============================================
*/

require_once __DIR__ . '/../config/config.php';

// Désactiver l'affichage des erreurs pour les webhooks
ini_set('display_errors', 0);

$method = $_SERVER['REQUEST_METHOD'];
$provider = $_GET['provider'] ?? '';

if ($method !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        http_response_code(400);
        exit('Invalid JSON');
    }
    
    switch ($provider) {
        case 'orange':
            handleOrangeMoneyWebhook($data);
            break;
        case 'mtn':
            handleMTNMoMoWebhook($data);
            break;
        default:
            http_response_code(400);
            exit('Unknown provider');
    }
    
} catch (Exception $e) {
    logError("Erreur webhook paiement: " . $e->getMessage(), ['provider' => $provider]);
    http_response_code(500);
    exit('Internal error');
}

function handleOrangeMoneyWebhook($data) {
    $transactionId = $data['order_id'] ?? '';
    $status = $data['status'] ?? '';
    $amount = $data['amount'] ?? 0;
    
    if (empty($transactionId)) {
        http_response_code(400);
        exit('Missing transaction ID');
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    // Récupérer le paiement
    $stmt = $conn->prepare("SELECT * FROM paiements WHERE transaction_id = ?");
    $stmt->execute([$transactionId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        http_response_code(404);
        exit('Payment not found');
    }
    
    $db->beginTransaction();
    
    try {
        if ($status === 'SUCCESS') {
            // Paiement réussi
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET statut = 'valide', date_validation = NOW(), details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([json_encode($data), $payment['id']]);
            
            // Activer l'abonnement premium
            activatePremiumSubscription($conn, $payment['utilisateur_id'], $payment['plan_abonnement']);
            
            logActivity($payment['utilisateur_id'], 'payment_success', [
                'method' => 'orange_money',
                'amount' => $amount,
                'transaction_id' => $transactionId
            ]);
            
        } else {
            // Paiement échoué
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET statut = 'echec', details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([json_encode($data), $payment['id']]);
            
            logActivity($payment['utilisateur_id'], 'payment_failed', [
                'method' => 'orange_money',
                'reason' => $status,
                'transaction_id' => $transactionId
            ]);
        }
        
        $db->commit();
        http_response_code(200);
        echo 'OK';
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

function handleMTNMoMoWebhook($data) {
    $referenceId = $data['referenceId'] ?? '';
    $status = $data['status'] ?? '';
    $amount = $data['amount'] ?? 0;
    
    if (empty($referenceId)) {
        http_response_code(400);
        exit('Missing reference ID');
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    // Récupérer le paiement
    $stmt = $conn->prepare("SELECT * FROM paiements WHERE reference_externe = ?");
    $stmt->execute([$referenceId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        http_response_code(404);
        exit('Payment not found');
    }
    
    $db->beginTransaction();
    
    try {
        if ($status === 'SUCCESSFUL') {
            // Paiement réussi
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET statut = 'valide', date_validation = NOW(), details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([json_encode($data), $payment['id']]);
            
            // Activer l'abonnement premium
            activatePremiumSubscription($conn, $payment['utilisateur_id'], $payment['plan_abonnement']);
            
            logActivity($payment['utilisateur_id'], 'payment_success', [
                'method' => 'mtn_momo',
                'amount' => $amount,
                'reference_id' => $referenceId
            ]);
            
        } else {
            // Paiement échoué
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET statut = 'echec', details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([json_encode($data), $payment['id']]);
            
            logActivity($payment['utilisateur_id'], 'payment_failed', [
                'method' => 'mtn_momo',
                'reason' => $status,
                'reference_id' => $referenceId
            ]);
        }
        
        $db->commit();
        http_response_code(200);
        echo 'OK';
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

function activatePremiumSubscription($conn, $userId, $plan) {
    // Calculer la date d'expiration selon le plan
    $expiryDate = calculateExpiryDate($plan);
    
    // Mettre à jour l'utilisateur
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET abonnement_premium = 'actif', 
            date_debut_premium = NOW(),
            date_fin_premium = ?
        WHERE id = ?
    ");
    $stmt->execute([$expiryDate, $userId]);
    
    // Créer une notification
    $stmt = $conn->prepare("
        INSERT INTO notifications (
            utilisateur_id, type, message, date_creation
        ) VALUES (?, 'premium_activated', 'Votre abonnement premium a été activé avec succès !', NOW())
    ");
    $stmt->execute([$userId]);
}

function calculateExpiryDate($plan) {
    switch ($plan) {
        case 'weekly':
            return date('Y-m-d H:i:s', strtotime('+1 week'));
        case 'monthly':
            return date('Y-m-d H:i:s', strtotime('+1 month'));
        case 'yearly':
            return date('Y-m-d H:i:s', strtotime('+1 year'));
        default:
            return date('Y-m-d H:i:s', strtotime('+1 month'));
    }
}

?>

<?php
/*
===============================================
JOB-ACCESS - API PAIEMENT MTN MOBILE MONEY
Smart-Geeks-Innovation 2025
Intégration MTN Mobile Money pour abonnements premium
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
    $input = json_decode(file_get_contents('php://input'), true);
    
    $phone = preg_replace('/\s+/', '', $input['phone'] ?? '');
    $plan = sanitizeInput($input['plan'] ?? '');
    $amount = intval($input['amount'] ?? 0);
    
    // Validations
    if (!isValidCameroonPhone($phone)) {
        sendErrorResponse('Numéro de téléphone invalide', 400);
    }
    
    $validPlans = array_keys(PREMIUM_PRICES);
    if (!in_array($plan, $validPlans)) {
        sendErrorResponse('Plan d\'abonnement invalide', 400);
    }
    
    if ($amount !== PREMIUM_PRICES[$plan]) {
        sendErrorResponse('Montant incorrect pour ce plan', 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $db->beginTransaction();
    
    try {
        // Créer l'enregistrement de paiement
        $transactionId = 'JA_MTN_' . time() . '_' . $userId;
        
        $stmt = $conn->prepare("
            INSERT INTO paiements (
                utilisateur_id, montant, devise, methode_paiement,
                statut, transaction_id, plan_abonnement, date_creation
            ) VALUES (?, ?, 'XAF', 'mtn_momo', 'en_attente', ?, ?, NOW())
        ");
        $stmt->execute([$userId, $amount, $transactionId, $plan]);
        
        $paymentId = $conn->lastInsertId();
        
        // Initier le paiement MTN MoMo
        $paymentResult = initiateMTNMoMoPayment($phone, $amount, $transactionId);
        
        if ($paymentResult['success']) {
            // Mettre à jour avec les détails MTN
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET reference_externe = ?, details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $paymentResult['reference_id'],
                json_encode($paymentResult),
                $paymentId
            ]);
            
            $db->commit();
            
            logActivity($userId, 'payment_initiated', [
                'method' => 'mtn_momo',
                'amount' => $amount,
                'plan' => $plan
            ]);
            
            sendSuccessResponse([
                'payment_id' => $paymentId,
                'transaction_id' => $transactionId,
                'reference_id' => $paymentResult['reference_id'],
                'status' => 'initiated'
            ], 'Paiement initié. Confirmez sur votre téléphone.');
            
        } else {
            $db->rollback();
            sendErrorResponse($paymentResult['message'], 400);
        }
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    logError("Erreur paiement MTN MoMo: " . $e->getMessage());
    sendErrorResponse('Erreur lors du paiement', 500);
}

function initiateMTNMoMoPayment($phone, $amount, $transactionId) {
    try {
        // Obtenir le token d'accès
        $accessToken = getMTNAccessToken();
        if (!$accessToken) {
            return [
                'success' => false,
                'message' => 'Erreur d\'authentification MTN'
            ];
        }
        
        // Préparer les données de paiement
        $referenceId = generateUUID();
        $paymentData = [
            'amount' => $amount,
            'currency' => 'XAF',
            'externalId' => $transactionId,
            'payer' => [
                'partyIdType' => 'MSISDN',
                'partyId' => '237' . $phone
            ],
            'payerMessage' => 'Abonnement Job-Access Premium',
            'payeeNote' => 'Job-Access - ' . $transactionId
        ];
        
        // Effectuer la requête de paiement
        $apiUrl = MTN_MOMO_API_URL . '/collection/v1_0/requesttopay';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($paymentData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $accessToken,
                'X-Reference-Id: ' . $referenceId,
                'X-Target-Environment: sandbox',
                'Ocp-Apim-Subscription-Key: ' . MTN_MOMO_SUBSCRIPTION_KEY
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 202) {
            return [
                'success' => true,
                'reference_id' => $referenceId
            ];
        } else {
            $error = json_decode($response, true);
            return [
                'success' => false,
                'message' => $error['message'] ?? 'Erreur de paiement MTN'
            ];
        }
        
    } catch (Exception $e) {
        logError("Erreur API MTN MoMo: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur technique'
        ];
    }
}

function getMTNAccessToken() {
    try {
        $apiUrl = MTN_MOMO_API_URL . '/collection/token/';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Ocp-Apim-Subscription-Key: ' . MTN_MOMO_SUBSCRIPTION_KEY
            ],
            CURLOPT_USERPWD => 'sandbox_user:sandbox_password'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            return $result['access_token'] ?? null;
        }
        
        return null;
        
    } catch (Exception $e) {
        logError("Erreur token MTN: " . $e->getMessage());
        return null;
    }
}

function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

?>

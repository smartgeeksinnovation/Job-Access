<?php
/*
===============================================
JOB-ACCESS - API PAIEMENT ORANGE MONEY
Smart-Geeks-Innovation 2025
Intégration Orange Money pour abonnements premium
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
        $transactionId = 'JA_OM_' . time() . '_' . $userId;
        
        $stmt = $conn->prepare("
            INSERT INTO paiements (
                utilisateur_id, montant, devise, methode_paiement,
                statut, transaction_id, plan_abonnement, date_creation
            ) VALUES (?, ?, 'XAF', 'orange_money', 'en_attente', ?, ?, NOW())
        ");
        $stmt->execute([$userId, $amount, $transactionId, $plan]);
        
        $paymentId = $conn->lastInsertId();
        
        // Initier le paiement Orange Money
        $paymentResult = initiateOrangeMoneyPayment($phone, $amount, $transactionId);
        
        if ($paymentResult['success']) {
            // Mettre à jour avec les détails Orange Money
            $stmt = $conn->prepare("
                UPDATE paiements 
                SET reference_externe = ?, details_reponse = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $paymentResult['payment_token'],
                json_encode($paymentResult),
                $paymentId
            ]);
            
            $db->commit();
            
            logActivity($userId, 'payment_initiated', [
                'method' => 'orange_money',
                'amount' => $amount,
                'plan' => $plan
            ]);
            
            sendSuccessResponse([
                'payment_id' => $paymentId,
                'transaction_id' => $transactionId,
                'payment_token' => $paymentResult['payment_token'],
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
    logError("Erreur paiement Orange Money: " . $e->getMessage());
    sendErrorResponse('Erreur lors du paiement', 500);
}

function initiateOrangeMoneyPayment($phone, $amount, $transactionId) {
    try {
        // Configuration Orange Money API
        $apiUrl = ORANGE_MONEY_API_URL . '/webpayment';
        $merchantKey = ORANGE_MONEY_MERCHANT_KEY;
        
        // Préparer les données de paiement
        $paymentData = [
            'merchant_key' => $merchantKey,
            'currency' => 'XAF',
            'order_id' => $transactionId,
            'amount' => $amount,
            'return_url' => APP_URL . '/api/payments/orange-money-callback.php',
            'cancel_url' => APP_URL . '/dashboard.html?payment=cancelled',
            'notif_url' => APP_URL . '/api/payments/orange-money-webhook.php',
            'lang' => 'fr',
            'reference' => 'Job-Access Premium - ' . $transactionId
        ];
        
        // Calculer la signature
        $signature = generateOrangeMoneySignature($paymentData);
        $paymentData['signature'] = $signature;
        
        // Effectuer la requête
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($paymentData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json'
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            return [
                'success' => false,
                'message' => 'Erreur de communication avec Orange Money'
            ];
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['payment_token'])) {
            return [
                'success' => true,
                'payment_token' => $result['payment_token'],
                'payment_url' => $result['payment_url'] ?? null
            ];
        } else {
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Erreur inconnue'
            ];
        }
        
    } catch (Exception $e) {
        logError("Erreur API Orange Money: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur technique'
        ];
    }
}

function generateOrangeMoneySignature($data) {
    // Trier les paramètres par clé
    ksort($data);
    
    // Créer la chaîne à signer
    $signString = '';
    foreach ($data as $key => $value) {
        if ($key !== 'signature') {
            $signString .= $key . '=' . $value . '&';
        }
    }
    $signString = rtrim($signString, '&');
    
    // Générer la signature SHA256
    return hash('sha256', $signString . ORANGE_MONEY_MERCHANT_KEY);
}

?>

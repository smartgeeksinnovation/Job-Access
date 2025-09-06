# Configuration des APIs de Paiement en Production

## 🔧 Orange Money API - Configuration Production

### 1. Inscription Partenaire Orange Money

**Étapes d'inscription :**
1. Visitez le portail développeur Orange : https://developer.orange.com/
2. Créez un compte développeur
3. Demandez l'accès à l'API Orange Money Cameroun
4. Soumettez votre dossier d'entreprise avec :
   - Registre de commerce
   - Statuts de l'entreprise
   - Pièce d'identité du représentant légal
   - Description détaillée du projet

### 2. Obtention des Clés API

Une fois approuvé, vous recevrez :
- **Merchant Key** : Clé unique pour votre commerce
- **API URL Production** : `https://api.orange.com/orange-money-webpay/cm/v1`
- **Certificats SSL** pour la sécurisation

### 3. Configuration dans l'Application

Modifiez le fichier `api/config/constants.php` :

```php
// URLs des APIs de paiement - PRODUCTION
define('ORANGE_MONEY_API_URL', 'https://api.orange.com/orange-money-webpay/cm/v1');

// Clés API PRODUCTION - À SÉCURISER
define('ORANGE_MONEY_MERCHANT_KEY', 'VOTRE_CLE_MERCHANT_PRODUCTION');
```

### 4. Variables d'Environnement Sécurisées

Créez un fichier `.env` à la racine :
```env
ORANGE_MONEY_MERCHANT_KEY=votre_cle_production_orange
ORANGE_MONEY_API_URL=https://api.orange.com/orange-money-webpay/cm/v1
```

Modifiez `constants.php` pour utiliser les variables d'environnement :
```php
define('ORANGE_MONEY_MERCHANT_KEY', $_ENV['ORANGE_MONEY_MERCHANT_KEY'] ?? 'sandbox_key');
```

---

## 📱 MTN Mobile Money API - Configuration Production

### 1. Inscription MTN MoMo Developer

**Processus d'inscription :**
1. Accédez à : https://momodeveloper.mtn.com/
2. Créez un compte développeur
3. Demandez l'accès aux APIs Collection (paiements entrants)
4. Fournissez les documents requis :
   - Licence d'exploitation
   - Certificat d'incorporation
   - Lettre de motivation du projet

### 2. Obtention des Credentials

Vous recevrez :
- **Subscription Key** : Clé d'abonnement API
- **User ID** et **API Key** pour l'authentification
- **Target Environment** : `mtnCameroon` (production)

### 3. Configuration Production

Mise à jour de `constants.php` :
```php
// MTN MoMo Production
define('MTN_MOMO_API_URL', 'https://proxy.momoapi.mtn.com');
define('MTN_MOMO_SUBSCRIPTION_KEY', 'VOTRE_SUBSCRIPTION_KEY_PRODUCTION');
define('MTN_MOMO_USER_ID', 'VOTRE_USER_ID_PRODUCTION');
define('MTN_MOMO_API_KEY', 'VOTRE_API_KEY_PRODUCTION');
```

### 4. Modification du Code MTN

Mise à jour de `api/payments/mtn-momo.php` :
```php
// Remplacer dans la fonction getMTNAccessToken()
'X-Target-Environment: mtnCameroon', // Production
'Ocp-Apim-Subscription-Key: ' . MTN_MOMO_SUBSCRIPTION_KEY

// Authentification production
CURLOPT_USERPWD => MTN_MOMO_USER_ID . ':' . MTN_MOMO_API_KEY
```

---

## 🔐 Sécurisation des Clés API

### 1. Fichier .env (Recommandé)

```bash
# Créer le fichier .env
touch .env

# Ajouter les clés
echo "ORANGE_MONEY_MERCHANT_KEY=votre_cle_orange" >> .env
echo "MTN_MOMO_SUBSCRIPTION_KEY=votre_cle_mtn" >> .env
echo "MTN_MOMO_USER_ID=votre_user_id" >> .env
echo "MTN_MOMO_API_KEY=votre_api_key" >> .env
```

### 2. Chargement des Variables

Ajoutez au début de `config.php` :
```php
// Charger les variables d'environnement
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}
```

### 3. Protection du Fichier .env

Ajoutez à `.gitignore` :
```
.env
api/config/production.php
```

---

## 🧪 Tests en Production

### 1. Tests Orange Money

```php
// Script de test Orange Money
$testData = [
    'phone' => '237XXXXXXXXX',
    'amount' => 500, // 500 FCFA
    'plan' => 'weekly'
];

// Tester l'initiation de paiement
$result = initiateOrangeMoneyPayment($testData['phone'], $testData['amount'], 'TEST_' . time());
```

### 2. Tests MTN MoMo

```php
// Script de test MTN MoMo
$testData = [
    'phone' => '237XXXXXXXXX',
    'amount' => 2000, // 2000 FCFA
    'plan' => 'monthly'
];

// Tester l'authentification
$token = getMTNAccessToken();
if ($token) {
    echo "Authentification MTN réussie";
}
```

### 3. Tests Webhooks

Utilisez des outils comme ngrok pour tester les webhooks en local :
```bash
# Installer ngrok
npm install -g ngrok

# Exposer le serveur local
ngrok http 80

# URL webhook : https://XXXXX.ngrok.io/Job-Access/api/payments/webhook.php
```

---

## ⚠️ Points Importants

### Sécurité
- ✅ Ne jamais commiter les clés API dans le code
- ✅ Utiliser HTTPS obligatoirement en production
- ✅ Valider toutes les signatures de webhook
- ✅ Implémenter un rate limiting sur les APIs

### Monitoring
- ✅ Logger tous les paiements et erreurs
- ✅ Surveiller les taux de succès des paiements
- ✅ Alertes en cas d'échec répétés
- ✅ Backup régulier des données de paiement

### Conformité
- ✅ Respecter les conditions d'utilisation Orange/MTN
- ✅ Implémenter la gestion des remboursements
- ✅ Tenir des registres comptables conformes
- ✅ Déclarer les revenus selon la réglementation camerounaise

---

## 📞 Support Technique

**Orange Money :**
- Email : api-support@orange.cm
- Téléphone : +237 XXX XXX XXX
- Documentation : https://developer.orange.com/docs

**MTN Mobile Money :**
- Email : api.support@mtn.cm
- Portail : https://momodeveloper.mtn.com/support
- Documentation : https://momodeveloper.mtn.com/docs

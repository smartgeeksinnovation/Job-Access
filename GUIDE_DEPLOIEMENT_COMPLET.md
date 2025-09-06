# 🚀 GUIDE DE DÉPLOIEMENT COMPLET - JOB-ACCESS

## 📋 PRÉREQUIS OBLIGATOIRES

### 1. **XAMPP Installation**
- ✅ **Apache** : Port 80 (ou 8080)
- ✅ **MySQL** : Port 3306
- ✅ **PHP** : Version 7.4+ recommandée

### 2. **Extensions PHP Requises**
```ini
extension=pdo_mysql
extension=mysqli
extension=openssl
extension=curl
extension=gd
extension=mbstring
extension=json
```

## 🗄️ CONFIGURATION BASE DE DONNÉES

### 1. **Créer la Base de Données**
```sql
CREATE DATABASE job_access CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. **Exécuter le Script de Structure**
```bash
# Via phpMyAdmin ou ligne de commande
mysql -u root -p job_access < database/job_access.sql
```

### 3. **Vérifier les Tables Créées**
- ✅ `users` - Utilisateurs
- ✅ `profiles` - Profils utilisateurs  
- ✅ `jobs` - Offres d'emploi
- ✅ `applications` - Candidatures
- ✅ `messages` - Messagerie
- ✅ `notifications` - Notifications
- ✅ `subscriptions` - Abonnements premium

## ⚙️ CONFIGURATION BACKEND

### 1. **Configuration Database** (`backend/api/config/database.php`)
```php
private $host = 'localhost';
private $db_name = 'job_access';
private $username = 'root';
private $password = ''; // Votre mot de passe MySQL
```

### 2. **Configuration Email** (`backend/api/config/config.php`)
```php
// Configuration SMTP (Gmail recommandé)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'votre-email@gmail.com');
define('SMTP_PASSWORD', 'votre-mot-de-passe-app');
define('SMTP_FROM_EMAIL', 'noreply@job-access.cm');
```

### 3. **Créer Dossiers Requis**
```bash
mkdir uploads/avatars
mkdir uploads/documents  
mkdir uploads/posts
mkdir logs
chmod 755 uploads/ -R
chmod 755 logs/ -R
```

## 🔐 CONFIGURATION SÉCURITÉ

### 1. **Clés Secrètes** (`backend/api/config/config.php`)
```php
// Générer des clés uniques en production
define('JWT_SECRET', 'votre-cle-secrete-unique-32-caracteres');
define('CSRF_TOKEN_EXPIRY', 3600);
```

### 2. **Permissions Fichiers**
```bash
# Sécuriser les fichiers sensibles
chmod 600 backend/api/config/*.php
chmod 755 frontend/ -R
```

## 💳 CONFIGURATION PAIEMENTS (OPTIONNEL)

### 1. **Orange Money** (`backend/api/config/constants.php`)
```php
define('ORANGE_MONEY_MERCHANT_KEY', 'votre-cle-orange-money');
define('ORANGE_MONEY_API_URL', 'https://api.orange.com/orange-money-webpay/cm/v1');
```

### 2. **MTN Mobile Money**
```php
define('MTN_MOMO_SUBSCRIPTION_KEY', 'votre-cle-mtn-momo');
define('MTN_MOMO_API_URL', 'https://sandbox.momodeveloper.mtn.com');
```

## 🌐 DÉMARRAGE LOCAL

### 1. **Démarrer XAMPP**
```bash
# Démarrer Apache et MySQL
sudo /opt/lampp/lampp start
# Ou via interface XAMPP Control Panel
```

### 2. **Vérifier l'Installation**
- 🌐 **Frontend** : http://localhost/Job-Access/frontend/
- 🔗 **API Test** : http://localhost/Job-Access/backend/api/config/database.php
- 📊 **phpMyAdmin** : http://localhost/phpmyadmin

### 3. **URLs Principales**
```
📱 Inscription : http://localhost/Job-Access/frontend/register.html
🔐 Connexion   : http://localhost/Job-Access/frontend/login.html  
🏠 Accueil     : http://localhost/Job-Access/frontend/index.html
👤 Profil      : http://localhost/Job-Access/frontend/profile.html
📋 Dashboard   : http://localhost/Job-Access/frontend/dashboard.html
```

## 🧪 TESTS FONCTIONNELS

### 1. **Test Inscription**
```javascript
// Données de test
{
  "accountType": "job_seeker",
  "firstName": "Test",
  "lastName": "User", 
  "email": "test@job-access.cm",
  "phone": "690123456",
  "password": "TestPass123",
  "confirmPassword": "TestPass123",
  "terms": true
}
```

### 2. **Test Connexion**
```javascript
// Après inscription
{
  "email": "test@job-access.cm",
  "password": "TestPass123"
}
```

### 3. **Vérification APIs**
- ✅ POST `/backend/api/auth/register.php`
- ✅ POST `/backend/api/auth/login.php`
- ✅ POST `/backend/api/auth/logout.php`
- ✅ GET `/backend/api/dashboard/stats.php`

## 🚨 DÉPANNAGE COURANT

### **Erreur : "Table 'users' doesn't exist"**
```bash
# Exécuter le script de création
php create_users_table.php
# Ou réimporter database/job_access.sql
```

### **Erreur : "Access denied for user 'root'"**
```php
// Vérifier dans database.php
private $password = 'votre-mot-de-passe-mysql';
```

### **Erreur CORS / API non accessible**
```php
// Vérifier dans config.php
header('Access-Control-Allow-Origin: http://localhost');
```

### **Uploads ne fonctionnent pas**
```bash
chmod 755 uploads/ -R
chown www-data:www-data uploads/ -R  # Linux
```

## 📝 LOGS ET MONITORING

### **Fichiers de Logs**
- 📄 `logs/php_errors.log` - Erreurs PHP
- 📄 `logs/app_errors.log` - Erreurs application
- 📄 `logs/user_activities.log` - Activités utilisateurs

### **Monitoring Base de Données**
```sql
-- Vérifier les utilisateurs créés
SELECT id, email, account_type, status, created_at FROM users;

-- Vérifier les logs d'activité
SELECT * FROM user_activities ORDER BY created_at DESC LIMIT 10;
```

## ✅ CHECKLIST FINAL

- [ ] XAMPP démarré (Apache + MySQL)
- [ ] Base de données `job_access` créée
- [ ] Tables importées depuis `database/job_access.sql`
- [ ] Configuration `database.php` mise à jour
- [ ] Dossiers `uploads/` et `logs/` créés avec permissions
- [ ] Test inscription fonctionnel
- [ ] Test connexion fonctionnel
- [ ] APIs accessibles sans erreurs CORS
- [ ] Interface frontend responsive

## 🎯 PROCHAINES ÉTAPES

1. **Développement** : Ajouter nouvelles fonctionnalités
2. **Production** : Configurer HTTPS, domaine, email SMTP
3. **Paiements** : Intégrer Orange Money / MTN MoMo
4. **Monitoring** : Mettre en place logs avancés
5. **Sécurité** : Audit sécurité complet

---
**Smart-Geeks-Innovation 2025** | Job-Access v1.0.0

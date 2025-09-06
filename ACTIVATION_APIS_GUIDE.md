# 🔧 GUIDE COMPLET - ACTIVATION DES APIs JOB-ACCESS

## 🔴 **ÉTAPES OBLIGATOIRES (Dans l'ordre)**

### **1. Vérifier XAMPP**
```bash
✅ Apache: Started (Port 80 ou 8080)
✅ MySQL: Started (Port 3306)
```

### **2. Tester la Configuration**
**Ouvrir:** http://localhost:8080/backend/api/test_api.php
- Vérification connexion DB
- Test extensions PHP
- Test permissions dossiers
- Test API inscription

### **3. Corriger le Chemin API Frontend**
**Fichier:** `frontend/assets/js/auth.js`
```javascript
// LIGNE 326 - Changer le chemin API
const response = await this.makeRequest('/backend/api/auth/register.php', allData);
// EN:
const response = await this.makeRequest('http://localhost:8080/backend/api/auth/register.php', allData);
```

### **4. Activer les Logs d'Erreurs**
**Fichier:** `C:\xampp\php\php.ini`
```ini
log_errors = On
error_log = C:\xampp\htdocs\Job-Access\logs\php_errors.log
display_errors = On (pour développement)
```

### **5. Créer Dossiers Manquants**
```bash
mkdir C:\xampp\htdocs\Job-Access\logs
mkdir C:\xampp\htdocs\Job-Access\uploads\avatars
mkdir C:\xampp\htdocs\Job-Access\uploads\documents
mkdir C:\xampp\htdocs\Job-Access\uploads\posts
```

## 🟡 **PROCÉDURES DE TEST**

### **Test 1: API Directe**
```bash
# Via navigateur
http://localhost:8080/backend/api/test_api.php
```

### **Test 2: Inscription Frontend**
```bash
# Données de test
Prénom: Jean
Nom: Dupont  
Email: jean.dupont@test.cm
Téléphone: 690123457
Mot de passe: TestPass123
Type: job_seeker
```

### **Test 3: Vérification Base de Données**
```sql
-- Dans phpMyAdmin
SELECT * FROM users ORDER BY created_at DESC LIMIT 5;
```

## 🔧 **CORRECTIONS APPLIQUÉES**

### **✅ Headers CORS Ajoutés**
- `Access-Control-Allow-Origin: *`
- `Access-Control-Allow-Methods: POST, OPTIONS`
- `Access-Control-Allow-Headers: Content-Type`

### **✅ CSRF Désactivé Temporairement**
- Pour faciliter les tests initiaux
- À réactiver en production

### **✅ Gestion Erreurs JSON**
- Réponses structurées
- Messages d'erreur clairs

## 🚨 **DÉPANNAGE COURANT**

### **Erreur: "CORS policy"**
```php
// Ajouter en haut de chaque API
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
```

### **Erreur: "Table doesn't exist"**
```sql
-- Vérifier les tables
USE job_access;
SHOW TABLES;
-- Doit afficher: users, jobs, applications, messages, notifications, subscriptions, user_activities
```

### **Erreur: "Cannot connect to database"**
```php
// Vérifier dans backend/api/config/database.php
private $host = 'localhost';
private $db_name = 'job_access';
private $username = 'root';
private $password = ''; // Votre mot de passe MySQL
```

### **Erreur: "Permission denied"**
```bash
# Windows
icacls "C:\xampp\htdocs\Job-Access\uploads" /grant Everyone:F
icacls "C:\xampp\htdocs\Job-Access\logs" /grant Everyone:F
```

## 📋 **CHECKLIST FINAL**

- [ ] XAMPP démarré (Apache + MySQL)
- [ ] Base `job_access` avec 7 tables
- [ ] Test API: http://localhost:8080/backend/api/test_api.php
- [ ] Dossiers `uploads/` et `logs/` créés
- [ ] Headers CORS configurés
- [ ] Chemin API corrigé dans `auth.js`
- [ ] Test inscription frontend réussi
- [ ] Utilisateur créé visible dans phpMyAdmin

## 🎯 **URLs DE TEST**

### **APIs Backend**
- 🧪 **Test général**: http://localhost:8080/backend/api/test_api.php
- 📝 **Inscription**: http://localhost:8080/backend/api/auth/register.php
- 🔐 **Connexion**: http://localhost:8080/backend/api/auth/login.php

### **Frontend**
- 📱 **Inscription**: http://localhost:8080/frontend/register.html
- 🔑 **Connexion**: http://localhost:8080/frontend/login.html
- 🏠 **Accueil**: http://localhost:8080/frontend/index.html

## 🔄 **ORDRE D'EXÉCUTION**

1. **Démarrer XAMPP**
2. **Tester:** http://localhost:8080/backend/api/test_api.php
3. **Corriger** les erreurs affichées
4. **Tester inscription** via frontend
5. **Vérifier** dans phpMyAdmin que l'utilisateur est créé

---
**Smart-Geeks-Innovation 2025** | Job-Access APIs v1.0.0

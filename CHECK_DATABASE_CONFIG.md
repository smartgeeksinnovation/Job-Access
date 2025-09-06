# 🔧 VÉRIFICATION CONFIGURATION BASE DE DONNÉES

## ✅ **CONFIGURATION ACTUELLE**

### **Fichier Principal: `backend/api/config/database.php`**
```php
private $host = 'localhost';
private $db_name = 'job_access';
private $username = 'root';
private $password = '';  // ← VIDE par défaut XAMPP
```

## 🔍 **VÉRIFIEZ VOS PARAMÈTRES MYSQL**

### **Configuration XAMPP Standard:**
- **Host:** `localhost` ✅
- **Port:** `3306` (par défaut)
- **Username:** `root` ✅
- **Password:** `` (vide) ✅
- **Database:** `job_access` ✅

### **Si Vous Avez Modifié MySQL:**

#### **1. Mot de Passe Root Défini**
```php
// Dans database.php ligne 14
private $password = 'VOTRE_MOT_DE_PASSE';
```

#### **2. Port Personnalisé**
```php
// Dans database.php ligne 11
private $host = 'localhost:3307'; // ou votre port
```

#### **3. Utilisateur Différent**
```php
// Dans database.php lignes 13-14
private $username = 'votre_user';
private $password = 'votre_password';
```

## 🧪 **TEST DE CONNEXION**

### **Méthode 1: Script de Test**
```
http://localhost:8080/backend/api/test_api.php
```
→ Affiche le statut de connexion DB

### **Méthode 2: phpMyAdmin**
```
http://localhost/phpmyadmin
```
→ Utilisez les MÊMES identifiants que dans `database.php`

### **Méthode 3: Ligne de Commande**
```cmd
cd C:\xampp\mysql\bin
mysql -u root -p
# Entrez votre mot de passe (ou vide si aucun)
USE job_access;
SHOW TABLES;
```

## 🚨 **ERREURS COURANTES**

### **"Access denied for user 'root'"**
```php
// Vérifiez le mot de passe dans database.php
private $password = ''; // Doit correspondre à MySQL
```

### **"Unknown database 'job_access'"**
```sql
-- Créer la base si manquante
CREATE DATABASE job_access;
```

### **"Can't connect to MySQL server"**
- ✅ MySQL démarré dans XAMPP ?
- ✅ Port 3306 libre ?
- ✅ Firewall bloqué ?

## 📋 **CHECKLIST CONFIGURATION**

- [ ] MySQL démarré dans XAMPP
- [ ] Base `job_access` existe
- [ ] Identifiants corrects dans `database.php`
- [ ] Test connexion réussi
- [ ] Tables créées (7 tables minimum)

## 🔄 **MODIFICATION RAPIDE**

### **Si Mot de Passe MySQL Requis:**
```php
// Éditez: backend/api/config/database.php ligne 14
private $password = 'VOTRE_MOT_DE_PASSE_MYSQL';
```

### **Si Port Différent:**
```php
// Éditez: backend/api/config/database.php ligne 11
private $host = 'localhost:VOTRE_PORT';
```

**La configuration par défaut fonctionne avec XAMPP standard !**

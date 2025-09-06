# 📊 DATABASE - JOB-ACCESS

## 📁 **STRUCTURE UNIFIÉE**

Ce dossier contient **TOUS** les fichiers de base de données du projet Job-Access.

### **Fichiers Disponibles:**

#### **1. job_access.sql**
- **Description:** Schema complet de la base de données
- **Contenu:** Toutes les tables, index, contraintes
- **Usage:** Import initial de la base

#### **2. create_tables.sql** 
- **Description:** Script de création des tables
- **Contenu:** Commandes CREATE TABLE individuelles
- **Usage:** Création manuelle ou réparation

## 🚀 **UTILISATION**

### **Import Complet**
```sql
-- Via phpMyAdmin ou ligne de commande
mysql -u root -p job_access < database/job_access.sql
```

### **Création Manuelle**
```sql
-- Exécuter dans phpMyAdmin
source database/create_tables.sql
```

## 📋 **TABLES INCLUSES**

1. **users** - Utilisateurs (demandeurs/employeurs)
2. **jobs** - Offres d'emploi
3. **applications** - Candidatures
4. **messages** - Messagerie interne
5. **notifications** - Système de notifications
6. **subscriptions** - Abonnements premium
7. **user_activities** - Logs d'activité

## ⚙️ **CONFIGURATION**

### **Connexion Backend**
```php
// backend/api/config/database.php
private $db_name = 'job_access';
```

### **Import Automatique**
```
http://localhost:8080/database_setup.php
```

---
**Smart-Geeks-Innovation 2025** | Job-Access Database v1.0.0

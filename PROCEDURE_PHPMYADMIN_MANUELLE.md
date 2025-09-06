# 🔧 PROCÉDURE MANUELLE - CONFIGURATION PHPMYADMIN

## 🎯 **MÉTHODE 1: Script Automatique (Recommandé)**

### **Étape 1: Exécuter le Script**
```
http://localhost:8080/setup_phpmyadmin.php
```
- Le script créera automatiquement la base `phpmyadmin`
- Créera toutes les 18 tables nécessaires
- Affichera le statut de chaque étape

---

## 🛠️ **MÉTHODE 2: Configuration Manuelle**

### **Étape 1: Créer la Base**
**Dans phpMyAdmin:**
```sql
CREATE DATABASE phpmyadmin CHARACTER SET utf8 COLLATE utf8_bin;
```

### **Étape 2: Importer le Fichier SQL**
**Option A - Via phpMyAdmin:**
1. Sélectionner base `phpmyadmin`
2. Onglet "Importer"
3. Fichier: `C:\xampp\phpMyAdmin\sql\create_tables.sql`
4. Cliquer "Exécuter"

**Option B - Via Ligne de Commande:**
```cmd
cd C:\xampp\mysql\bin
mysql -u root -p phpmyadmin < C:\xampp\phpMyAdmin\sql\create_tables.sql
```

### **Étape 3: Configurer config.inc.php**
**Fichier:** `C:\xampp\phpMyAdmin\config.inc.php`

**Ajouter ces lignes:**
```php
/* Configuration pmadb */
$cfg['Servers'][$i]['pmadb'] = 'phpmyadmin';
$cfg['Servers'][$i]['bookmarktable'] = 'pma__bookmark';
$cfg['Servers'][$i]['relation'] = 'pma__relation';
$cfg['Servers'][$i]['table_info'] = 'pma__table_info';
$cfg['Servers'][$i]['table_coords'] = 'pma__table_coords';
$cfg['Servers'][$i]['pdf_pages'] = 'pma__pdf_pages';
$cfg['Servers'][$i]['column_info'] = 'pma__column_info';
$cfg['Servers'][$i]['history'] = 'pma__history';
$cfg['Servers'][$i]['recent'] = 'pma__recent';
$cfg['Servers'][$i]['favorite'] = 'pma__favorite';
$cfg['Servers'][$i]['table_uiprefs'] = 'pma__table_uiprefs';
$cfg['Servers'][$i]['tracking'] = 'pma__tracking';
$cfg['Servers'][$i]['userconfig'] = 'pma__userconfig';
$cfg['Servers'][$i]['users'] = 'pma__users';
$cfg['Servers'][$i]['usergroups'] = 'pma__usergroups';
$cfg['Servers'][$i]['navigationhiding'] = 'pma__navigationhiding';
$cfg['Servers'][$i]['savedsearches'] = 'pma__savedsearches';
$cfg['Servers'][$i]['central_columns'] = 'pma__central_columns';
$cfg['Servers'][$i]['designer_settings'] = 'pma__designer_settings';
$cfg['Servers'][$i]['export_templates'] = 'pma__export_templates';
```

---

## 🔍 **MÉTHODE 3: Vérification Manuelle**

### **Tables à Créer (18 au total):**
```sql
-- Dans la base phpmyadmin
pma__bookmark
pma__relation  
pma__table_info
pma__table_coords
pma__pdf_pages
pma__column_info
pma__history
pma__recent
pma__favorite
pma__table_uiprefs
pma__tracking
pma__userconfig
pma__users
pma__usergroups
pma__navigationhiding
pma__savedsearches
pma__central_columns
pma__designer_settings
pma__export_templates
```

### **Commandes SQL Individuelles:**
```sql
USE phpmyadmin;

CREATE TABLE pma__bookmark (
    id int(10) unsigned NOT NULL AUTO_INCREMENT,
    dbase varchar(255) NOT NULL DEFAULT '',
    user varchar(255) NOT NULL DEFAULT '',
    label varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
    query text NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

-- Répéter pour les 17 autres tables...
```

---

## ✅ **VÉRIFICATION FINALE**

### **Après Configuration:**
1. **Redémarrer Apache** dans XAMPP
2. **Actualiser phpMyAdmin** (F5)
3. **Vérifier:** Page d'accueil phpMyAdmin
   - ✅ "Configuration of pmadb... OK"
   - ✅ "General relation features: Enabled"

### **Test Fonctionnalités:**
- Signets SQL ✅
- Historique des requêtes ✅
- Tables favorites ✅
- Designer de relations ✅

---

## 🚨 **SI PROBLÈMES PERSISTENT**

### **Erreur "Access Denied"**
```sql
-- Créer utilisateur pma
CREATE USER 'pma'@'localhost' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON phpmyadmin.* TO 'pma'@'localhost';
FLUSH PRIVILEGES;
```

### **Erreur "Table doesn't exist"**
```sql
-- Vérifier les tables
USE phpmyadmin;
SHOW TABLES;
-- Doit afficher 18 tables pma__*
```

### **Redémarrage Complet**
1. Arrêter Apache + MySQL dans XAMPP
2. Attendre 10 secondes
3. Redémarrer Apache + MySQL
4. Tester phpMyAdmin

---

## 📋 **ORDRE RECOMMANDÉ**

1. ✅ **Script automatique** → http://localhost:8080/setup_phpmyadmin.php
2. ⏳ **Redémarrer Apache** dans XAMPP
3. ⏳ **Tester phpMyAdmin** → Erreurs disparues
4. ⏳ **Continuer tests Job-Access** → APIs fonctionnelles

**Le script automatique est la méthode la plus simple et fiable !**

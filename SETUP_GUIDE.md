# 🔧 Guide de Configuration XAMPP pour Job-Access

## Problème de Connexion Base de Données

Si vous rencontrez une erreur de connexion à la base de données, voici les étapes pour résoudre le problème :

## ✅ **Étape 1: Vérifier XAMPP**

1. **Ouvrir XAMPP Control Panel**
   - Lancez XAMPP depuis le menu Démarrer ou le bureau
   - Assurez-vous d'exécuter en tant qu'administrateur si nécessaire

2. **Démarrer les Services**
   - ✅ Apache - Cliquez sur "Start"
   - ✅ MySQL  - Cliquez sur "Start"
   - Les boutons doivent devenir verts avec "Stop"

3. **Vérifier les Ports**
   - Apache: Port 80 (ou 8080)
   - MySQL: Port 3306

## ✅ **Étape 2: Créer la Base de Données**

### Option A: Via phpMyAdmin (Recommandé)
1. Ouvrez http://localhost/phpmyadmin
2. Cliquez sur "Nouvelle base de données"
3. Nom: `job_access`
4. Interclassement: `utf8mb4_unicode_ci`
5. Cliquez "Créer"

### Option B: Via Script Automatique
1. Accédez à http://localhost:8080/database_setup.php
2. Le script créera automatiquement la base de données

## ✅ **Étape 3: Importer le Schéma**

### Via phpMyAdmin:
1. Sélectionnez la base `job_access`
2. Onglet "Importer"
3. Choisir le fichier: `backend/database/job_access.sql`
4. Cliquez "Exécuter"

### Via Script:
Le script `database_setup.php` tentera l'import automatique.

## ✅ **Étape 4: Vérifier la Configuration**

Fichier: `backend/api/config/database.php`
```php
private $host = 'localhost';
private $db_name = 'job_access';
private $username = 'root';
private $password = '';  // Vide par défaut dans XAMPP
```

## 🔍 **Diagnostic des Erreurs**

### Erreur: "Connection refused"
- **Cause**: MySQL n'est pas démarré
- **Solution**: Démarrer MySQL dans XAMPP Control Panel

### Erreur: "Access denied"
- **Cause**: Mauvais identifiants
- **Solution**: Utiliser 'root' sans mot de passe (défaut XAMPP)

### Erreur: "Unknown database"
- **Cause**: Base de données 'job_access' n'existe pas
- **Solution**: Créer la base via phpMyAdmin ou script

### Erreur: "Table doesn't exist"
- **Cause**: Tables non importées
- **Solution**: Importer le fichier SQL

## 🚀 **Test Final**

1. Accédez à: http://localhost:8080/database_setup.php
2. Vérifiez que tous les tests passent ✅
3. Accédez à: http://localhost:8080/test_structure.php
4. Confirmez que la connexion DB fonctionne

## 📞 **Support**

Si le problème persiste:
1. Vérifiez les logs XAMPP dans `xampp/apache/logs/`
2. Vérifiez les logs MySQL dans `xampp/mysql/data/`
3. Redémarrez complètement XAMPP
4. Vérifiez qu'aucun autre service n'utilise les ports 80 et 3306

## ⚡ **Configuration Rapide**

```bash
# 1. Démarrer XAMPP
# 2. Créer DB via phpMyAdmin ou script
# 3. Tester avec:
http://localhost:8080/database_setup.php
```

La configuration par défaut de XAMPP utilise:
- **Host**: localhost
- **User**: root  
- **Password**: (vide)
- **Port**: 3306

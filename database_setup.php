<?php
/*
Script de diagnostic et configuration de la base de données XAMPP
*/

echo "<h1>🔧 Configuration Base de Données Job-Access</h1>";

// Test 1: Vérifier si MySQL est démarré
echo "<h2>1. État des services XAMPP</h2>";
$mysqlRunning = false;

// Vérifier si le port MySQL (3306) est ouvert
$connection = @fsockopen('localhost', 3306, $errno, $errstr, 5);
if ($connection) {
    echo "✅ MySQL est démarré sur le port 3306<br>";
    fclose($connection);
    $mysqlRunning = true;
} else {
    echo "❌ MySQL n'est pas démarré. Erreur: $errstr ($errno)<br>";
    echo "<p><strong>Action requise:</strong> Démarrez MySQL dans XAMPP Control Panel</p>";
}

if ($mysqlRunning) {
    // Test 2: Tentative de connexion basique
    echo "<h2>2. Test de connexion MySQL</h2>";
    try {
        $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '');
        echo "✅ Connexion MySQL réussie avec l'utilisateur 'root'<br>";
        
        // Test 3: Vérifier si la base de données existe
        echo "<h2>3. Vérification base de données 'job_access'</h2>";
        $stmt = $pdo->query("SHOW DATABASES LIKE 'job_access'");
        $dbExists = $stmt->rowCount() > 0;
        
        if ($dbExists) {
            echo "✅ Base de données 'job_access' existe<br>";
        } else {
            echo "❌ Base de données 'job_access' n'existe pas<br>";
            echo "<p><strong>Création automatique...</strong></p>";
            
            // Créer la base de données
            $pdo->exec("CREATE DATABASE job_access CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "✅ Base de données 'job_access' créée avec succès<br>";
        }
        
        // Test 4: Se connecter à la base job_access
        echo "<h2>4. Test connexion à job_access</h2>";
        $pdo = new PDO('mysql:host=localhost;dbname=job_access;charset=utf8mb4', 'root', '');
        echo "✅ Connexion à la base 'job_access' réussie<br>";
        
        // Test 5: Vérifier les tables
        echo "<h2>5. Vérification des tables</h2>";
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($tables)) {
            echo "❌ Aucune table trouvée. Import du schéma requis<br>";
            echo "<p><strong>Action requise:</strong> Importer le fichier backend/database/job_access.sql</p>";
            
            // Tentative d'import automatique
            $sqlFile = 'backend/database/job_access.sql';
            if (file_exists($sqlFile)) {
                echo "<p>Tentative d'import automatique...</p>";
                $sql = file_get_contents($sqlFile);
                
                // Diviser les requêtes
                $queries = explode(';', $sql);
                $successCount = 0;
                
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        try {
                            $pdo->exec($query);
                            $successCount++;
                        } catch (PDOException $e) {
                            // Ignorer les erreurs mineures
                            if (strpos($e->getMessage(), 'already exists') === false) {
                                echo "⚠️ Erreur requête: " . substr($query, 0, 50) . "...<br>";
                            }
                        }
                    }
                }
                
                echo "✅ $successCount requêtes exécutées<br>";
                
                // Revérifier les tables
                $stmt = $pdo->query("SHOW TABLES");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
        }
        
        if (!empty($tables)) {
            echo "✅ Tables trouvées: " . implode(', ', $tables) . "<br>";
            echo "<p><strong>Nombre de tables:</strong> " . count($tables) . "</p>";
        }
        
        // Test 6: Test de la classe Database
        echo "<h2>6. Test classe Database</h2>";
        require_once 'backend/api/config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            echo "✅ Classe Database fonctionne correctement<br>";
            
            // Test d'une requête simple
            $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
            $result = $stmt->fetch();
            echo "✅ Test requête réussie. Utilisateurs: " . $result['count'] . "<br>";
        } else {
            echo "❌ Erreur avec la classe Database<br>";
        }
        
    } catch (PDOException $e) {
        echo "❌ Erreur PDO: " . $e->getMessage() . "<br>";
        
        // Diagnostics spécifiques
        if (strpos($e->getMessage(), 'Access denied') !== false) {
            echo "<p><strong>Problème:</strong> Accès refusé. Vérifiez les identifiants MySQL.</p>";
            echo "<p><strong>Solution:</strong> Dans XAMPP, l'utilisateur par défaut est 'root' sans mot de passe.</p>";
        } elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
            echo "<p><strong>Problème:</strong> Connexion refusée. MySQL n'est pas démarré.</p>";
            echo "<p><strong>Solution:</strong> Démarrez MySQL dans XAMPP Control Panel.</p>";
        } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
            echo "<p><strong>Problème:</strong> Base de données 'job_access' n'existe pas.</p>";
            echo "<p><strong>Solution:</strong> Créez la base de données via phpMyAdmin ou ce script.</p>";
        }
    }
}

// Instructions de configuration
echo "<h2>📋 Instructions de Configuration XAMPP</h2>";
echo "<ol>";
echo "<li><strong>Démarrer XAMPP:</strong> Ouvrez XAMPP Control Panel</li>";
echo "<li><strong>Démarrer Apache:</strong> Cliquez sur 'Start' pour Apache</li>";
echo "<li><strong>Démarrer MySQL:</strong> Cliquez sur 'Start' pour MySQL</li>";
echo "<li><strong>Vérifier les ports:</strong> Apache (80), MySQL (3306)</li>";
echo "<li><strong>Accéder à phpMyAdmin:</strong> http://localhost/phpmyadmin</li>";
echo "</ol>";

echo "<h2>🔧 Configuration Recommandée</h2>";
echo "<h3>Fichier: backend/api/config/database.php</h3>";
echo "<pre>";
echo "Configuration actuelle:\n";
echo "Host: localhost\n";
echo "Database: job_access\n";
echo "Username: root\n";
echo "Password: (vide)\n";
echo "Port: 3306\n";
echo "</pre>";

echo "<h2>🚀 Prochaines Étapes</h2>";
echo "<ol>";
echo "<li>Assurez-vous que XAMPP Apache et MySQL sont démarrés</li>";
echo "<li>Créez la base de données 'job_access' si elle n'existe pas</li>";
echo "<li>Importez le schéma depuis backend/database/job_access.sql</li>";
echo "<li>Testez la connexion avec ce script</li>";
echo "</ol>";

echo "<p><a href='test_structure.php'>🔄 Retester la structure complète</a></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #2c3e50; }
h2 { color: #34495e; border-bottom: 2px solid #3498db; padding-bottom: 5px; }
pre { background: #f8f9fa; padding: 15px; border-radius: 5px; }
ol, ul { line-height: 1.6; }
</style>

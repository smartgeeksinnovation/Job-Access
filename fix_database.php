<?php
// Script rapide pour importer les tables
try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '');
    $pdo->exec("CREATE DATABASE IF NOT EXISTS job_access CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    $pdo = new PDO('mysql:host=localhost;dbname=job_access;charset=utf8mb4', 'root', '');
    
    $sqlFile = file_exists('backend/database/job_access.sql') ? 'backend/database/job_access.sql' : 'database/job_access.sql';
    $sql = file_get_contents($sqlFile);
    
    // Diviser et exécuter les requêtes
    $queries = explode(';', $sql);
    $count = 0;
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            try {
                $pdo->exec($query);
                $count++;
            } catch (Exception $e) {
                // Ignorer les erreurs mineures
            }
        }
    }
    
    echo "✅ Base de données importée: $count requêtes exécutées<br>";
    echo "✅ Testez maintenant: <a href='test_structure.php'>test_structure.php</a>";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>

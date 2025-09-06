<?php
/*
Script de test pour vérifier la nouvelle structure
*/

echo "<h1>Test de la structure Job-Access</h1>";

// Test 1: Vérifier les dossiers principaux
echo "<h2>1. Structure des dossiers</h2>";
$directories = ['frontend', 'backend', 'images', 'uploads', 'cache', 'logs'];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "✅ Dossier $dir existe<br>";
    } else {
        echo "❌ Dossier $dir manquant<br>";
    }
}

// Test 2: Vérifier les fichiers frontend
echo "<h2>2. Fichiers Frontend</h2>";
$frontendFiles = [
    'frontend/index.html',
    'frontend/login.html',
    'frontend/register.html',
    'frontend/dashboard.html',
    'frontend/profile.html',
    'frontend/about.html',
    'frontend/contact.html'
];
foreach ($frontendFiles as $file) {
    if (file_exists($file)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file manquant<br>";
    }
}

// Test 3: Vérifier les fichiers CSS/JS
echo "<h2>3. Assets Frontend</h2>";
$assetFiles = [
    'frontend/assets/css/style.css',
    'frontend/assets/css/auth.css',
    'frontend/assets/css/dashboard.css',
    'frontend/assets/css/profile.css',
    'frontend/assets/js/main.js',
    'frontend/assets/js/auth.js',
    'frontend/assets/js/dashboard.js',
    'frontend/assets/js/profile.js'
];
foreach ($assetFiles as $file) {
    if (file_exists($file)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file manquant<br>";
    }
}

// Test 4: Vérifier les fichiers backend
echo "<h2>4. API Backend</h2>";
$backendFiles = [
    'backend/api/config/database.php',
    'backend/api/config/config.php',
    'backend/api/auth/login.php',
    'backend/api/auth/register.php',
    'backend/api/profile/update.php',
    'backend/database/job_access.sql'
];
foreach ($backendFiles as $file) {
    if (file_exists($file)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file manquant<br>";
    }
}

// Test 5: Test de connexion à la base de données
echo "<h2>5. Test Base de Données</h2>";
try {
    require_once 'backend/api/config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        echo "✅ Connexion à la base de données réussie<br>";
        
        // Test d'une requête simple
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "✅ Tables trouvées: " . count($tables) . "<br>";
        
        if (in_array('users', $tables)) {
            echo "✅ Table 'users' existe<br>";
        } else {
            echo "❌ Table 'users' manquante<br>";
        }
    } else {
        echo "❌ Échec de connexion à la base de données<br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur base de données: " . $e->getMessage() . "<br>";
}

// Test 6: Vérifier les permissions
echo "<h2>6. Permissions des dossiers</h2>";
$writableDirs = ['uploads', 'cache', 'logs'];
foreach ($writableDirs as $dir) {
    if (is_writable($dir)) {
        echo "✅ Dossier $dir accessible en écriture<br>";
    } else {
        echo "❌ Dossier $dir non accessible en écriture<br>";
    }
}

// Test 7: Vérifier les liens dans les fichiers HTML
echo "<h2>7. Test des liens CSS/JS</h2>";
$indexContent = file_get_contents('frontend/index.html');
if (strpos($indexContent, 'assets/css/style.css') !== false) {
    echo "✅ Lien CSS principal trouvé dans index.html<br>";
} else {
    echo "❌ Lien CSS principal manquant dans index.html<br>";
}

if (strpos($indexContent, 'assets/js/main.js') !== false) {
    echo "✅ Lien JS principal trouvé dans index.html<br>";
} else {
    echo "❌ Lien JS principal manquant dans index.html<br>";
}

echo "<h2>✅ Test de structure terminé</h2>";
echo "<p><strong>La nouvelle structure Job-Access est opérationnelle!</strong></p>";
echo "<p><a href='frontend/index.html'>🏠 Accéder à l'application</a></p>";
?>

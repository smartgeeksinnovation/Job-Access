<?php
/*
===============================================
JOB-ACCESS - TEST API INSCRIPTION
Smart-Geeks-Innovation 2025
Script de test pour vérifier le fonctionnement des APIs
===============================================
*/

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

echo "<h1>Test API Job-Access</h1>";

// Test 1: Connexion base de données
echo "<h2>1. Test Connexion Base de Données</h2>";
try {
    require_once __DIR__ . '/config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($conn) {
        echo "✅ <strong>Connexion DB: OK</strong><br>";
        
        // Vérifier les tables
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "📊 Tables trouvées: " . implode(', ', $tables) . "<br>";
        
        // Compter les utilisateurs
        $stmt = $conn->query("SELECT COUNT(*) FROM users");
        $userCount = $stmt->fetchColumn();
        echo "👥 Utilisateurs: $userCount<br>";
        
    } else {
        echo "❌ <strong>Erreur connexion DB</strong><br>";
    }
} catch (Exception $e) {
    echo "❌ <strong>Erreur DB:</strong> " . $e->getMessage() . "<br>";
}

// Test 2: Configuration PHP
echo "<h2>2. Test Configuration PHP</h2>";
echo "📋 Version PHP: " . phpversion() . "<br>";
echo "📋 Extensions requises:<br>";

$required_extensions = ['pdo_mysql', 'mysqli', 'json', 'mbstring', 'curl'];
foreach ($required_extensions as $ext) {
    $status = extension_loaded($ext) ? "✅" : "❌";
    echo "$status $ext<br>";
}

// Test 3: Permissions fichiers
echo "<h2>3. Test Permissions</h2>";
$paths_to_check = [
    __DIR__ . '/../../uploads/',
    __DIR__ . '/../../logs/',
    __DIR__ . '/config/'
];

foreach ($paths_to_check as $path) {
    if (is_dir($path)) {
        $writable = is_writable($path) ? "✅ Écriture OK" : "❌ Pas d'écriture";
        echo "📁 $path: $writable<br>";
    } else {
        echo "📁 $path: ❌ Dossier manquant<br>";
    }
}

// Test 4: API Inscription (simulation)
echo "<h2>4. Test API Inscription</h2>";
echo "🔗 URL API: <a href='/Job-Access/backend/api/auth/register.php' target='_blank'>/backend/api/auth/register.php</a><br>";

// Données de test
$test_data = [
    'accountType' => 'job_seeker',
    'firstName' => 'Test',
    'lastName' => 'User',
    'email' => 'test' . time() . '@job-access.cm',
    'phone' => '690123456',
    'password' => 'TestPass123',
    'confirmPassword' => 'TestPass123',
    'terms' => true
];

echo "<h3>Données de test:</h3>";
echo "<pre>" . json_encode($test_data, JSON_PRETTY_PRINT) . "</pre>";

echo "<h3>Test avec cURL:</h3>";
echo "<button onclick='testRegistration()'>Tester l'inscription</button>";
echo "<div id='result'></div>";

?>

<script>
function testRegistration() {
    const testData = {
        accountType: 'job_seeker',
        firstName: 'Test',
        lastName: 'User',
        email: 'test' + Date.now() + '@job-access.cm',
        phone: '690123456',
        password: 'TestPass123',
        confirmPassword: 'TestPass123',
        terms: true
    };
    
    fetch('/Job-Access/backend/api/auth/register.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(testData)
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('result').innerHTML = 
            '<h4>Résultat:</h4><pre>' + JSON.stringify(data, null, 2) + '</pre>';
    })
    .catch(error => {
        document.getElementById('result').innerHTML = 
            '<h4>Erreur:</h4><pre>' + error.message + '</pre>';
    });
}
</script>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #2563eb; }
h2 { color: #059669; border-bottom: 1px solid #ccc; }
pre { background: #f3f4f6; padding: 10px; border-radius: 5px; }
button { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
button:hover { background: #1d4ed8; }
</style>

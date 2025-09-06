<?php
// Script direct pour créer la table users
try {
    $pdo = new PDO('mysql:host=localhost;dbname=job_access;charset=utf8mb4', 'root', '');
    
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `first_name` varchar(50) NOT NULL,
        `last_name` varchar(50) NOT NULL,
        `email` varchar(100) NOT NULL UNIQUE,
        `password` varchar(255) NOT NULL,
        `phone` varchar(20) DEFAULT NULL,
        `city` varchar(50) DEFAULT NULL,
        `country` varchar(50) DEFAULT 'Cameroun',
        `account_type` enum('job_seeker','freelancer','company') NOT NULL DEFAULT 'job_seeker',
        `job_title` varchar(100) DEFAULT NULL,
        `about` text DEFAULT NULL,
        `avatar` varchar(255) DEFAULT NULL,
        `cover_image` varchar(255) DEFAULT NULL,
        `is_verified` tinyint(1) DEFAULT 0,
        `is_premium` tinyint(1) DEFAULT 0,
        `premium_expires` datetime DEFAULT NULL,
        `email_verified_at` datetime DEFAULT NULL,
        `verification_token` varchar(100) DEFAULT NULL,
        `reset_token` varchar(100) DEFAULT NULL,
        `reset_expires` datetime DEFAULT NULL,
        `last_login` datetime DEFAULT NULL,
        `login_attempts` int(11) DEFAULT 0,
        `locked_until` datetime DEFAULT NULL,
        `profile_views` int(11) DEFAULT 0,
        `connections_count` int(11) DEFAULT 0,
        `posts_count` int(11) DEFAULT 0,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `email` (`email`),
        KEY `account_type` (`account_type`),
        KEY `is_premium` (`is_premium`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✅ Table 'users' créée avec succès!<br>";
    
    // Insérer un utilisateur de test
    $insertSql = "INSERT IGNORE INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `account_type`, `is_verified`) 
                  VALUES (1, 'Admin', 'Test', 'admin@job-access.com', '$2y$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'company', 1)";
    
    $pdo->exec($insertSql);
    echo "✅ Utilisateur de test créé!<br>";
    
    // Vérifier
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✅ Nombre d'utilisateurs: " . $result['count'] . "<br>";
    
    echo "<br><strong>Table 'users' prête!</strong><br>";
    echo "<a href='test_structure.php'>🔄 Retester la structure</a>";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>

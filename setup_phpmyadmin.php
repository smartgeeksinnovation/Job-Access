<?php
/*
===============================================
JOB-ACCESS - CONFIGURATION PHPMYADMIN
Smart-Geeks-Innovation 2025
Script pour configurer pmadb manuellement
===============================================
*/

echo "<h1>Configuration phpMyAdmin - Job-Access</h1>";

// Configuration base de données
$host = 'localhost';
$username = 'root';
$password = ''; // Changez si vous avez un mot de passe MySQL

try {
    // Connexion MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>✅ Connexion MySQL réussie</h2>";
    
    // Étape 1: Créer la base pmadb
    echo "<h3>1. Création base de données pmadb</h3>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS phpmyadmin CHARACTER SET utf8 COLLATE utf8_bin");
    echo "✅ Base 'phpmyadmin' créée<br>";
    
    // Sélectionner la base
    $pdo->exec("USE phpmyadmin");
    
    // Étape 2: Créer les tables phpMyAdmin
    echo "<h3>2. Création des tables phpMyAdmin</h3>";
    
    $tables = [
        // Table bookmarks
        "CREATE TABLE IF NOT EXISTS `pma__bookmark` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `dbase` varchar(255) NOT NULL DEFAULT '',
            `user` varchar(255) NOT NULL DEFAULT '',
            `label` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
            `query` text NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table relations
        "CREATE TABLE IF NOT EXISTS `pma__relation` (
            `master_db` varchar(64) NOT NULL DEFAULT '',
            `master_table` varchar(64) NOT NULL DEFAULT '',
            `master_field` varchar(64) NOT NULL DEFAULT '',
            `foreign_db` varchar(64) NOT NULL DEFAULT '',
            `foreign_table` varchar(64) NOT NULL DEFAULT '',
            `foreign_field` varchar(64) NOT NULL DEFAULT '',
            PRIMARY KEY (`master_db`,`master_table`,`master_field`),
            KEY `foreign_field` (`foreign_db`,`foreign_table`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table table_info
        "CREATE TABLE IF NOT EXISTS `pma__table_info` (
            `db_name` varchar(64) NOT NULL DEFAULT '',
            `table_name` varchar(64) NOT NULL DEFAULT '',
            `display_field` varchar(64) NOT NULL DEFAULT '',
            PRIMARY KEY (`db_name`,`table_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table table_coords
        "CREATE TABLE IF NOT EXISTS `pma__table_coords` (
            `db_name` varchar(64) NOT NULL DEFAULT '',
            `table_name` varchar(64) NOT NULL DEFAULT '',
            `pdf_page_number` int(11) NOT NULL DEFAULT 0,
            `x` float unsigned NOT NULL DEFAULT 0,
            `y` float unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY (`db_name`,`table_name`,`pdf_page_number`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table pdf_pages
        "CREATE TABLE IF NOT EXISTS `pma__pdf_pages` (
            `db_name` varchar(64) NOT NULL DEFAULT '',
            `page_nr` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `page_descr` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
            PRIMARY KEY (`page_nr`),
            KEY `db_name` (`db_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table column_info
        "CREATE TABLE IF NOT EXISTS `pma__column_info` (
            `id` int(5) unsigned NOT NULL AUTO_INCREMENT,
            `db_name` varchar(64) NOT NULL DEFAULT '',
            `table_name` varchar(64) NOT NULL DEFAULT '',
            `column_name` varchar(64) NOT NULL DEFAULT '',
            `comment` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
            `mimetype` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
            `transformation` varchar(255) NOT NULL DEFAULT '',
            `transformation_options` varchar(255) NOT NULL DEFAULT '',
            `input_transformation` varchar(255) NOT NULL DEFAULT '',
            `input_transformation_options` varchar(255) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`),
            UNIQUE KEY `db_name` (`db_name`,`table_name`,`column_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table history
        "CREATE TABLE IF NOT EXISTS `pma__history` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `username` varchar(64) NOT NULL DEFAULT '',
            `db` varchar(64) NOT NULL DEFAULT '',
            `table` varchar(64) NOT NULL DEFAULT '',
            `timevalue` timestamp NOT NULL DEFAULT current_timestamp(),
            `sqlquery` text NOT NULL,
            PRIMARY KEY (`id`),
            KEY `username` (`username`,`db`,`table`,`timevalue`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table recent
        "CREATE TABLE IF NOT EXISTS `pma__recent` (
            `username` varchar(64) NOT NULL,
            `tables` text NOT NULL,
            PRIMARY KEY (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table favorite
        "CREATE TABLE IF NOT EXISTS `pma__favorite` (
            `username` varchar(64) NOT NULL,
            `tables` text NOT NULL,
            PRIMARY KEY (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table table_uiprefs
        "CREATE TABLE IF NOT EXISTS `pma__table_uiprefs` (
            `username` varchar(64) NOT NULL,
            `db_name` varchar(64) NOT NULL,
            `table_name` varchar(64) NOT NULL,
            `prefs` text NOT NULL,
            `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`username`,`db_name`,`table_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table tracking
        "CREATE TABLE IF NOT EXISTS `pma__tracking` (
            `db_name` varchar(64) NOT NULL,
            `table_name` varchar(64) NOT NULL,
            `version` int(10) unsigned NOT NULL,
            `date_created` datetime NOT NULL,
            `date_updated` datetime NOT NULL,
            `schema_snapshot` text NOT NULL,
            `schema_sql` text,
            `data_sql` longtext,
            `tracking` set('UPDATE','REPLACE','INSERT','DELETE','TRUNCATE','CREATE DATABASE','ALTER DATABASE','DROP DATABASE','CREATE TABLE','ALTER TABLE','RENAME TABLE','DROP TABLE','CREATE INDEX','DROP INDEX','CREATE VIEW','ALTER VIEW','DROP VIEW') DEFAULT NULL,
            `tracking_active` int(1) unsigned NOT NULL DEFAULT 1,
            PRIMARY KEY (`db_name`,`table_name`,`version`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table userconfig
        "CREATE TABLE IF NOT EXISTS `pma__userconfig` (
            `username` varchar(64) NOT NULL,
            `timevalue` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            `config_data` text NOT NULL,
            PRIMARY KEY (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table users
        "CREATE TABLE IF NOT EXISTS `pma__users` (
            `username` varchar(64) NOT NULL,
            `usergroup` varchar(64) NOT NULL,
            PRIMARY KEY (`username`,`usergroup`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table usergroups
        "CREATE TABLE IF NOT EXISTS `pma__usergroups` (
            `usergroup` varchar(64) NOT NULL,
            `tab` varchar(64) NOT NULL,
            `allowed` enum('Y','N') NOT NULL DEFAULT 'N',
            PRIMARY KEY (`usergroup`,`tab`,`allowed`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table navigationhiding
        "CREATE TABLE IF NOT EXISTS `pma__navigationhiding` (
            `username` varchar(64) NOT NULL,
            `item_name` varchar(64) NOT NULL,
            `item_type` varchar(64) NOT NULL,
            `db_name` varchar(64) NOT NULL,
            `table_name` varchar(64) NOT NULL,
            PRIMARY KEY (`username`,`item_name`,`item_type`,`db_name`,`table_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table savedsearches
        "CREATE TABLE IF NOT EXISTS `pma__savedsearches` (
            `id` int(5) unsigned NOT NULL AUTO_INCREMENT,
            `username` varchar(64) NOT NULL DEFAULT '',
            `db_name` varchar(64) NOT NULL DEFAULT '',
            `search_name` varchar(64) NOT NULL DEFAULT '',
            `search_data` text NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `u_savedsearches_username_dbname` (`username`,`db_name`,`search_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table central_columns
        "CREATE TABLE IF NOT EXISTS `pma__central_columns` (
            `db_name` varchar(64) NOT NULL,
            `col_name` varchar(64) NOT NULL,
            `col_type` varchar(64) NOT NULL,
            `col_length` text,
            `col_collation` varchar(64) NOT NULL,
            `col_isNull` boolean NOT NULL,
            `col_extra` varchar(255) DEFAULT '',
            `col_default` text,
            PRIMARY KEY (`db_name`,`col_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table designer_settings
        "CREATE TABLE IF NOT EXISTS `pma__designer_settings` (
            `username` varchar(64) NOT NULL,
            `settings_data` text NOT NULL,
            PRIMARY KEY (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin",
        
        // Table export_templates
        "CREATE TABLE IF NOT EXISTS `pma__export_templates` (
            `id` int(5) unsigned NOT NULL AUTO_INCREMENT,
            `username` varchar(64) NOT NULL,
            `export_type` varchar(10) NOT NULL,
            `template_name` varchar(64) NOT NULL,
            `template_data` text NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `u_user_type_template` (`username`,`export_type`,`template_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin"
    ];
    
    $created_count = 0;
    foreach ($tables as $sql) {
        try {
            $pdo->exec($sql);
            $created_count++;
        } catch (PDOException $e) {
            echo "⚠️ Erreur table: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "✅ $created_count tables phpMyAdmin créées<br>";
    
    // Étape 3: Vérification
    echo "<h3>3. Vérification</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "📊 Tables créées: " . count($tables) . "<br>";
    echo "📋 Liste: " . implode(', ', array_slice($tables, 0, 5)) . "...<br>";
    
    echo "<h2>✅ Configuration phpMyAdmin terminée !</h2>";
    echo "<p><strong>Actualisez phpMyAdmin</strong> pour voir les améliorations.</p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Erreur de connexion</h2>";
    echo "<p>Erreur: " . $e->getMessage() . "</p>";
    echo "<p>Vérifiez que MySQL est démarré dans XAMPP.</p>";
}

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #2563eb; }
h2 { color: #059669; }
h3 { color: #7c3aed; }
</style>

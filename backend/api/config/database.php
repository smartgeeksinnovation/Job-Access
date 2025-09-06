<?php
/*
===============================================
JOB-ACCESS - CONFIGURATION BASE DE DONNÉES
Smart-Geeks-Innovation 2025
Configuration de connexion à la base de données MySQL
===============================================
*/

class Database {
    private $host = 'localhost';
    private $db_name = 'job_access';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $conn;

    /**
     * Obtenir la connexion à la base de données
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            error_log("Erreur de connexion: " . $exception->getMessage());
            throw new Exception("Erreur de connexion à la base de données");
        }

        return $this->conn;
    }

    /**
     * Fermer la connexion
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * Commencer une transaction
     */
    public function beginTransaction() {
        if ($this->conn) {
            $this->conn->beginTransaction();
        }
    }

    /**
     * Valider une transaction
     */
    public function commit() {
        if ($this->conn) {
            $this->conn->commit();
        }
    }

    /**
     * Annuler une transaction
     */
    public function rollback() {
        if ($this->conn) {
            $this->conn->rollback();
        }
    }

    /**
     * Vérifier si la base de données est accessible
     * @return bool
     */
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            if ($conn) {
                $stmt = $conn->query("SELECT 1");
                return $stmt !== false;
            }
        } catch (Exception $e) {
            error_log("Test de connexion échoué: " . $e->getMessage());
            return false;
        }
        return false;
    }

    /**
     * Obtenir les informations de la base de données
     * @return array
     */
    public function getDatabaseInfo() {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->query("SELECT VERSION() as version, DATABASE() as database_name");
            $result = $stmt->fetch();
            
            return [
                'version' => $result['version'],
                'database' => $result['database_name'],
                'charset' => $this->charset,
                'status' => 'connected'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }
}

// Configuration des constantes globales
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_access');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'environnement
define('ENVIRONMENT', 'development'); // development, staging, production

// Configuration des erreurs selon l'environnement
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../../../logs/php_errors.log');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../../../logs/php_errors.log');
}

// Configuration du fuseau horaire
date_default_timezone_set('Africa/Douala');

// Configuration des sessions
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Mettre à 1 en production avec HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>

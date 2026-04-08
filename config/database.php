<?php
/**
 * HOLY SAVEUR - Configuration Base de Données
 * Connexion PDO sécurisée avec gestion d'erreurs
 */

// Paramètres de connexion
define('DB_HOST', 'localhost');
define('DB_NAME', 'holy_saveur');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// URL de base du site
define('BASE_URL', 'http://localhost/holly%20saveur');
define('SITE_NAME', 'Holy Saveur');
define('SITE_DESCRIPTION', 'Savourez l\'excellence - Commandez vos plats préférés en ligne');

// Chemins
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOADS_PATH', ROOT_PATH . 'assets/uploads/');
define('UPLOADS_URL', BASE_URL . '/assets/uploads/');

// Frais de livraison
define('FRAIS_LIVRAISON', 1500.00);
define('COMMANDE_MIN', 2000.00);
define('LIVRAISON_GRATUITE', 15000.00);

// Devise
define('DEVISE', 'FCFA');

/**
 * Classe Database - Singleton PDO
 */
class Database {
    private static $instance = null;
    private $pdo;

    /**
     * Constructeur privé - Connexion PDO
     */
    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En production, ne jamais afficher les détails de l'erreur
            error_log("Erreur de connexion BDD: " . $e->getMessage());
            die('<div style="text-align:center;padding:50px;font-family:Arial;">
                <h2>⚠️ Erreur de connexion</h2>
                <p>Impossible de se connecter à la base de données.</p>
                <p>Vérifiez que XAMPP (Apache + MySQL) est bien lancé.</p>
                <p style="color:#999;font-size:12px;">Détail: ' . $e->getMessage() . '</p>
            </div>');
        }
    }

    /**
     * Obtenir l'instance unique (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtenir la connexion PDO
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Empêcher le clonage
     */
    private function __clone() {}

    /**
     * Empêcher la désérialisation
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Fonction helper pour obtenir la connexion PDO
 */
function getDB() {
    return Database::getInstance()->getConnection();
}

// Démarrer la session si pas encore active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

<?php
// /app/core/Database.php

class Database {
    private static $instance = null;
    private $pdo;

    // SUPPRIMÉ: Les identifiants sont maintenant dans config.php
    // private $host = 'localhost';
    // private $db_name = 'snpos';
    // private $username = 'root';
    // private $password = '';

    private function __construct() {
        // CORRIGÉ: Utilise les constantes définies dans config.php
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            // CORRIGÉ: Utilise les constantes pour la connexion
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('Erreur de connexion à la base de données : ' . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}
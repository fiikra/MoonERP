<?php

/**
 * Fichier de configuration principal de l'application.
 *
 * Ce fichier définit les constantes essentielles pour le fonctionnement
 * de l'application sur différents environnements (local, production).
 */

// --- Connexion à la base de données ---
// Remplacez ces valeurs par celles de votre serveur de production.
define('DB_HOST', 'localhost');
define('DB_NAME', 'mon_erp_dz'); // Le nom de votre base de données
define('DB_USER', 'root');      // Votre nom d'utilisateur
define('DB_PASS', '');          // Votre mot de passe

// --- Core Path Constants ---

// APP_ROOT: The absolute path to the application's root folder.
// Used for including files with require_once.
// Example: require_once(APP_ROOT . '/app/models/User.php');
define('APP_ROOT', dirname(dirname(__DIR__)));
define('ROOT', dirname(dirname(__DIR__)));

// URL_ROOT: The base URL of your site.
// Used for creating links in your views (e.g., in <a href="..."> tags).
// IMPORTANT: Change 'http://localhost/yourproject' to your actual domain.
define('URL_ROOT', 'http://localhost');
define('BASE_URL', 'http://localhost');

// SITE_NAME: The name of your website.
define('SITE_NAME', 'Your Cool App');


define('APP_TIMEZONE', 'Africa/Algiers');

// --- Helper Functions ---
// You can keep your helper functions here or in a separate file.

/**
 * Redirects to a specified page within the application.
 * @param string $page The path to redirect to (e.g., 'users/login').
 */


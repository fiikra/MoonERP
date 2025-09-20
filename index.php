<?php
/**
 * Main Entry Point for the Application
 *
 * This file initializes the application, sets up the environment,
 * and hands off the request to the router.
 */

// Start the session for user authentication, messages, etc.
session_start();

// ===================================================================
// STEP 1: LOAD THE COMPOSER AUTOLOADER (CRITICAL - MUST BE FIRST)
// This file knows how to load all external libraries, like Google's.
// By loading it first, we ensure that any class from the 'vendor'
// directory can be found at any time.
// ===================================================================
require_once __DIR__ . '/vendor/autoload.php';


// ===================================================================
// STEP 2: LOAD YOUR APPLICATION'S CORE FILES
// These are the fundamental building blocks of your custom code.
// ===================================================================
require_once __DIR__ . '/app/core/config.php';
require_once __DIR__ . '/app/core/helpers.php';
require_once __DIR__ . '/app/core/Database.php';
require_once __DIR__ . '/app/core/functions.php';
require_once __DIR__ . '/app/core/Router.php';
require_once __DIR__ . '/app/core/Controller.php';

// Apply default timezone
if (defined('APP_TIMEZONE')) {
    date_default_timezone_set(APP_TIMEZONE);
}
// ===================================================================
// STEP 3: SET SECURITY HEADERS
// ===================================================================
header("Content-Security-Policy: frame-ancestors 'self'");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");


// ===================================================================
// STEP 4: REGISTER YOUR CUSTOM AUTOLOADER
// This will only be used for your application's classes (Controllers, Models).
// It will be ignored if a class is found by the Composer autoloader first.
// ===================================================================
spl_autoload_register(function ($className) {
    $directories = [
        'app/core/',
        'app/controllers/',
        'app/models/'
    ];

    foreach ($directories as $dir) {
        $file = __DIR__ . '/' . $dir . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});


// ===================================================================
// STEP 5: INITIALIZE THE ROUTER AND RUN THE APPLICATION
// ===================================================================
$router = new Router();

// Assuming your router includes the routes.php file and dispatches the request.
// If not, you would do that here.

?>

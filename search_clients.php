<?php
/**
 * search_clients.php
 * API endpoint to search for clients by name.
 * Returns a JSON array of matching clients.
 */

// Define a reliable base path
define('BASE_PATH', __DIR__);

// Load essential files
require_once BASE_PATH . '/app/core/config.php';
require_once BASE_PATH . '/app/core/Database.php';

// Set the content type of the response to JSON
header('Content-Type: application/json');

// Get and validate the search term from the URL query string (using GET)
$query = trim($_GET['q'] ?? '');

// If the query is too short, return an empty JSON array
if (mb_strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    // Get a connection to the database
    $db = Database::getInstance()->getConnection();

    // Prepare the SQL query, including the important `solde_credit` field
    $sql = "SELECT id, nom_raison_sociale, solde_credit 
            FROM tiers 
            WHERE nom_raison_sociale LIKE :query 
              AND type = 'Client' 
            ORDER BY nom_raison_sociale ASC 
            LIMIT 10";

    $stmt = $db->prepare($sql);

    // Add wildcards for a partial search
    $searchTerm = "%{$query}%";
    
    // Execute the query
    $stmt->execute([':query' => $searchTerm]);

    // Fetch all matching clients
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Encode and send the results as a direct JSON array
    echo json_encode($clients);

} catch (Exception $e) {
    // In case of a database error, log it and send a generic error response
    error_log("Client search failed: " . $e->getMessage());
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'A server error occurred while searching for clients.']);
}
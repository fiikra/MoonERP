<?php
// /app/core/helpers.php

// Vérifie si un utilisateur est connecté
function estConnecte() {
    return isset($_SESSION['user_id']);
}

/**
 * NOUVEAU: Génère une URL complète et correcte pour les liens.
 * @param string $path Le chemin interne (ex: 'factures/voir/123')
 */
function url($path = '') {
    // S'assure qu'il n'y a pas de double slash
    $full_url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    echo $full_url;
}

/**
 * MIS À JOUR: Redirige vers une autre page en utilisant la BASE_URL.
 */
function rediriger($page) {
    $location = rtrim(BASE_URL, '/') . '/' . ltrim($page, '/');
    header('location: ' . $location);
    exit();
}


/**
 * NOUVEAU: Enregistre une action dans le journal du système.
 */
function enregistrerLog($action, $niveau = 'INFO') {
    $db = Database::getInstance()->getConnection();
    $sql = "INSERT INTO systeme_logs (utilisateur_id, utilisateur_nom, niveau, action) VALUES (:uid, :unom, :niv, :act)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':uid' => $_SESSION['user_id'] ?? null,
        ':unom' => $_SESSION['user_nom'] ?? 'Système',
        ':niv' => $niveau,
        ':act' => $action
    ]);
}

    /**
 * Récupère la valeur d'un paramètre système.
 * Utilise un cache statique pour ne pas interroger la BDD à chaque appel.
 */
// calculerDroitDeTimbre en fonction de la loi algérienne
function calculerDroitDeTimbre($montant) {
    // Le droit de timbre ne s'applique que pour les montants supérieurs à 300 DA
    if ($montant <= 300) {
        return 0.00;
    }

    // On calcule le nombre de tranches de 100 DA. Toute fraction compte pour une tranche entière.
    $nombre_de_tranches = ceil($montant / 100);
    $droit = 0;

    // Appliquer le barème par tranche
    if ($montant > 300 && $montant <= 30000) {
        $droit = $nombre_de_tranches * 1; // 1 DA par tranche
    } elseif ($montant > 30000 && $montant <= 100000) {
        $droit = $nombre_de_tranches * 1.5; // 1,5 DA par tranche
    } else { // Montants dépassant 100 000 DA
        $droit = $nombre_de_tranches * 2; // 2 DA par tranche
    }

    // Le droit minimum applicable est de 5 DA.
    if ($droit < 5) {
        return 5.00;
    }

    return round($droit, 2);
}


function genererProchainNumeroDocument($type) {
    // This function will now run inside the transaction started by creerFacture.
    // We have removed its own beginTransaction, commit, and rollBack.
    $db = Database::getInstance()->getConnection();
    
    if ($type === 'Facture') {
        $cle_format = 'format_numero_facture';
        $cle_sequence = 'prochain_numero_facture';
    } else { // Ticket de Caisse
        $cle_format = 'format_numero_ticket';
        $cle_sequence = 'prochain_numero_ticket';
    }

    try {
        // 1. Récupérer le format et le prochain numéro
        // The FOR UPDATE clause will now use the parent transaction from creerFacture.
        $stmt = $db->prepare("SELECT cle, valeur FROM parametres WHERE cle = :cle_format OR cle = :cle_sequence FOR UPDATE");
        $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Add a check to make sure the setting exists in the database
        if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
            throw new Exception("Les paramètres de format ou de séquence sont manquants pour le type: " . $type);
        }
        
        $format = $params[$cle_format];
        $sequence = (int)$params[$cle_sequence];

        // 2. Incrémenter la séquence pour la prochaine fois
        $stmt_update = $db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
        $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

        // 3. Générer le numéro actuel
        $remplacements = [
            '{YYYY}' => date('Y'),
            '{YY}' => date('y'),
            '{NNNNNNNNNN}' => str_pad($sequence, 10, '0', STR_PAD_LEFT),
            '{NNNNNNNNN}' => str_pad($sequence, 9, '0', STR_PAD_LEFT),
            '{NNNNNNNN}' => str_pad($sequence, 8, '0', STR_PAD_LEFT),
            '{NNNNNNN}' => str_pad($sequence, 7, '0', STR_PAD_LEFT),
            '{NNNNNN}' => str_pad($sequence, 6, '0', STR_PAD_LEFT),
            '{NNNNN}' => str_pad($sequence, 5, '0', STR_PAD_LEFT),
            '{NNNN}' => str_pad($sequence, 4, '0', STR_PAD_LEFT),
            '{NNN}' => str_pad($sequence, 3, '0', STR_PAD_LEFT),
            '{NNN}' => str_pad($sequence, 2, '0', STR_PAD_LEFT)
        ];
        $numero_genere = str_replace(array_keys($remplacements), array_values($remplacements), $format);

        return $numero_genere;

    } catch (Exception $e) {
        // The rollback is now handled by the parent function (creerFacture)
        error_log("Erreur dans genererProchainNumeroDocument: " . $e->getMessage());
        return 'ERREUR-NUM'; // Return the error code
    }

 
/**
 * Génère le prochain numéro pour un Bon de Livraison.
 */
function genererProchainNumeroBL() {
    $db = Database::getInstance()->getConnection();
    
    // Clés spécifiques pour les bons de livraison
    $cle_format = 'format_numero_bl';
    $cle_sequence = 'prochain_numero_bl';

    try {
        // 1. Récupérer le format et le prochain numéro
        $stmt = $db->prepare("SELECT cle, valeur FROM parametres WHERE cle = :cle_format OR cle = :cle_sequence FOR UPDATE");
        $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
            throw new Exception("Paramètres de numérotation manquants pour les Bons de Livraison.");
        }
        
        $format = $params[$cle_format];
        $sequence = (int)$params[$cle_sequence];

        // 2. Incrémenter la séquence
        $stmt_update = $db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
        $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

        // 3. Générer le numéro actuel
        $remplacements = [
            '{YYYY}' => date('Y'),
            '{YY}' => date('y'),
            '{N}' => str_pad($sequence, 4, '0', STR_PAD_LEFT)
        ];
        $numero_genere = str_replace(array_keys($remplacements), array_values($remplacements), $format);

        return $numero_genere;

    } catch (Exception $e) {
        error_log("Erreur dans genererProchainNumeroBL: " . $e->getMessage());
        return 'ERREUR-NUM';
    }
}

}


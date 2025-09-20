<?php
// /app/models/StockModel.php

class StockModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }





    private function   genererProchainNumeroBS() {
    // Get a direct instance of the database connection
   

    // Construct the keys to look for in the 'parametres' table
    $cle_format = 'format_numero_transfert' ;
    $cle_sequence = 'prochain_numero_transfert' ;

   
        try {
            $stmt = $this->db->prepare("SELECT cle, valeur FROM parametres WHERE cle IN (:cle_format, :cle_sequence) FOR UPDATE");
            $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
            $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
                throw new Exception("Paramètres de numérotation manquants pour les Bons de Stock.");
            }
            
            $format = $params[$cle_format];
            $sequence = (int)$params[$cle_sequence];

            $stmt_update = $this->db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
            $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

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
            
            return str_replace(array_keys($remplacements), array_values($remplacements), $format);

        } catch (Exception $e) {
            error_log("Erreur dans genererProchainNumeroBS: " . $e->getMessage());
            return 'ERREUR-NUM';
        }
    }


    /**
     * Enregistre un mouvement de stock ET met à jour la quantité dans la table articles.
     * C'est une opération critique qui utilise une transaction.
     * * @param array $data Données du mouvement (article_id, type_mouvement, quantite, utilisateur_id, etc.)
     * @return bool True si tout s'est bien passé, false sinon.
     */
    public function enregistrerMouvement($data) {
        $isMultiStock = get_param('gestion_multi_stock') == '1';
        $signe = in_array($data['type_mouvement'], ['sortie_vente', 'perte', 'retour_fournisseur', 'transfert_sortie']) ? -1 : 1;
        $quantite_calculee = $signe * $data['quantite'];
        
        // NOUVEAU : Vérifier si une transaction parente est déjà active
        $isParentTransaction = $this->db->inTransaction();

        try {
            // Ne démarrer une transaction que si nous n'en avons pas déjà une
            if (!$isParentTransaction) {
                $this->db->beginTransaction();
            }

            // --- Étape 1: Enregistrer le mouvement dans l'historique (inchangé) ---
            $sql_mouvement = "INSERT INTO mouvements_stock 
                (article_id, emplacement_id, utilisateur_id, type_mouvement, quantite, numero_lot, date_peremption, prix_unitaire_ht, notes) 
              VALUES 
                (:article_id, :emplacement_id, :utilisateur_id, :type_mouvement, :quantite, :numero_lot, :date_peremption, :prix_unitaire_ht, :notes)";
            $stmt_mouvement = $this->db->prepare($sql_mouvement);
            $stmt_mouvement->execute([
                ':article_id' => $data['article_id'],
                ':emplacement_id' => $data['emplacement_id'] ?? null,
                ':utilisateur_id' => $data['utilisateur_id'],
                ':type_mouvement' => $data['type_mouvement'],
                ':quantite' => $data['quantite'],
                ':numero_lot' => $data['numero_lot'] ?? null,
                ':date_peremption' => !empty($data['date_peremption']) ? $data['date_peremption'] : null,
                ':prix_unitaire_ht' => $data['prix_unitaire_ht'] ?? null,
                ':notes' => $data['notes'] ?? ''
            ]);
         
            if ($isMultiStock) {
                if (empty($data['emplacement_id'])) {
                    throw new Exception("Emplacement ID is required for stock movement in multi-stock mode.");
                }
                
                $sql_stock_loc = "INSERT INTO article_stock (article_id, emplacement_id, quantite)
                                  VALUES (:article_id, :emplacement_id, :quantite)
                                  ON DUPLICATE KEY UPDATE quantite = quantite + VALUES(quantite)";
                
                $stmt_stock_loc = $this->db->prepare($sql_stock_loc);
                $stmt_stock_loc->execute([
                    ':article_id' => $data['article_id'],
                    ':emplacement_id' => $data['emplacement_id'],
                    ':quantite' => $quantite_calculee
                ]);

                // --- CORRECTION : Étape 3 - Utiliser des placeholders uniques ---
                $sql_sync_total = "UPDATE articles a
                                   SET a.stock_actuel = (
                                       SELECT SUM(s.quantite)
                                       FROM article_stock s
                                       WHERE s.article_id = :article_id_subquery
                                   )
                                   WHERE a.id = :article_id_where";
                
                $stmt_sync_total = $this->db->prepare($sql_sync_total);
                $stmt_sync_total->execute([
                    ':article_id_subquery' => $data['article_id'],
                    ':article_id_where'    => $data['article_id']
                ]);
                // --- FIN DE LA CORRECTION ---

            } else {
                // Mode classique
                $sql_article = "UPDATE articles SET stock_actuel = stock_actuel + :quantite WHERE id = :article_id";
                $stmt_article = $this->db->prepare($sql_article);
                $stmt_article->execute([
                    ':quantite' => $quantite_calculee,
                    ':article_id' => $data['article_id']
                ]);
            }

              // Ne valider la transaction que si c'est nous qui l'avons démarrée
            if (!$isParentTransaction) {
                $this->db->commit();
            }

            
            return true;

         } catch (Exception $e) {
            // N'annuler la transaction que si c'est nous qui l'avons démarrée
            if (!$isParentTransaction) {
                $this->db->rollBack();
            }
            error_log("Erreur dans enregistrerMouvement: " . $e->getMessage());
            throw $e; // Toujours propager l'exception pour que la transaction parente puisse l'attraper
        }
    }

    /**
     * NEW: Creates a stock transfer between two locations.
     * This involves two movements within a single database transaction.
     * @param array $data Transfer data
     * @return int The ID of the newly created transfer record.
     */
   
    
    /**
     * Récupère l'historique des mouvements pour un article donné.
     * @param int $article_id
     * @return array
     */
    public function listerMouvementsParArticle($article_id) {
        $sql = "SELECT m.*, u.nom_complet as utilisateur_nom 
                FROM mouvements_stock m
                JOIN utilisateurs u ON m.utilisateur_id = u.id
                WHERE m.article_id = :article_id 
                ORDER BY m.date_mouvement DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':article_id' => $article_id]);
        return $stmt->fetchAll();
    }

     
    /**
     * Enregistre un mouvement de stock pour un article.
     * @param array $data Données du mouvement (article_id, type_mouvement, quantite, utilisateur_id, notes)
     * @return bool
     */
/**
 * Creates a stock movement, updates stock levels, and handles both single and multi-location inventory.
 * This function is transaction-safe and can be called within an existing database transaction.
 *
 * @param array $data An associative array containing movement data:
 * - 'article_id' (int) ID of the article.
 * - 'type_mouvement' (string) The type of movement (e.g., 'entree', 'sortie_vente').
 * - 'quantite' (int) The quantity of the movement (always positive).
 * - 'utilisateur_id' (int) ID of the user performing the action.
 * - 'emplacement_id' (int|null) [Optional] ID of the stock location (required for multi-stock).
 * - 'notes' (string|null) [Optional] Additional notes.
 * - 'numero_lot' (string|null) [Optional] Lot number.
 * - 'date_peremption' (string|null) [Optional] Expiration date.
 * - 'prix_unitaire_ht' (float|null) [Optional] Unit price before tax.
 * @return bool True on success.
 * @throws Exception If an error occurs, it is logged and the exception is re-thrown to be handled by the caller.
 */
public function creerMouvement($data) {
    // Determine if multi-stock management is enabled
    $isMultiStock = get_param('gestion_multi_stock') == '1';

    // Define movement types for stock entry and exit
    $types_entree = ['entree', 'retour_client', 'entree_annulation', 'transfert_entree', 'ajustement_positif'];
    $types_sortie = ['sortie_vente', 'perte', 'retour_fournisseur', 'transfert_sortie', 'ajustement_negatif'];

    // Determine the sign of the quantity adjustment (-1 for exit, 1 for entry)
    $signe = 1; // Default to entry
    if (in_array($data['type_mouvement'], $types_sortie)) {
        $signe = -1;
    } elseif (!in_array($data['type_mouvement'], $types_entree)) {
        // Optional: Handle unknown movement types if necessary
        throw new Exception("Unknown movement type: " . $data['type_mouvement']);
    }
    
    // Calculate the quantity to be added or subtracted from the stock
    $quantite_ajustement = $signe * (int)$data['quantite'];

    // Check if a parent transaction is already active to avoid nested transaction issues
    $isParentTransaction = $this->db->inTransaction();

    try {
        // Start a transaction only if one is not already active
        if (!$isParentTransaction) {
            $this->db->beginTransaction();
        }

        // Step 1: Insert the movement into the history table
        $sql_mouvement = "INSERT INTO mouvements_stock 
                              (article_id, emplacement_id, utilisateur_id, type_mouvement, quantite, numero_lot, date_peremption, prix_unitaire_ht, notes) 
                          VALUES 
                              (:article_id, :emplacement_id, :utilisateur_id, :type_mouvement, :quantite, :numero_lot, :date_peremption, :prix_unitaire_ht, :notes)";
        
        $stmt_mouvement = $this->db->prepare($sql_mouvement);
        $stmt_mouvement->execute([
            ':article_id'       => $data['article_id'],
            ':emplacement_id'   => $data['emplacement_id'] ?? null,
            ':utilisateur_id'   => $data['utilisateur_id'],
            ':type_mouvement'   => $data['type_mouvement'],
            ':quantite'         => $data['quantite'], // Always store the positive quantity
            ':numero_lot'       => $data['numero_lot'] ?? null,
            ':date_peremption'  => !empty($data['date_peremption']) ? $data['date_peremption'] : null,
            ':prix_unitaire_ht' => $data['prix_unitaire_ht'] ?? null,
            ':notes'            => $data['notes'] ?? ''
        ]);

        // Step 2: Update stock levels based on the inventory mode
        if ($isMultiStock) {
            // In multi-stock mode, an emplacement_id is mandatory
            if (empty($data['emplacement_id'])) {
                throw new Exception("Emplacement ID is required for stock movement in multi-stock mode.");
            }
            
            // Update the stock for the specific location
            $sql_stock_loc = "INSERT INTO article_stock (article_id, emplacement_id, quantite)
                              VALUES (:article_id, :emplacement_id, :quantite)
                              ON DUPLICATE KEY UPDATE quantite = quantite + VALUES(quantite)";
            
            $stmt_stock_loc = $this->db->prepare($sql_stock_loc);
            $stmt_stock_loc->execute([
                ':article_id'     => $data['article_id'],
                ':emplacement_id' => $data['emplacement_id'],
                ':quantite'       => $quantite_ajustement
            ]);

            // Synchronize the total stock in the main 'articles' table by summing all locations
            $sql_sync_total = "UPDATE articles a
                               SET a.stock_actuel = (
                                   SELECT SUM(s.quantite)
                                   FROM article_stock s
                                   WHERE s.article_id = :article_id_subquery
                               )
                               WHERE a.id = :article_id_where";
            
            $stmt_sync_total = $this->db->prepare($sql_sync_total);
            $stmt_sync_total->execute([
                ':article_id_subquery' => $data['article_id'],
                ':article_id_where'    => $data['article_id']
            ]);

        } else {
            // In single-stock mode, update the total stock directly
            $sql_article = "UPDATE articles SET stock_actuel = stock_actuel + :quantite WHERE id = :article_id";
            $stmt_article = $this->db->prepare($sql_article);
            $stmt_article->execute([
                ':quantite'   => $quantite_ajustement,
                ':article_id' => $data['article_id']
            ]);
        }

        // Commit the transaction only if this function started it
        if (!$isParentTransaction) {
            $this->db->commit();
        }
        
        return true;

    } catch (Exception $e) {
        // Rollback the transaction only if this function started it
        if (!$isParentTransaction) {
            $this->db->rollBack();
        }
        error_log("Error in creerMouvement: " . $e->getMessage());
        // Re-throw the exception so the calling code knows the operation failed
        throw $e;
    }
}
}


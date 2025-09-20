<?php
// /app/models/VenteModel.php

class VenteModel {
    private $db;
    private $stockModel;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        // On a besoin de notre StockModel pour les sorties
        require_once ROOT . '/app/models/StockModel.php';
        $this->stockModel = new StockModel();
    }
    
    /***
     * Crée une facture complète (facture + lignes + mouvements de stock)
     * dans une transaction pour assurer la cohérence des données.
     * @param array $data Les données de la facture (client_id, totaux, etc.)
     * @param array $panier Le panier d'articles
     * @return int|false L'ID de la nouvelle facture si succès, false sinon.
     */
    public function creerFacture($data_facture, $lignes_facture) {
        $facture_id = 0;
        try {
            $this->db->beginTransaction();

            // 1. Générer le numéro de document séquentiel
            $numero_document = genererProchainNumeroDocument($data_facture['type_document']);
            if ($numero_document == 'ERREUR-NUM') {
                throw new Exception("Erreur lors de la génération du numéro de document.");
            }

            // 2. Insérer l'enregistrement principal dans la table `factures`
            $sql_facture = "INSERT INTO factures (
                                numero_facture, type_document, client_id, reparation_id, 
                                type_livraison, adresse_livraison, utilisateur_id, 
                                montant_ht, montant_tva, montant_timbre, cout_livraison, 
                                montant_ttc, montant_paye, methode_paiement, reference_paiement, 
                                statut_paiement, statut_livraison, notes
                            ) VALUES (
                                :numero_facture, :type_document, :client_id, :reparation_id,
                                :type_livraison, :adresse_livraison, :utilisateur_id,
                                :montant_ht, :montant_tva, :montant_timbre, :cout_livraison,
                                :montant_ttc, :montant_paye, :methode_paiement, :reference_paiement,
                                :statut_paiement, :statut_livraison, :notes
                            )";
            
            $stmt_facture = $this->db->prepare($sql_facture);
            $stmt_facture->execute([
                ':numero_facture' => $numero_document,
                ':type_document' => $data_facture['type_document'],
                ':client_id' => $data_facture['client_id'] ?? null,
                ':reparation_id' => $data_facture['reparation_id'] ?? null,
                ':type_livraison' => $data_facture['type_livraison'] ?? 'Sur Place',
                ':adresse_livraison' => $data_facture['adresse_livraison'] ?? null,
                ':utilisateur_id' => $_SESSION['user_id'],
                ':montant_ht' => $data_facture['total_ht'],
                ':montant_tva' => $data_facture['total_tva'],
                ':montant_timbre' => $data_facture['timbre'],
                ':cout_livraison' => $data_facture['cout_livraison'] ?? 0,
                ':montant_ttc' => $data_facture['total_ttc'],
                ':montant_paye' => $data_facture['montant_paye'] ?? 0,
                ':methode_paiement' => $data_facture['methode_paiement'],
                ':reference_paiement' => $data_facture['reference_paiement'] ?? null,
                ':statut_paiement' => $data_facture['statut_paiement'],
                ':statut_livraison' => $data_facture['statut_livraison'],
                ':notes' => $data_facture['notes'] ?? null
            ]);
            
            $facture_id = $this->db->lastInsertId();

            // 3. Insérer chaque ligne dans la table `facture_lignes`
            $sql_ligne = "INSERT INTO facture_lignes (
                        facture_id, article_id, emplacement_id, 
                        designation, quantite, prix_unitaire_ht, 
                        cout_unitaire_ht, taux_tva
                      ) VALUES (
                        :facture_id, :article_id, :emplacement_id, 
                        :designation, :quantite, :prix_unitaire_ht, 
                        :cout_unitaire_ht, :taux_tva
                      )";
        $stmt_ligne = $this->db->prepare($sql_ligne);

            foreach ($lignes_facture as $item) {
                  if (get_param('gestion_multi_stock') == '1' && empty($item['emplacement_id'])) {
                throw new Exception("L'emplacement de stock source est obligatoire pour l'article '{$item['designation']}'.");
            }
                  $stmt_ligne->execute([
                ':facture_id' => $facture_id,
                ':article_id' => $item['id'] ?? $item['article_id'],
                ':emplacement_id' => $item['emplacement_id'] ?? null, // <-- NOUVEAU
                ':designation' => $item['designation'],
                ':quantite' => $item['qte'] ?? $item['quantite'],
                ':prix_unitaire_ht' => $item['prix_vente_ht'] ?? $item['prix_unitaire_ht'],
                ':cout_unitaire_ht' => $item['prix_achat_ht'] ?? 0,
                ':taux_tva' => $item['tva_taux'] ?? 0
            ]);
            }

            // Si un paiement initial a été fait, on l'enregistre dans la table des paiements
            if (isset($data_facture['montant_paye']) && $data_facture['montant_paye'] > 0) {
                $paiementModel = new PaiementModel();
                $paiementModel->enregistrerVersement([
                    'facture_id' => $facture_id,
                    'montant' => $data_facture['montant_paye'],
                    'methode_paiement' => $data_facture['methode_paiement'],
                    'reference_paiement' => $data_facture['reference_paiement'] ?? null,
                    'utilisateur_id' => $_SESSION['user_id']
                ], false); // Le 'false' empêche une double mise à jour de la facture
            }


            // 4. Valider la transaction
            $this->db->commit();
           return $facture_id;

        } 
        catch (Exception $e) {
    // En cas d'erreur, annuler toutes les opérations
    // CORRECTION: On vérifie si une transaction est active avant de l'annuler
    if ($this->db->inTransaction()) {
        $this->db->rollBack();
    }
    error_log("Erreur dans creerFacture: " . $e->getMessage());
    return false;
}
    }
     /**
     * Crée un ticket de caisse POS, incluant les lignes et le paiement.
     * Cette fonction est optimisée pour les ventes rapides du point de vente.
     *
     * @param array $data_ticket Données générales du ticket (client, totaux, paiement).
     * @param array $items_panier Les articles du panier.
     * @return int|false L'ID du nouveau ticket si succès, false sinon.
     */
  public function creerTicketPos($data_ticket, $items_panier) {

    // NOUVEAU : Validation cruciale pour le mode multi-stock
    if (get_param('gestion_multi_stock') == '1' && empty($_SESSION['pos_emplacement_id'])) {
        throw new Exception("Aucun emplacement de vente n'a été sélectionné pour cette session POS.");
    }
    $emplacement_id = $_SESSION['pos_emplacement_id'] ?? null;

    try {
        $this->db->beginTransaction();

        $numero_document = genererProchainNumeroDocument('Ticket de Caisse');
        if ($numero_document == 'ERREUR-NUM') {
            throw new Exception("Erreur de génération du numéro de ticket.");
        }

        // Étape 1: Insérer l'enregistrement principal du ticket (inchangé)
        $sql_ticket = "INSERT INTO factures (
                            numero_facture, type_document, client_id, utilisateur_id, 
                            montant_ht, montant_tva, montant_timbre, montant_remise, cout_livraison,
                            montant_ttc, montant_paye, methode_paiement, reference_paiement,
                            statut_paiement, statut_livraison, adresse_livraison, notes
                        ) VALUES (
                            :numero_facture, :type_document, :client_id, :utilisateur_id,
                            :montant_ht, :montant_tva, :montant_timbre, :montant_remise, :cout_livraison,
                            :montant_ttc, :montant_paye, :methode_paiement, :reference_paiement,
                            :statut_paiement, :statut_livraison, :adresse_livraison, :notes
                        )";
        
        $stmt_ticket = $this->db->prepare($sql_ticket);
        
        // On retire 'livreur_id' du tableau des données à exécuter
        $stmt_ticket->execute([
            ':numero_facture'    => $numero_document,
            ':type_document'     => 'Ticket de Caisse',
            ':client_id'         => $data_ticket['client_id'],
            ':utilisateur_id'    => $data_ticket['utilisateur_id'],
            ':montant_ht'        => $data_ticket['montant_ht'],
            ':montant_tva'       => $data_ticket['montant_tva'],
            ':montant_timbre'    => $data_ticket['montant_timbre'],
            ':montant_remise'    => $data_ticket['montant_remise'],
            ':cout_livraison'    => $data_ticket['cout_livraison'],
            ':montant_ttc'       => $data_ticket['montant_ttc'],
            ':montant_paye'      => $data_ticket['montant_paye'],
            ':methode_paiement'  => $data_ticket['methode_paiement'],
            ':reference_paiement'=> $data_ticket['reference_paiement'],
            ':statut_paiement'   => $data_ticket['statut_paiement'],
            ':statut_livraison'  => $data_ticket['statut_livraison'],
            ':adresse_livraison' => $data_ticket['adresse_livraison'],
            ':notes'             => $data_ticket['notes']
            // ':livreur_id' a été retiré
        ]);
        
        $ticket_id = $this->db->lastInsertId();

        // Le reste de la fonction (insertion des lignes, mise à jour du stock) ne change pas.
          // MODIFIÉ : Ajout de `emplacement_id` dans la requête
        $sql_ligne = "INSERT INTO facture_lignes (facture_id, article_id, emplacement_id, designation, quantite, prix_unitaire_ht, cout_unitaire_ht, taux_tva) 
                      VALUES (:facture_id, :article_id, :emplacement_id, :designation, :quantite, :prix_unitaire_ht, :cout_unitaire_ht, :taux_tva)";
        $stmt_ligne = $this->db->prepare($sql_ligne);

       // $stmt_article_info = $this->db->prepare("SELECT prix_achat_ht, tva_taux FROM articles WHERE id = :id");

        foreach ($items_panier as $item) {
            // OPTIMISATION : Pas de requête SELECT dans la boucle
            $stmt_ligne->execute([
                ':facture_id'       => $ticket_id,
                ':article_id'       => $item['id'],
                ':emplacement_id'   => $emplacement_id, // <-- NOUVEAU : On enregistre l'emplacement source
                ':designation'      => $item['designation'],
                ':quantite'         => $item['qte'],
                ':prix_unitaire_ht' => $item['prix_vente_ht'],
                ':cout_unitaire_ht' => $item['prix_achat_ht'] ?? 0, // <-- OPTIMISÉ : On utilise les données du panier
                ':taux_tva'         => $item['tva_taux'] ?? 0
            ]);

         // MODIFIÉ : On utilise la méthode multi-stock "creerMouvement"
            $this->stockModel->creerMouvement([
                'article_id'     => $item['id'],
                'emplacement_id' => $emplacement_id, // <-- NOUVEAU : On spécifie d'où sort le stock
                'type_mouvement' => 'sortie_vente',
                'quantite'       => $item['qte'],
                'utilisateur_id' => $_SESSION['user_id'],
                'notes'          => 'Vente POS Ticket #' . $numero_document
            ]);
        }

            $this->db->commit();
        return $ticket_id;

    } catch (Exception $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
        error_log("Erreur dans creerTicketPos: " . $e->getMessage());
        return false;
    }
}

public function trouverFactureParId($id) {
        $sql = "SELECT f.*, t.nom_raison_sociale as client_nom
                FROM factures f
                LEFT JOIN tiers t ON f.client_id = t.id
                WHERE f.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        log("Facture ID {$id} récupérée par l'utilisateur ID {$_SESSION['user_id']}. date: " . date('Y-m-d H:i:s'));
    }

       /**
     * Finds all line items for a specific invoice or ticket.
     * @param int $facture_id The ID of the parent invoice/ticket.
     * @return array The list of line items.
     */
    public function trouverLignesParFactureId($facture_id) {
        $sql = "SELECT * FROM facture_lignes WHERE facture_id = :facture_id ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':facture_id' => $facture_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

}
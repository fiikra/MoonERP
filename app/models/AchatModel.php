<?php
// /app/models/AchatModel.php

class AchatModel {
    private $db;
    private $stockModel;
    private $achatModel;
    private $parametreModel;    

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
             $this->stockModel = new StockModel(); // On aura besoin du StockModel
   
    }

      /**
     * NOUVEAU: Méthode privée pour générer le prochain numéro de Bon de Commande (BC).
     */
    private function genererProchainNumeroBC() {
        $cle_format = 'format_numero_bc'; // Clé pour les Bons de Commande
        $cle_sequence = 'prochain_numero_bc';

        try {
            $stmt = $this->db->prepare("SELECT cle, valeur FROM parametres WHERE cle IN (:cle_format, :cle_sequence) FOR UPDATE");
            $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
            $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
                throw new Exception("Paramètres de numérotation manquants pour les Bons de Commande.");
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
            error_log("Erreur dans genererProchainNumeroBC: " . $e->getMessage());
            return 'ERREUR-NUM';
        }
    }

    /**
     * MODIFIÉ: Crée une commande fournisseur avec gestion de la TVA et du timbre.
     */
    public function creerCommande($data_commande, $lignes) {
        $this->db->beginTransaction();
        try {
            $numero_commande = $this->genererProchainNumeroBC();
            if ($numero_commande === 'ERREUR-NUM') {
                throw new Exception("Impossible de générer un numéro de commande.");
            }

          // CORRECTION: The placeholder for `montant_avance` is now clearer.
        $sql = "INSERT INTO commandes_fournisseurs (numero_commande, devis_id, fournisseur_id, utilisateur_id, montant_ht, montant_tva, montant_timbre, montant_avance, montant_ttc, statut, methode_paiement, reference_paiement, notes) 
                VALUES (:num, :devis_id, :fourn_id, :user_id, :ht, :tva, :timbre, :montant_avance, :ttc, :statut, :methode, :ref, :notes)";
        $stmt = $this->db->prepare($sql);
        
        // CORRECTION: The execute array now correctly maps the advance payment.
        $stmt->execute([
            ':num' => $numero_commande,
            ':devis_id' => $data_commande['devis_id'] ?? null,
            ':fourn_id' => $data_commande['fournisseur_id'],
            ':user_id' => $data_commande['utilisateur_id'],
            ':ht' => $data_commande['montant_ht'],
            ':tva' => $data_commande['montant_tva'],
            ':timbre' => $data_commande['montant_timbre'],
            ':montant_avance' => $data_commande['montant_paye'] ?? 0, // <-- The fix is here
            ':ttc' => $data_commande['montant_ttc'],
            ':statut' => $data_commande['statut'] ?? 'Validé',
            ':methode' => $data_commande['methode_paiement'],
            ':ref' => $data_commande['reference_paiement'],
            ':notes' => $data_commande['notes']
        ]);
        $commande_id = $this->db->lastInsertId();
        

            // ... (logique pour insérer les lignes de commande)
            foreach ($lignes as $ligne) {
                $sql_ligne = "INSERT INTO commande_lignes_fournisseurs (commande_id, article_id, designation, prix_achat_unitaire_ht, quantite_commandee, quantite_recue) 
                              VALUES (:commande_id, :article_id, :designation, :prix_ht, :quantite_commandee, 0)";
                $stmt_ligne = $this->db->prepare($sql_ligne);
               $stmt_ligne->execute([
    ':commande_id' => $commande_id,
    ':article_id' => $ligne['id'], // Correction : utiliser 'id'
    ':designation' => $ligne['designation'],
    ':prix_ht' => $ligne['prix_achat'], // Correction : utiliser 'prix_achat'
    ':quantite_commandee' => $ligne['quantite'] // Correction : utiliser 'quantite'
]);
            }

            $this->db->commit();
            return $commande_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur dans creerCommande: " . $e->getMessage());
            return false;
        }
    }


    public function supprimerCommande($commande_id) {
    $this->db->beginTransaction();
    try {
        // 1. Supprimer les lignes de la commande
        $stmt_lignes = $this->db->prepare("DELETE FROM commande_lignes_fournisseurs WHERE commande_id = :id");
        $stmt_lignes->execute([':id' => $commande_id]);

        // 2. Supprimer la commande elle-même
        $stmt_cmd = $this->db->prepare("DELETE FROM commandes_fournisseurs WHERE id = :id");
        $stmt_cmd->execute([':id' => $commande_id]);
        
        $this->db->commit();
        return true;
    } catch (Exception $e) {
        $this->db->rollBack();
        error_log("Erreur dans supprimerCommande: " . $e->getMessage());
        return false;
    }
}

    // NOUVELLE MÉTHODE à ajouter dans AchatModel.php
/**
 * Crée une commande fournisseur à partir d'un devis existant.
 */
public function creerCommandeDepuisDevis($devis, $lignes_devis) {
    $data_commande = [
        'devis_id' => $devis['id'], // <- AJOUTEZ CETTE LIGNE
        'fournisseur_id' => $devis['fournisseur_id'],
        'utilisateur_id' => $_SESSION['user_id'], // ou l'id de l'utilisateur actuel
        'montant_ht' => $devis['montant_ht'],
        'montant_tva' => $devis['montant_tva'],
        'montant_ttc' => $devis['montant_ttc'],
        'montant_timbre' => 0, // Le timbre s'applique au paiement, pas forcément ici
        'statut' => 'Validé', // Une commande issue d'un devis est directement validée
        'methode_paiement' => 'A Terme', // Valeur par défaut
        'reference_paiement' => null,
        'notes' => 'Commande générée à partir du devis #' . ($devis['numero_devis'] ?? $devis['id'])
    ];

    $lignes_commande = [];
    foreach ($lignes_devis as $ligne) {
        $lignes_commande[] = [
            'article_id' => $ligne['article_id'],
            'designation' => $ligne['designation'],
            'prix_achat_unitaire_ht' => $ligne['prix_achat_unitaire_ht'],
            'quantite_commandee' => $ligne['quantite']
        ];
    }

    // On appelle la méthode existante pour créer la commande
    return $this->creerCommande($data_commande, $lignes_commande);
}

    /**
     * Récupère toutes les commandes fournisseurs
     */
    public function listerToutesLesCommandes() {
        $sql = "SELECT c.*, t.nom_raison_sociale AS fournisseur_nom
                FROM commandes_fournisseurs c
                JOIN tiers t ON c.fournisseur_id = t.id
                ORDER BY c.date_commande DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

      public function listerLignesParCommandeId($commande_id) {
        // Cette requête joint la table des lignes de commande avec la table des articles
        // pour récupérer le nom (designation) de chaque article.
        $sql = "SELECT cl.*, a.designation, a.suivi_lot_serie
        FROM commande_lignes_fournisseurs cl
        JOIN articles a ON cl.article_id = a.id
        WHERE cl.commande_id = :commande_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':commande_id' => $commande_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

      /**
     * NOUVEAU: Trouve une commande par son ID.
     */
    public function trouverCommandeParId($id) {
        $sql = "SELECT c.*, t.nom_raison_sociale AS fournisseur_nom FROM commandes_fournisseurs c JOIN tiers t ON c.fournisseur_id = t.id WHERE c.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

   
/**
   

 * Enregistre un nouvel événement de réception (Bon de Réception) et met à jour les stocks.
 * @param int $commande_id ID de la commande concernée
 * @param array $data_reception Données générales de la réception (ref, notes)
 * @param array $lignes_recues Tableau des lignes d'articles reçus
 * @param int $utilisateur_id ID de l'utilisateur qui effectue la réception
 * @return bool True si succès
 */
public function enregistrerNouvelleReception($commande_id, $data_reception, $lignes_recues, $utilisateur_id) {
    $this->db->beginTransaction();
    try {
        // 1. Créer l'en-tête du Bon de Réception
        $sql_reception = "INSERT INTO receptions_fournisseurs (commande_id, utilisateur_id, reference_livraison, notes)
                          VALUES (:cid, :uid, :ref, :notes)";
        $stmt_reception = $this->db->prepare($sql_reception);
        $stmt_reception->execute([
            ':cid' => $commande_id,
            ':uid' => $utilisateur_id,
            ':ref' => $data_reception['reference_livraison'],
            ':notes' => $data_reception['notes']
        ]);
        $reception_id = $this->db->lastInsertId();

        // 2. Traiter chaque ligne d'article reçue
        foreach ($lignes_recues as $commande_ligne_id => $ligne_data) {
            $qte_recue = (int)($ligne_data['quantite_recue'] ?? 0);

            if ($qte_recue > 0) {
                // 2a. Insérer la ligne de réception détaillée
                $sql_ligne = "INSERT INTO reception_lignes (reception_id, commande_ligne_id, article_id, quantite_recue, numero_lot, date_peremption)
                              VALUES (:rid, :clid, :aid, :qte, :lot, :dluo)";
                $stmt_ligne = $this->db->prepare($sql_ligne);
                $stmt_ligne->execute([
                    ':rid' => $reception_id,
                    ':clid' => $commande_ligne_id,
                    ':aid' => $ligne_data['article_id'],
                    ':qte' => $qte_recue,
                    ':lot' => ($ligne_data['suivi_lot_serie'] && !empty($ligne_data['numero_lot'])) ? $ligne_data['numero_lot'] : null,
                    ':dluo' => ($ligne_data['suivi_lot_serie'] && !empty($ligne_data['date_peremption'])) ? $ligne_data['date_peremption'] : null
                ]);

                // 2b. Mettre à jour la quantité totale reçue sur la ligne de commande initiale
                $sql_update_cmd_ligne = "UPDATE commande_lignes_fournisseurs 
                                         SET quantite_recue = quantite_recue + :qte 
                                         WHERE id = :clid";
                $stmt_update_cmd_ligne = $this->db->prepare($sql_update_cmd_ligne);
                $stmt_update_cmd_ligne->execute([':qte' => $qte_recue, ':clid' => $commande_ligne_id]);

                // 2c. Enregistrer le mouvement de stock (comme avant)
                // 2c. MODIFIED: Record the stock movement with location, lot, and expiration info
                    $this->stockModel->creerMouvement([
                        'article_id' => $ligne_data['article_id'],
                        'emplacement_id' => $ligne_data['emplacement_id'] ?? null, // <-- NEW
                        'type_mouvement' => 'entree',
                        'quantite' => $qte_recue,
                        'utilisateur_id' => $utilisateur_id,
                        'numero_lot' => $ligne_data['numero_lot'] ?? null, // <-- NEW
                        'date_peremption' => $ligne_data['date_peremption'] ?? null, // <-- NEW
                        'notes' => "Réception BL#{$data_reception['reference_livraison']} / Commande ID: {$commande_id}"
                    ]);
            }
        }

        // 3. Mettre à jour le statut de la commande globale
        $this->mettreAJourStatutCommande($commande_id);

        $this->db->commit();
        return true;

    } catch (Exception $e) {
        $this->db->rollBack();
        error_log("Erreur dans enregistrerNouvelleReception: " . $e->getMessage());
        return false;
    }
}

/**
 * Méthode privée pour recalculer et mettre à jour le statut d'une commande
 * après une opération de réception.
 */
private function mettreAJourStatutCommande($commande_id) {
    // Récupérer le total commandé et le total reçu pour toutes les lignes
    $sql = "SELECT SUM(quantite_commandee) as total_commande, SUM(quantite_recue) as total_recu
            FROM commande_lignes_fournisseurs
            WHERE commande_id = :cid";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':cid' => $commande_id]);
    $totaux = $stmt->fetch();

    $nouveau_statut = 'Commandé';
    if ($totaux['total_recu'] > 0) {
        if ($totaux['total_recu'] >= $totaux['total_commande']) {
            $nouveau_statut = 'Reçu';
        } else {
            $nouveau_statut = 'Reçu Partiellement';
        }
    }
    
    $sql_update = "UPDATE commandes_fournisseurs SET statut = :statut WHERE id = :cid";
    $stmt_update = $this->db->prepare($sql_update);
    $stmt_update->execute([':statut' => $nouveau_statut, ':cid' => $commande_id]);
}


/**
 * Récupère la liste des réceptions (en-têtes) pour une commande donnée.
 */
public function listerReceptionsParCommandeId($commande_id) {
    $sql = "SELECT r.*, u.nom_complet as utilisateur_nom 
            FROM receptions_fournisseurs r
            JOIN utilisateurs u ON r.utilisateur_id = u.id
            WHERE r.commande_id = :commande_id 
            ORDER BY r.date_reception DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':commande_id' => $commande_id]);
    return $stmt->fetchAll();
}

/**
 * Change le statut d'une commande.
 * @param int $commande_id L'ID de la commande.
 * @param string $nouveau_statut Le nouveau statut à appliquer.
 * @return bool True si succès.
 */
public function changerStatutCommande($commande_id, $nouveau_statut) {
    $sql = "UPDATE commandes_fournisseurs SET statut = :statut WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':statut' => $nouveau_statut, ':id' => $commande_id]);
}
    
}
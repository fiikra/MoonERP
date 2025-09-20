<?php
// /app/models/AvoirFournisseurModel.php

class AvoirFournisseurModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }



   private function genererProchainNumeroAvoir() {
    $cle_format = 'format_numero_av';
    $cle_sequence = 'prochain_numero_avoir';
    $transactionInitieeIci = false; // Indicateur de transaction locale

    try {
        // On ne démarre une transaction que si aucune n'est déjà active
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $transactionInitieeIci = true;
        }

        $stmt = $this->db->prepare("SELECT cle, valeur FROM parametres WHERE cle IN (:cle_format, :cle_sequence) FOR UPDATE");
        $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
            throw new Exception("Paramètres de numérotation manquants pour les Avoirs Fournisseur.");
        }
        
        $format = $params[$cle_format];
        $sequence = (int)$params[$cle_sequence];

        $stmt_update = $this->db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
        $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

        // On ne valide la transaction que si on l'a démarrée dans cette fonction
        if ($transactionInitieeIci) {
            $this->db->commit();
        }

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
            '{NN}' => str_pad($sequence, 2, '0', STR_PAD_LEFT)
        ];
        
        return str_replace(array_keys($remplacements), array_values($remplacements), $format);

    } catch (Exception $e) {
        // On n'annule la transaction que si on l'a démarrée ici
        if ($transactionInitieeIci) {
            $this->db->rollBack();
        }
        // On propage l'erreur pour que la fonction parente (creerAvoir) puisse l'annuler aussi
        error_log("Erreur dans genererProchainNumeroAvoir: " . $e->getMessage());
        throw $e; 
    }
}



public function listerTousLesAvoirs() {
    $sql = "SELECT av.*, t.nom_raison_sociale AS fournisseur_nom, f.numero_facture AS facture_numero
            FROM avoirs_fournisseurs av
            JOIN tiers t ON av.fournisseur_id = t.id
            JOIN factures_fournisseurs f ON av.facture_id = f.id
            ORDER BY av.date_avoir DESC";
    return $this->db->query($sql)->fetchAll();
}



public function trouverAvoirParId($avoir_id) {
    $sql = "SELECT 
                av.*, 
                t.nom_raison_sociale AS fournisseur_nom, 
                f.numero_facture AS facture_numero,
                f.methode_paiement AS facture_methode_paiement, -- LIGNE AJOUTÉE
                c.id AS commande_id,
                c.numero_commande
            FROM avoirs_fournisseurs av
            JOIN tiers t ON av.fournisseur_id = t.id
            JOIN factures_fournisseurs f ON av.facture_id = f.id
            JOIN commandes_fournisseurs c ON f.commande_id = c.id
            WHERE av.id = :id";
            
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $avoir_id]);
    return $stmt->fetch();
}

public function listerLignesParAvoirId($avoir_id) {
    $sql = "SELECT * FROM avoirs_fournisseurs_lignes WHERE avoir_id = :id";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $avoir_id]);
    return $stmt->fetchAll();
}
    /**
     * Procédure complète de création d'un avoir fournisseur.
     * C'est une transaction : tout réussit, ou tout est annulé.
     */
    public function creerAvoir($data_avoir, $lignes, $ajuster_stock) {
        $this->db->beginTransaction();
        try {


             // Étape 1 : Générer le prochain numéro d'avoir
        $numero_avoir = $this->genererProchainNumeroAvoir();
        if ($numero_avoir === 'ERREUR-NUM') {
            throw new Exception("Impossible de générer un numéro d'avoir.");
        }
        // On ajoute le numéro généré aux données à insérer
        $data_avoir[':numero_avoir'] = $numero_avoir;

            // Étape 1 : Enregistrer l'en-tête de l'avoir
           $sql_avoir = "INSERT INTO avoirs_fournisseurs (facture_id, fournisseur_id, utilisateur_id, numero_avoir, date_avoir, montant_ht, montant_tva, montant_timbre, montant_ttc, raison)
                      VALUES (:facture_id, :fournisseur_id, :utilisateur_id, :numero_avoir, :date_avoir, :montant_ht, :montant_tva, :montant_timbre, :montant_ttc, :raison)";
            $stmt_avoir = $this->db->prepare($sql_avoir);
            $stmt_avoir->execute($data_avoir);
            $avoir_id = $this->db->lastInsertId();

            // Étape 2 : Enregistrer les lignes de l'avoir et préparer les mouvements de stock
            $sql_ligne = "INSERT INTO avoirs_fournisseurs_lignes (avoir_id, article_id, designation, quantite, prix_unitaire_ht, total_ht)
                          VALUES (:avoir_id, :article_id, :designation, :quantite, :prix, :total)";
            $stmt_ligne = $this->db->prepare($sql_ligne);

            $stockModel = new StockModel(); // Pour l'ajustement du stock

            foreach ($lignes as $ligne) {
                if ($ligne['quantite'] > 0) {
                    $total_ht_ligne = $ligne['quantite'] * $ligne['prix'];
                    $stmt_ligne->execute([
                        ':avoir_id' => $avoir_id,
                        ':article_id' => $ligne['article_id'],
                        ':designation' => $ligne['designation'],
                        ':quantite' => $ligne['quantite'],
                        ':prix' => $ligne['prix'],
                        ':total' => $total_ht_ligne
                    ]);

                    // Étape 3 (Conditionnelle) : Si c'est un retour de marchandise, ajuster le stock
                    if ($ajuster_stock) {
                        $stockModel->creerMouvement([
                            'article_id' => $ligne['article_id'],
                            'type_mouvement' => 'retour_fournisseur', // Mouvement de SORTIE
                            'quantite' => $ligne['quantite'],
                            'utilisateur_id' => $data_avoir[':utilisateur_id'],
                            'notes' => "Retour sur avoir fournisseur #" . $data_avoir[':numero_avoir']
                        ], false); // false pour ne pas gérer la transaction ici
                    }
                }
            }
            

            // Étape 4 : Mettre à jour le solde du fournisseur
            // Un avoir fournisseur réduit notre dette, c'est un crédit pour nous.
            $tiersModel = new TiersModel();
            // On ajoute le montant de l'avoir au solde (si le solde est négatif, il se rapprochera de zéro)
            $tiersModel->mettreAJourSoldeCredit($data_avoir[':fournisseur_id'], $data_avoir[':montant_ttc']);

            $this->db->commit();
            return $avoir_id;

        } catch (Exception $e) {
            // En cas d'erreur à n'importe quelle étape, tout est annulé.
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Erreur dans creerAvoir fournisseur: " . $e->getMessage());
            return false;
        }
    }


    public function getQuantitesDejaCrediteesParFacture($facture_id) {
    $sql = "SELECT afl.article_id, SUM(afl.quantite) as total_credite
            FROM avoirs_fournisseurs_lignes afl
            JOIN avoirs_fournisseurs af ON afl.avoir_id = af.id
            WHERE af.facture_id = :facture_id
            GROUP BY afl.article_id";
            
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':facture_id' => $facture_id]);
    
    // Transforme le résultat en un tableau associatif [article_id => total_credite]
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
    public function listerAvoirsParFactureId($facture_id) {
    $sql = "SELECT * FROM avoirs_fournisseurs WHERE facture_id = :fid ORDER BY date_avoir DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':fid' => $facture_id]);
    return $stmt->fetchAll();
}
    public function listerAvoirsParCommandeId($commande_id) {
    $sql = "SELECT av.*
            FROM avoirs_fournisseurs av
            JOIN factures_fournisseurs f ON av.facture_id = f.id
            WHERE f.commande_id = :commande_id
            ORDER BY av.date_avoir DESC";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':commande_id' => $commande_id]);
    return $stmt->fetchAll();
}
}
<?php
// /app/models/AvoirModel.php


class AvoirModel {
    private $db;
    // MODIFIED: Declare properties for other models
    private $stockModel;
    private $tiersModel;
    private $parametreModel;
    private $factureModel;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        // MODIFIED: Instantiate models here and assign to properties
        $this->stockModel = new StockModel();
        $this->tiersModel = new TiersModel();
        $this->parametreModel = new ParametreModel();
        $this->factureModel = new FactureModel();
    }


      private function genererProchainNumero() {
        $cle_format = 'format_numero_av';
        $cle_sequence = 'prochain_numero_avoir';

        try {
            // Utilise la connexion de la classe: $this->db
            $stmt = $this->db->prepare("SELECT cle, valeur FROM parametres WHERE cle IN (:cle_format, :cle_sequence) FOR UPDATE");
            $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
            $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
                throw new Exception("Paramètres de numérotation manquants pour les Avoirs.");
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
            error_log("Erreur dans genererProchainNumero: " . $e->getMessage());
            return 'ERREUR-NUM';
        }
    }

    /**
     * Crée un avoir, ajuste le stock et le solde client.
     * C'est l'opération la plus critique du module.
     */
   

  public function creerAvoir($facture_originale_id, $lignes_retournees, $notes, $utilisateur_id, $emplacement_id = null) {
        // MODIFIED: No longer need to instantiate models here
        $facture_originale = $this->factureModel->trouverFactureParId($facture_originale_id);
        if (!$facture_originale) return false;

        try {
            $this->db->beginTransaction();

            $taux_tva_defaut = (float)$this->parametreModel->getParametre('taux_tva_defaut') ?? 19;
            $total_ht_avoir = 0;
            $total_tva_avoir = 0;
            $lignes_pour_insertion = [];
            // ... (Calculation logic is fine) ...
            foreach ($lignes_retournees as $ligne) {
                if (isset($ligne['quantite_retournee']) && $ligne['quantite_retournee'] > 0) {
                    $total_ligne_ht = (float)$ligne['prix_unitaire_ht'] * (int)$ligne['quantite_retournee'];
                    $total_ht_avoir += $total_ligne_ht;
                    if ($facture_originale['type_document'] === 'Facture') {
                        $tva_ligne = $total_ligne_ht * ($taux_tva_defaut / 100);
                        $total_tva_avoir += $tva_ligne;
                    }
                    $lignes_pour_insertion[] = $ligne;
                }
            }
            if (empty($lignes_pour_insertion)) throw new Exception("Aucun article sélectionné pour le retour.");
            $timbre_avoir = 0;
            if ($facture_originale['type_document'] === 'Facture' && (float)$facture_originale['montant_timbre'] > 0) {
                $timbre_avoir = (float)$facture_originale['montant_timbre'];
            }
            $total_ttc_avoir = $total_ht_avoir + $total_tva_avoir + $timbre_avoir;

            $numero_avoir = $this->genererProchainNumero();
            if ($numero_avoir === 'ERREUR-NUM') {
                throw new Exception("Impossible de générer un numéro d'avoir.");
            }
            
            $sql_avoir = "INSERT INTO factures_avoir (facture_originale_id, numero_avoir, client_id, montant_ht, montant_tva, montant_timbre, montant_ttc, notes, utilisateur_id)
                          VALUES (:facture_id, :num, :client_id, :ht, :tva, :timbre, :ttc, :notes, :user_id)";
            $stmt_avoir = $this->db->prepare($sql_avoir);
            $stmt_avoir->execute([
                ':facture_id' => $facture_originale_id, ':num' => $numero_avoir, ':client_id' => $facture_originale['client_id'],
                ':ht' => $total_ht_avoir, ':tva' => $total_tva_avoir, ':timbre' => $timbre_avoir, ':ttc' => $total_ttc_avoir,
                ':notes' => $notes, ':user_id' => $utilisateur_id
            ]);
            $avoir_id = $this->db->lastInsertId();
            
            $sql_ligne = "INSERT INTO facture_avoir_lignes (avoir_id, article_id, designation, quantite_retournee, prix_unitaire_ht, remis_en_stock)
                          VALUES (:avoir_id, :article_id, :designation, :quantite, :prix, :stock)";
            $stmt_ligne = $this->db->prepare($sql_ligne);

            foreach ($lignes_pour_insertion as $ligne) {
                $remis_en_stock = isset($ligne['remis_en_stock']) ? 1 : 0;
                $stmt_ligne->execute([
                    ':avoir_id' => $avoir_id, ':article_id' => $ligne['article_id'], ':designation' => $ligne['designation'],
                    ':quantite' => $ligne['quantite_retournee'],
                    // MODIFIED: Removed the invalid parameter that caused the SQL error
                    ':prix' => $ligne['prix_unitaire_ht'], ':stock' => $remis_en_stock
                ]);
                
                if ($remis_en_stock) {
                    // MODIFIED: Use the class property $this->stockModel
                    $this->stockModel->creerMouvement([
                        'article_id' => $ligne['article_id'], 'type_mouvement' => 'retour_client',
                        'quantite' => $ligne['quantite_retournee'], 'utilisateur_id' => $utilisateur_id,
                        'emplacement_id' => $emplacement_id, // MODIFIED: Added the missing emplacement_id
                        'notes' => "Retour pour Avoir #$numero_avoir"
                    ]);
                }
            }

            if ($facture_originale['client_id']) {
                // MODIFIED: Use the class property $this->tiersModel
                $this->tiersModel->mettreAJourSoldeCredit($facture_originale['client_id'], -$total_ttc_avoir);
            }

            $this->db->commit();
            return $avoir_id;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log("Erreur dans creerAvoir: " . $e->getMessage());
            return false;
        }
    }
    

    public function listerTousLesAvoirs() {
        $sql = "SELECT av.*, f.numero_facture as num_fact_orig, t.nom_raison_sociale as client_nom
                FROM factures_avoir av
                JOIN factures f ON av.facture_originale_id = f.id
                LEFT JOIN tiers t ON av.client_id = t.id
                ORDER BY av.date_avoir DESC";
        return $this->db->query($sql)->fetchAll();
    }
  public function trouverAvoirParId($avoir_id) {
    $sql = "SELECT 
                av.*, 
                f.numero_facture as num_fact_orig, 
                t.nom_raison_sociale as client_nom, 
                u.nom_complet as utilisateur_nom -- MODIFIÉ ICI
            FROM factures_avoir av
            JOIN factures f ON av.facture_originale_id = f.id
            JOIN utilisateurs u ON av.utilisateur_id = u.id
            LEFT JOIN tiers t ON av.client_id = t.id
            WHERE av.id = :id";
            
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $avoir_id]);
    return $stmt->fetch();
}
 
    public function trouverAvoirsParFactureId($facture_id) {
        $sql = "SELECT * FROM factures_avoir WHERE facture_originale_id = :facture_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':facture_id' => $facture_id]);
        return $stmt->fetchAll();
    }

public function listerLignesParAvoirId($avoir_id) {
    $sql = "SELECT * FROM facture_avoir_lignes WHERE avoir_id = :id";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $avoir_id]);
    return $stmt->fetchAll();
}


}
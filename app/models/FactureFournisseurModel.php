<?php
// /app/models/FactureFournisseurModel.php

class FactureFournisseurModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Enregistre une nouvelle facture fournisseur dans la base de données.
     */
    public function creerFacture($data) {

          $numero_facture = $this->genererProchainNumeroFacture();
    // L'ajouter aux données à insérer
    $data[':num'] = $numero_facture;
         $sql = "INSERT INTO factures_fournisseurs 
                (commande_id, fournisseur_id, utilisateur_id, numero_facture, date_facture, montant_ht, montant_timbre, montant_tva, montant_ttc, chemin_fichier_pdf, date_echeance, montant_paye)
            VALUES 
                (:cid, :fid, :uid, :num, :datef, :ht, :timbre, :tva, :ttc, :pdf, :echeance, :montant_paye_initial)";
    
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
    }

    /**
     * Récupère toutes les factures associées à une commande spécifique.
     */
public function listerFacturesParCommandeId($commande_id) {
    $sql = "SELECT f.*, u.nom_complet as utilisateur_nom,
            -- MODIFIÉ : On calcule la SOMME et on récupère l'ID, comme dans l'autre fonction
            (SELECT SUM(montant_ttc) FROM avoirs_fournisseurs WHERE facture_id = f.id) as avoirs_total,
            (SELECT id FROM avoirs_fournisseurs WHERE facture_id = f.id LIMIT 1) as avoir_id
            FROM factures_fournisseurs f
            JOIN utilisateurs u ON f.utilisateur_id = u.id
            WHERE f.commande_id = :cid 
            ORDER BY f.date_facture DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':cid' => $commande_id]);
    return $stmt->fetchAll();
}
public function listerToutesLesFactures() {
    $sql = "SELECT 
                f.*, 
                t.nom_raison_sociale AS fournisseur_nom, 
                c.numero_commande,
                (SELECT SUM(montant_ttc) FROM avoirs_fournisseurs WHERE facture_id = f.id) as avoirs_total,
                (SELECT id FROM avoirs_fournisseurs WHERE facture_id = f.id LIMIT 1) as avoir_id
            FROM 
                factures_fournisseurs f
            JOIN 
                tiers t ON f.fournisseur_id = t.id
            JOIN 
                commandes_fournisseurs c ON f.commande_id = c.id
            ORDER BY 
                f.date_facture DESC";
            
    return $this->db->query($sql)->fetchAll();
}


public function trouverFactureParId($id) {
    $sql = "SELECT 
                f.*, 
                t.nom_raison_sociale AS fournisseur_nom,
                c.montant_avance,
                c.numero_commande -- <-- LIGNE AJOUTÉE ICI
            FROM factures_fournisseurs f
            JOIN tiers t ON f.fournisseur_id = t.id
            LEFT JOIN commandes_fournisseurs c ON f.commande_id = c.id
            WHERE f.id = :id";
            
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

public function changerStatutFacture($id, $statut) {
    $stmt = $this->db->prepare("UPDATE factures_fournisseurs SET statut = :statut WHERE id = :id");
    return $stmt->execute([':statut' => $statut, ':id' => $id]);
}


private function genererProchainNumeroFacture() {
    $cle_format = 'format_numero_facture_fournisseur';
    $cle_sequence = 'prochain_numero_facture_fournisseur';
    $transactionInitieeIci = false;

    try {
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $transactionInitieeIci = true;
        }

        $stmt = $this->db->prepare("SELECT cle, valeur FROM parametres WHERE cle IN (:cle_format, :cle_sequence) FOR UPDATE");
        $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
            throw new Exception("Paramètres de numérotation manquants pour les Factures Fournisseur.");
        }
        
        $format = $params[$cle_format];
        $sequence = (int)$params[$cle_sequence];

        $stmt_update = $this->db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
        $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

        if ($transactionInitieeIci) {
            $this->db->commit();
        }

        $remplacements = [
            '{YYYY}' => date('Y'), '{YY}' => date('y'),
            '{NNNNN}' => str_pad($sequence, 5, '0', STR_PAD_LEFT),
            '{NNNN}' => str_pad($sequence, 4, '0', STR_PAD_LEFT),
            '{NNN}' => str_pad($sequence, 3, '0', STR_PAD_LEFT)
        ];
        
        return str_replace(array_keys($remplacements), array_values($remplacements), $format);

    } catch (Exception $e) {
        if ($transactionInitieeIci) {
            $this->db->rollBack();
        }
        error_log("Erreur dans genererProchainNumeroFacture: " . $e->getMessage());
        throw $e;
    }
}


/**
 * NOUVELLE FONCTION
 * Vérifie toutes les factures qui ne sont pas "Payée" et met à jour leur statut
 * si les conditions financières (paiements, avoirs) sont remplies.
 * @return int Le nombre de factures mises à jour.
 */
public function verifierEtMettreAJourTousLesStatuts() {
    // Étape 1: Sélectionner toutes les factures pertinentes
    // On prend celles qui ne sont pas "Payée" et qui sont "Vérifiée" ou "Approuvée"
    $sql = "SELECT 
                f.id,
                f.statut AS statut_actuel,
                f.montant_ttc,
                f.montant_paye,
                c.montant_avance,
                (SELECT SUM(af.montant_ttc) FROM avoirs_fournisseurs af WHERE af.facture_id = f.id) as avoirs_total
            FROM 
                factures_fournisseurs f
            LEFT JOIN 
                commandes_fournisseurs c ON f.commande_id = c.id
            WHERE 
                f.statut NOT IN ('Payée', 'Annulée')";
    
    $factures_a_verifier = $this->db->query($sql)->fetchAll();
    
    $compteur_maj = 0;

    // Étape 2: Parcourir chaque facture et appliquer la logique de statut
    foreach ($factures_a_verifier as $facture) {
        // --- On réplique exactement votre logique de calcul ---
        $total_deja_paye = ($facture['montant_paye'] ?? 0) + ($facture['montant_avance'] ?? 0);
        $solde_apres_avoirs = ($facture['montant_ttc'] ?? 0) - ($facture['avoirs_total'] ?? 0);
        
        $nouveau_statut = 'Non Payée'; // Statut par défaut
        if ($total_deja_paye > 0) {
            if ($total_deja_paye >= ($solde_apres_avoirs - 0.01)) {
                $nouveau_statut = 'Payée';
            } else {
                $nouveau_statut = 'Payée Partiellement';
            }
        }
        // --- Fin de la logique de calcul ---

        // Étape 3: Mettre à jour la base de données UNIQUEMENT si le statut a changé
        if ($nouveau_statut !== $facture['statut_actuel']) {
            if ($this->changerStatutFacture($facture['id'], $nouveau_statut)) {
                $compteur_maj++;
            }
        }
    }
    
    return $compteur_maj;
}
}
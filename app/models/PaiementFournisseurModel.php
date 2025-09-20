<?php
// /app/models/PaiementFournisseurModel.php

class PaiementFournisseurModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Enregistre un paiement pour une facture fournisseur et met à jour les soldes.
     * Opération transactionnelle pour garantir l'intégrité des données.
     */
    public function enregistrerPaiement($data) {
        $this->db->beginTransaction();
        try {
            // Étape 1 : Enregistrer le versement dans l'historique des paiements
            $sql_paiement = "INSERT INTO paiements_fournisseurs (facture_id, utilisateur_id, date_paiement, montant, methode_paiement, reference_paiement, notes)
                             VALUES (:facture_id, :utilisateur_id, :date_paiement, :montant, :methode, :reference, :notes)";
            $stmt_paiement = $this->db->prepare($sql_paiement);
            $stmt_paiement->execute([
                ':facture_id' => $data['facture_id'],
                ':utilisateur_id' => $data['utilisateur_id'],
                ':date_paiement' => $data['date_paiement'],
                ':montant' => $data['montant'],
                ':methode' => $data['methode_paiement'],
                ':reference' => $data['reference_paiement'],
                ':notes' => $data['notes']
            ]);

            // Étape 2 : Mettre à jour la facture (montant payé et statut)
            // On récupère d'abord le total TTC de la facture
            $stmt_facture = $this->db->prepare("SELECT montant_ttc, fournisseur_id FROM factures_fournisseurs WHERE id = :id");
            $stmt_facture->execute([':id' => $data['facture_id']]);
            $facture = $stmt_facture->fetch();
            
            $stmt_update = $this->db->prepare("UPDATE factures_fournisseurs SET montant_paye = montant_paye + :montant WHERE id = :id");
            $stmt_update->execute([':montant' => $data['montant'], ':id' => $data['facture_id']]);
            
            // On vérifie si la facture est maintenant soldée
            $nouveau_montant_paye = $this->db->query("SELECT montant_paye FROM factures_fournisseurs WHERE id = {$data['facture_id']}")->fetchColumn();
            if ($nouveau_montant_paye >= $facture['montant_ttc']) {
                $this->db->prepare("UPDATE factures_fournisseurs SET statut = 'Payée' WHERE id = :id")->execute([':id' => $data['facture_id']]);
            } else {
                 $this->db->prepare("UPDATE factures_fournisseurs SET statut = 'Payée Partiellement' WHERE id = :id")->execute([':id' => $data['facture_id']]);
            }

            // Étape 3 : Mettre à jour le solde du fournisseur
            $tiersModel = new TiersModel();
            // Payer un fournisseur diminue notre crédit (ou augmente notre dette si le solde est positif)
            $tiersModel->mettreAJourSoldeCredit($facture['fournisseur_id'], -$data['montant']);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur dans enregistrerPaiement Fournisseur: " . $e->getMessage());
            return false;
        }
    }

    /**
 * Récupère l'historique de tous les paiements pour une facture fournisseur.
 */
public function listerPaiementsParFactureId($facture_id) {
    $sql = "SELECT p.*, u.nom_complet as utilisateur_nom
            FROM paiements_fournisseurs p
            JOIN utilisateurs u ON p.utilisateur_id = u.id
            WHERE p.facture_id = :facture_id
            ORDER BY p.date_paiement DESC";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':facture_id' => $facture_id]);
    return $stmt->fetchAll();
}

 public function listerPaiementsParFournisseurId($fournisseur_id) {
        $sql = "SELECT 
                    p.id,
                    p.date_paiement,
                    p.montant,
                    p.methode_paiement,
                    f.id as facture_id,
                    f.numero_facture
                FROM 
                    paiements_fournisseurs p
                JOIN 
                    factures_fournisseurs f ON p.facture_id = f.id
                WHERE 
                    f.fournisseur_id = :fournisseur_id
                ORDER BY 
                    p.date_paiement DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':fournisseur_id' => $fournisseur_id]);
        return $stmt->fetchAll();
    }


    public function trouverPaiementParId($paiement_id) {
    $sql = "SELECT 
                p.*,
                f.numero_facture,
                f.fournisseur_id,
                t.nom_raison_sociale as fournisseur_nom,
                u.nom_complet as utilisateur_nom
            FROM 
                paiements_fournisseurs p
            JOIN 
                factures_fournisseurs f ON p.facture_id = f.id
            JOIN 
                tiers t ON f.fournisseur_id = t.id
            JOIN 
                utilisateurs u ON p.utilisateur_id = u.id
            WHERE 
                p.id = :paiement_id";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':paiement_id' => $paiement_id]);
    return $stmt->fetch();
}
}
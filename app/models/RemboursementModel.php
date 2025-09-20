<?php
class RemboursementModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function creerRemboursement($data) {
        $tiersModel = new TiersModel();
        try {
            $this->db->beginTransaction();

            // 1. Enregistrer le remboursement
            $sql = "INSERT INTO remboursements (avoir_id, client_id, montant, methode_remboursement, reference, utilisateur_id)
                    VALUES (:avoir_id, :client_id, :montant, :methode, :ref, :user_id)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':avoir_id' => $data['avoir_id'],
                ':client_id' => $data['client_id'],
                ':montant' => $data['montant'],
                ':methode' => $data['methode'],
                ':ref' => $data['reference'],
                ':user_id' => $data['utilisateur_id']
            ]);

            // 2. Mettre à jour le solde du client.
            // On augmente sa "dette" pour annuler le crédit.
            $tiersModel->mettreAJourSoldeCredit($data['client_id'], $data['montant']);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

     public function listerTousLesRemboursements() {
        $sql = "SELECT 
                    r.*,
                    t.nom_raison_sociale AS client_nom,
                    av.numero_avoir,
                    f.numero_facture AS numero_facture_originale,
                    u.nom_complet AS utilisateur_nom
                FROM remboursements r
                JOIN tiers t ON r.client_id = t.id
                JOIN factures_avoir av ON r.avoir_id = av.id
                JOIN factures f ON av.facture_originale_id = f.id
                JOIN utilisateurs u ON r.utilisateur_id = u.id
                ORDER BY r.date_remboursement DESC";
        
        return $this->db->query($sql)->fetchAll();
    }
}
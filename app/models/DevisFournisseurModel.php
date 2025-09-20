<?php
// /app/models/DevisFournisseurModel.php

class DevisFournisseurModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée un nouveau devis fournisseur avec ses lignes.
     */
    public function creerDevis($data_devis, $lignes) {
        $this->db->beginTransaction();
        try {
            $sql = "INSERT INTO devis_fournisseurs (fournisseur_id, utilisateur_id, date_devis, date_validite, montant_ht, montant_tva, montant_ttc, notes) 
                    VALUES (:fourn_id, :user_id, :date_d, :date_v, :ht, :tva, :ttc, :notes)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':fourn_id' => $data_devis['fournisseur_id'],
                ':user_id' => $data_devis['utilisateur_id'],
                ':date_d' => $data_devis['date_devis'],
                ':date_v' => $data_devis['date_validite'],
                ':ht' => $data_devis['montant_ht'],
                ':tva' => $data_devis['montant_tva'],
                ':ttc' => $data_devis['montant_ttc'],
                ':notes' => $data_devis['notes']
            ]);
            $devis_id = $this->db->lastInsertId();

            // Insérer les lignes du devis
            $sql_ligne = "INSERT INTO devis_fournisseurs_lignes (devis_id, article_id, designation, prix_achat_unitaire_ht, quantite) 
                          VALUES (:devis_id, :article_id, :designation, :prix_ht, :quantite)";
            $stmt_ligne = $this->db->prepare($sql_ligne);
            foreach ($lignes as $ligne) {
                $stmt_ligne->execute([
                    ':devis_id' => $devis_id,
                    ':article_id' => $ligne['id'],
                    ':designation' => $ligne['designation'],
                    ':prix_ht' => $ligne['prix_achat'],
                    ':quantite' => $ligne['quantite']
                ]);
            }

            $this->db->commit();
            return $devis_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur dans creerDevis: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Trouve un devis par son ID.
     */
    public function trouverDevisParId($id) {
        $sql = "SELECT d.*, t.nom_raison_sociale AS fournisseur_nom 
                FROM devis_fournisseurs d 
                JOIN tiers t ON d.fournisseur_id = t.id 
                WHERE d.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Récupère les lignes d'un devis spécifique.
     */
    public function listerLignesParDevisId($devis_id) {
        $sql = "SELECT * FROM devis_fournisseurs_lignes WHERE devis_id = :devis_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':devis_id' => $devis_id]);
        return $stmt->fetchAll();
    }

    /**
     * Change le statut d'un devis (ex: 'Accepté', 'Refusé').
     */
    public function changerStatut($devis_id, $statut) {
        $sql = "UPDATE devis_fournisseurs SET statut = :statut WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':statut' => $statut, ':id' => $devis_id]);
    }



    /**
 * Récupère tous les devis fournisseurs avec le nom du fournisseur.
 */
public function listerTousLesDevis() {
    $sql = "SELECT d.*, t.nom_raison_sociale AS fournisseur_nom
            FROM devis_fournisseurs d
            JOIN tiers t ON d.fournisseur_id = t.id
            ORDER BY d.date_devis DESC";
    $stmt = $this->db->query($sql);
    return $stmt->fetchAll();
}

public function supprimerDevis($devis_id) {
    $this->db->beginTransaction();
    try {
        $this->db->prepare("DELETE FROM devis_fournisseurs_lignes WHERE devis_id = :id")->execute([':id' => $devis_id]);
        $this->db->prepare("DELETE FROM devis_fournisseurs WHERE id = :id")->execute([':id' => $devis_id]);
        $this->db->commit();
        return true;
    } catch (Exception $e) {
        $this->db->rollBack();
        return false;
    }
}
}


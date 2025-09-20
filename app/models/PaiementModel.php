<?php
// /app/models/PaiementModel.php
class PaiementModel {
    private $db;
    public function __construct() { $this->db = Database::getInstance()->getConnection(); }

   /**
 * Records a payment and updates the corresponding invoice.
 * Can operate as a standalone transaction or as part of a larger one.
 *
 * @param array $data Payment details.
 * @param bool $useTransaction If true, wraps the operation in its own transaction.
 * @return bool
 * @throws Exception
 */
    /**
     * Enregistre un versement.
     * @param array $data Les données du paiement.
     * @param bool  $mettre_a_jour_facture Si true, met aussi à jour le montant_paye et le statut de la facture.
     * @param bool  $useTransaction Si true, la fonction gère sa propre transaction.
     */
     public function enregistrerVersement($data, $manageTransaction = true) {
        try {
            // Démarre une transaction uniquement si on n'est pas déjà dans une autre.
            if ($manageTransaction && !$this->db->inTransaction()) {
                $this->db->beginTransaction();
            }

            $sql = "INSERT INTO paiements (facture_id, montant, methode_paiement, reference_paiement, utilisateur_id, date_paiement) 
                    VALUES (:facture_id, :montant, :methode_paiement, :reference_paiement, :utilisateur_id, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':facture_id' => $data['facture_id'],
                ':montant' => $data['montant'],
                ':methode_paiement' => $data['methode_paiement'],
                ':reference_paiement' => $data['reference_paiement'] ?? null,
                ':utilisateur_id' => $data['utilisateur_id']
            ]);

            // Valide la transaction uniquement si cette fonction l'a démarrée.
            if ($manageTransaction && $this->db->inTransaction()) {
                $this->db->commit();
            }

            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            error_log("Erreur dans enregistrerVersement: " . $e->getMessage());
            // Annule la transaction uniquement si cette fonction l'a démarrée.
            if ($manageTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // Propage l'exception pour que le contrôleur sache qu'il y a eu une erreur
            throw $e;
        }
    }


     public function enregistrerVersementfacture($data, $updateFactureStatus = true) {
        try {
            $sql = "INSERT INTO paiements (facture_id, montant, methode_paiement, reference_paiement, utilisateur_id, date_paiement) 
                    VALUES (:facture_id, :montant, :methode_paiement, :reference_paiement, :utilisateur_id, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':facture_id' => $data['facture_id'],
                ':montant' => $data['montant'],
                ':methode_paiement' => $data['methode_paiement'],
                ':reference_paiement' => $data['reference_paiement'] ?? null,
                ':utilisateur_id' => $data['utilisateur_id']
            ]);

            if ($stmt->rowCount() == 0) return false;

            // La logique de mise à jour du statut de la facture reste
            if ($updateFactureStatus) {
                // Logique pour mettre à jour `montant_paye` et `statut_paiement` dans la table `factures`
            }

            return true;

        } catch (PDOException $e) {
            error_log("Erreur dans enregistrerVersement: " . $e->getMessage());
            return false;
        }
    }

  public function listerPaiementsParFactureId($facture_id) {
        $sql = "SELECT p.*, u.nom_complet  
                FROM paiements p
                LEFT JOIN utilisateurs u ON p.utilisateur_id = u.id
                WHERE p.facture_id = :facture_id
                ORDER BY p.date_paiement DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':facture_id' => $facture_id]);
        return $stmt->fetchAll();
     }
}
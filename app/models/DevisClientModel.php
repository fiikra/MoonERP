<?php
class DevisClientModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function creerDevis($data_devis, $lignes) {
        $this->db->beginTransaction();
        try {
            $numero_devis = $this->genererProchainNumeroDevis();
            $data_devis[':numero_devis'] = $numero_devis;

            $sql = "INSERT INTO devis_clients (numero_devis, client_id, utilisateur_id, date_devis, date_validite, montant_ht, montant_remise, montant_tva, montant_timbre, montant_ttc, statut, notes)
                    VALUES (:numero_devis, :client_id, :utilisateur_id, :date_devis, :date_validite, :montant_ht, :montant_remise, :montant_tva, :montant_timbre, :montant_ttc, 'Brouillon', :notes)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($data_devis);
            $devis_id = $this->db->lastInsertId();

            $sql_ligne = "INSERT INTO devis_clients_lignes (devis_id, article_id, designation, quantite, prix_unitaire_ht, taux_tva) 
                          VALUES (:devis_id, :article_id, :designation, :quantite, :prix_unitaire_ht, :taux_tva)";
            $stmt_ligne = $this->db->prepare($sql_ligne);
            foreach ($lignes as $ligne) {
                $stmt_ligne->execute([
                    ':devis_id' => $devis_id,
                    ':article_id' => $ligne['article_id'],
                    ':designation' => $ligne['designation'],
                    ':quantite' => $ligne['quantite'],
                    ':prix_unitaire_ht' => $ligne['prix_unitaire_ht'],
                    ':taux_tva' => $ligne['taux_tva']
                ]);
            }
            $this->db->commit();
            return $devis_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur dans creerDevisClient: " . $e->getMessage());
            return false;
        }
    }

    public function listerTousLesDevis() {
        $sql = "SELECT d.*, t.nom_raison_sociale 
                FROM devis_clients d 
                LEFT JOIN tiers t ON d.client_id = t.id 
                ORDER BY d.date_devis DESC, d.id DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function trouverDevisParId($id) {
        $sql = "SELECT d.*, t.nom_raison_sociale, t.adresse, f.numero_facture
                FROM devis_clients d 
                LEFT JOIN tiers t ON d.client_id = t.id
                LEFT JOIN factures f ON d.facture_id = f.id
                WHERE d.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
   public function listerLignesParDevisId($id) {
    // We join with the 'articles' table to get the purchase price
    $sql = "SELECT dcl.*, a.prix_achat_ht 
            FROM devis_clients_lignes dcl
            LEFT JOIN articles a ON dcl.article_id = a.id
            WHERE dcl.devis_id = :id";
            
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetchAll();
}

    public function changerStatutDevis($id, $statut) {
        $sql = "UPDATE devis_clients SET statut = :statut WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':statut' => $statut, ':id' => $id]);
    }

    public function supprimerDevis($id) {
        // Logique de suppression transactionnelle
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM devis_clients_lignes WHERE devis_id = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM devis_clients WHERE id = :id")->execute([':id' => $id]);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack(); return false;
        }
    }
    
    public function lierFacture($devis_id, $facture_id) {
        $sql = "UPDATE devis_clients SET facture_id = :facture_id, statut = 'Facturé' WHERE id = :devis_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':facture_id' => $facture_id, ':devis_id' => $devis_id]);
    }

    private function genererProchainNumeroDevis() {
      $cle_format = 'format_numero_devis_client';
        $cle_sequence = 'prochain_numero_devis_client';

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
}
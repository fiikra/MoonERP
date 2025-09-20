<?php
// /app/models/TiersModel.php

class TiersModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Récupère tous les tiers d'un certain type (Client ou Fournisseur).
     * @param string $type Le type de tiers à lister.
     * @return array La liste des tiers.
     */
    public function listerTiersParType($type = 'Client') {
        $stmt = $this->db->prepare("SELECT * FROM tiers WHERE type = :type ORDER BY nom_raison_sociale ASC");
        $stmt->execute(['type' => $type]);
        return $stmt->fetchAll();
    }

    public function creerTiers($data) {
    // AJOUTER 'conditions_paiement' à la liste des colonnes
    $sql = "INSERT INTO tiers (type, nom_raison_sociale, adresse, telephone, email, nif, rc, nis, art, points_fidelite, groupe_remise, conditions_paiement)
            VALUES (:type, :nom_raison_sociale, :adresse, :telephone, :email, :nif, :rc, :nis, :art, :points_fidelite, :groupe_remise, :conditions_paiement)";

    $stmt = $this->db->prepare($sql);

    if ($stmt->execute($data)) {
        return $this->db->lastInsertId();
    } else {
        return false;
    }
}


    public function mettreAJourStatsFournisseur($fournisseur_id) {
    // Logique pour calculer le délai moyen entre date_commande et date_reception
    // Logique pour calculer la fiabilité (ex: % de commandes reçues sans écart)
    // Mettre à jour la table tiers avec ces nouvelles données
}


  public function rechercherTiersParNom($query, $type) {
        // On recherche uniquement par le nom, de manière insensible à la casse.
        // On supprime la condition "AND type = :type" qui est trop restrictive.
        $sql = "SELECT id, nom_raison_sociale, solde_credit 
                FROM tiers 
                WHERE LOWER(nom_raison_sociale) LIKE LOWER(:query)
                LIMIT 10";

        $stmt = $this->db->prepare($sql);
        
        $stmt->execute([':query' => '%' . $query . '%']);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère tous les tiers.
     */
    public function listerTousLesTiers() {
        $stmt = $this->db->query("SELECT * FROM tiers ORDER BY nom_raison_sociale ASC");
        return $stmt->fetchAll();
    }
    
    /**
     * Trouve un tiers par son ID.
     */
    public function trouverTiersParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM tiers WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
  public function trouverTiersParIdfac($id) {
        $sql = "SELECT * FROM tiers WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    /**
     * Met à jour un tiers existant.
     */
public function modifierTiers($data) {
    $sql = "UPDATE tiers SET
                type = :type,
                nom_raison_sociale = :nom_raison_sociale,
                adresse = :adresse,
                telephone = :telephone,
                email = :email,
                nif = :nif,
                rc = :rc,
                nis = :nis,
                art = :art,
                points_fidelite = :points_fidelite,
                groupe_remise = :groupe_remise,
                conditions_paiement = :conditions_paiement -- AJOUTER CETTE LIGNE
            WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
}

 /**
     * NOUVEAU : Calcule le chiffre d'affaires total pour un client donné.
     * Ne compte pas les factures annulées.
     */
    public function getTotalVentesParClientId($client_id) {
        $sql = "SELECT SUM(montant_ttc) as total 
                FROM factures 
                WHERE client_id = :id AND statut_paiement != 'Annulé'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $client_id]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }

    /**
     * NOUVEAU : Calcule le total des achats pour un fournisseur donné.
     * NOTE : S'attend à une table 'achats' avec un statut et un montant_total.
     */
     public function getTotalAchatsParFournisseurId($fournisseur_id) {
        // CORRIGÉ : Utilise la table 'commandes_fournisseurs' et la colonne 'montant_ht'
        // conformément à la structure de votre base de données.
        $sql = "SELECT SUM(montant_ht) as total 
                FROM commandes_fournisseurs 
                WHERE fournisseur_id = :id AND statut != 'Annulé'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $fournisseur_id]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
    public function listerOperationsParTiersId($tiers_id) {
    $sql = "
        -- Ventes (Factures & Tickets)
        SELECT 
            factures.id, -- CORRIGÉ
            date_facturation AS date, 
            'Vente' AS type, 
            numero_facture AS document, 
            montant_ttc AS debit, 
            0 AS credit 
        FROM factures WHERE client_id = :tiers_id1

        UNION ALL

        -- Avoirs sur Ventes
        SELECT 
            factures_avoir.id, -- CORRIGÉ
            date_avoir AS date, 
            'Avoir Client' AS type, 
            numero_avoir AS document, 
            0 AS debit, 
            montant_ttc AS credit 
        FROM factures_avoir WHERE client_id = :tiers_id2

        UNION ALL

        -- Encaissements clients
        SELECT 
            p.id, -- CORRIGÉ
            p.date_paiement AS date, -- Précision ajoutée
            'Encaissement' AS type, 
            CONCAT('Paiement sur Fct #', f.numero_facture) AS document, 
            0 AS debit, 
            p.montant AS credit 
        FROM paiements p JOIN factures f ON p.facture_id = f.id WHERE f.client_id = :tiers_id3
        
        ORDER BY date ASC
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':tiers_id1' => $tiers_id, ':tiers_id2' => $tiers_id, ':tiers_id3' => $tiers_id]);
    return $stmt->fetchAll();
}


     /**
     * Ajoute ou retire des points de fidélité pour un client.
     * @param int $client_id L'ID du client.
     * @param int $points Le nombre de points à ajouter (positif) ou retirer (négatif).
     * @return bool True si succès.
     */
    public function ajusterPointsFidelite($client_id, $points) {
        $sql = "UPDATE tiers SET points_fidelite = points_fidelite + :points WHERE id = :id AND type = 'Client'";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':points' => $points, ':id' => $client_id]);
    }
    
    /**
     * Supprime un tiers par son ID.
     */
    public function supprimerTiers($id) {
        // Attention: la suppression peut échouer si le tiers est lié à des factures.
        // On ajoutera une gestion de cette contrainte plus tard.
        try {
            $stmt = $this->db->prepare("DELETE FROM tiers WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            // Probablement une erreur de contrainte de clé étrangère
            return false;
        }
    }
    public function mettreAJourSoldeCredit($client_id, $montant) {
    $sql = "UPDATE tiers SET solde_credit = solde_credit + :montant WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':montant' => $montant, ':id' => $client_id]);
}
}
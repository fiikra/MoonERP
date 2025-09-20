<?php
// /app/models/FactureModel.php

class FactureModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }


public function listerToutesLesFactures() {
    // CORRIGÉ : On utilise des sous-requêtes pour éviter les conflits de jointures
    $sql = "SELECT 
                f.*, 
                t.nom_raison_sociale,
                (SELECT av.id FROM factures_avoir av WHERE av.facture_originale_id = f.id LIMIT 1) AS avoir_id,
                (SELECT av.numero_avoir FROM factures_avoir av WHERE av.facture_originale_id = f.id LIMIT 1) AS numero_avoir,
                (SELECT bl.id FROM bons_livraison bl WHERE bl.facture_id = f.id LIMIT 1) AS bl_id,
                (SELECT bl.numero_bl FROM bons_livraison bl WHERE bl.facture_id = f.id LIMIT 1) AS numero_bl
            FROM factures f 
            LEFT JOIN tiers t ON f.client_id = t.id
            ORDER BY f.date_facturation DESC";
            
    $stmt = $this->db->query($sql);
    return $stmt->fetchAll();
}
    /**
     * Trouve une facture par son ID et récupère les infos du client associé.
     */
    public function trouverFactureParId($id) {
        $sql = "SELECT f.*, t.nom_raison_sociale, t.adresse, t.nif, t.rc 
                FROM factures f 
                LEFT JOIN tiers t ON f.client_id = t.id
                WHERE f.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // Récupère une facture par son numéro de facture.
    public function trouverFactureParNumero($numero) {
    $stmt = $this->db->prepare("SELECT * FROM factures WHERE numero_facture = :numero");
    $stmt->execute([':numero' => $numero]);
    return $stmt->fetch();
}


    public function updateStatutPaiement($facture_id, $statut, $date_encaissement) {
    $sql = "UPDATE factures SET statut_paiement = :statut, date_encaissement = :date_encaissement WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
        ':id' => $facture_id,
        ':statut' => $statut,
        ':date_encaissement' => $date_encaissement
    ]);
}

    /**
     * Récupère toutes les lignes (articles) d'une facture donnée.
     */
     public function listerLignesParFactureId($facture_id) {
        // La sélection "fl.*" garantit que toutes les colonnes de la table facture_lignes,
        // y compris prix_unitaire_ht et taux_tva, sont bien récupérées.
        $sql = "SELECT fl.*, a.designation 
                FROM facture_lignes fl
                LEFT JOIN articles a ON fl.article_id = a.id
                WHERE fl.facture_id = :facture_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':facture_id' => $facture_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function listerFacturesEnAttenteDePaiement() {
    $sql = "SELECT f.*, t.nom_raison_sociale 
            FROM factures f
            LEFT JOIN tiers t ON f.client_id = t.id
            WHERE f.statut_paiement = 'En attente'
            ORDER BY f.date_facturation ASC";
    return $this->db->query($sql)->fetchAll();
}



public function enregistrerEncaissement($facture_id, $data) {
    $sql = "UPDATE factures SET 
                statut_paiement = 'Payé', 
                date_encaissement = :date_encaissement,
                methode_paiement = :methode,
                reference_paiement = :reference
            WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
        ':id' => $facture_id,
        ':date_encaissement' => date('Y-m-d'),
        ':methode' => $data['methode_paiement_encaissement'],
        ':reference' => $data['reference_paiement']
    ]);
}


    public function mettreAJourPaiement($facture_id, $data) {
        $sql = "UPDATE factures SET 
                    montant_paye = :montant_paye, 
                    statut_paiement = :statut_paiement, 
                    methode_paiement = :methode_paiement,
                    reference_paiement = :reference_paiement,
                    date_encaissement = :date_encaissement
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $facture_id,
            ':montant_paye' => $data['montant_paye'],
            ':statut_paiement' => $data['statut_paiement'],
            ':methode_paiement' => $data['methode_paiement'],
            ':reference_paiement' => $data['reference_paiement'],
            ':date_encaissement' => $data['date_encaissement']
        ]);
    }



   
    public function listerFacturesParPrefixe($prefixe) {
        // MODIFIÉ: On ajoute des LEFT JOIN pour récupérer les IDs des documents liés
        $sql = "SELECT 
                    f.*, 
                    t.nom_raison_sociale,
                    bl.id AS bl_id, 
                    fa.id AS avoir_id
                FROM factures f
                LEFT JOIN tiers t ON f.client_id = t.id
                LEFT JOIN bons_livraison bl ON f.id = bl.facture_id
                LEFT JOIN factures_avoir fa ON f.id = fa.facture_originale_id
                WHERE f.numero_facture LIKE :prefixe
                ORDER BY f.date_facturation DESC";
            
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':prefixe' => $prefixe . '%']);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
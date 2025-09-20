<?php
// /app/models/DashboardModel.php

class DashboardModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getStatistiquesCles() {
        $stats = [];
        
        // Chiffre d'affaires du jour
        $stmt_ca_jour = $this->db->query("SELECT SUM(montant_ttc) as total FROM factures WHERE DATE(date_facturation) = CURDATE()");
        $stats['ca_jour'] = $stmt_ca_jour->fetchColumn() ?? 0;

        // Chiffre d'affaires du mois
        $stmt_ca_mois = $this->db->query("SELECT SUM(montant_ttc) as total FROM factures WHERE MONTH(date_facturation) = MONTH(CURDATE()) AND YEAR(date_facturation) = YEAR(CURDATE())");
        $stats['ca_mois'] = $stmt_ca_mois->fetchColumn() ?? 0;

        // Nombre de ventes du jour
        $stmt_ventes_jour = $this->db->query("SELECT COUNT(id) as total FROM factures WHERE DATE(date_facturation) = CURDATE()");
        $stats['ventes_jour'] = $stmt_ventes_jour->fetchColumn() ?? 0;

        // Livraisons en attente
        $stmt_livraisons = $this->db->query("SELECT COUNT(id) as total FROM factures WHERE statut_livraison = 'En attente de préparation'");
        $stats['livraisons_attente'] = $stmt_livraisons->fetchColumn() ?? 0;
        
        return $stats;
    }
    public function getStatistiquesCompletes() {
    $stats = [];
    $today = date('Y-m-d');
    $month_start = date('Y-m-01 00:00:00');
    $month_end = date('Y-m-t 23:59:59');

    // ... (les requêtes pour les ventes et bénéfices ne changent pas) ...
    $stmt_ventes_jour = $this->db->prepare("SELECT COUNT(id) as nombre, SUM(montant_ttc) as ca FROM factures WHERE statut_paiement != 'Annulé' AND DATE(date_facturation) = ?");
    $stmt_ventes_jour->execute([$today]);
    $ventes_jour = $stmt_ventes_jour->fetch();
    $stats['ca_jour'] = $ventes_jour['ca'] ?? 0;
    $stats['ventes_jour'] = $ventes_jour['nombre'] ?? 0;

    $stmt_ventes_mois = $this->db->prepare("SELECT COUNT(id) as nombre, SUM(montant_ttc) as ca FROM factures WHERE statut_paiement != 'Annulé' AND date_facturation BETWEEN ? AND ?");
    $stmt_ventes_mois->execute([$month_start, $month_end]);
    $ventes_mois = $stmt_ventes_mois->fetch();
    $stats['ca_mois'] = $ventes_mois['ca'] ?? 0;
    $stats['ventes_mois'] = $ventes_mois['nombre'] ?? 0;

    $stmt_benef_jour = $this->db->prepare("SELECT SUM((fl.prix_unitaire_ht - fl.cout_unitaire_ht) * fl.quantite) as benefice FROM facture_lignes fl JOIN factures f ON fl.facture_id = f.id WHERE f.statut_paiement != 'Annulé' AND DATE(f.date_facturation) = ?");
    $stmt_benef_jour->execute([$today]);
    $stats['benefice_jour'] = $stmt_benef_jour->fetchColumn() ?? 0;

    $stmt_benef_mois = $this->db->prepare("SELECT SUM((fl.prix_unitaire_ht - fl.cout_unitaire_ht) * fl.quantite) as benefice FROM facture_lignes fl JOIN factures f ON fl.facture_id = f.id WHERE f.statut_paiement != 'Annulé' AND f.date_facturation BETWEEN ? AND ?");
    $stmt_benef_mois->execute([$month_start, $month_end]);
    $stats['benefice_mois'] = $stmt_benef_mois->fetchColumn() ?? 0;
    
    // --- NOUVELLE LOGIQUE FINANCIÈRE DÉTAILLÉE ---
    // Ce que les clients vous doivent (Créances)
    $stmt_dette_clients = $this->db->query("SELECT SUM(solde_credit) FROM tiers WHERE type = 'Client' AND solde_credit > 0");
    $stats['dette_clients'] = $stmt_dette_clients->fetchColumn() ?? 0;

    // Ce que vous devez à vos clients (Avoirs)
    $stmt_credit_clients = $this->db->query("SELECT SUM(solde_credit) FROM tiers WHERE type = 'Client' AND solde_credit < 0");
    $stats['credit_clients'] = abs($stmt_credit_clients->fetchColumn() ?? 0); // On prend la valeur absolue pour un affichage positif

    // Ce que vous devez à vos fournisseurs (Dettes)
    $stmt_dette_fournisseurs = $this->db->query("SELECT SUM(solde_credit) FROM tiers WHERE type = 'Fournisseur' AND solde_credit < 0");
    $stats['dette_fournisseurs'] = abs($stmt_dette_fournisseurs->fetchColumn() ?? 0);

    // Ce que vos fournisseurs vous doivent (Crédits)
    $stmt_credit_fournisseurs = $this->db->query("SELECT SUM(solde_credit) FROM tiers WHERE type = 'Fournisseur' AND solde_credit > 0");
    $stats['credit_fournisseurs'] = $stmt_credit_fournisseurs->fetchColumn() ?? 0;
    // --- FIN DE LA NOUVELLE LOGIQUE ---
    
    // Livraisons en attente (inchangé)
    $stmt_livraisons = $this->db->query("SELECT COUNT(id) as total FROM bons_livraison WHERE statut IN ('En préparation', 'Prêt à livrer', 'En cours de livraison')");
    $stats['livraisons_attente'] = $stmt_livraisons->fetchColumn() ?? 0;

    return $stats;
}
    public function getTopClients($limit = 5) {
        $stmt = $this->db->prepare("SELECT t.id, t.nom_raison_sociale, SUM(f.montant_ttc) as total_ventes
                                    FROM tiers t
                                    JOIN factures f ON t.id = f.client_id
                                    WHERE t.type = 'Client' AND f.statut_paiement != 'Annulé'
                                    GROUP BY t.id
                                    ORDER BY total_ventes DESC
                                    LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
    public function getTopProduits($limit = 5) {
        $stmt = $this->db->prepare("SELECT fl.designation, SUM(fl.quantite) as total_vendu
                                    FROM facture_lignes fl
                                    JOIN factures f ON fl.facture_id = f.id
                                    WHERE f.statut_paiement != 'Annulé'
                                    GROUP BY fl.designation
                                    ORDER BY total_vendu DESC
                                    LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
    
    

    public function getDernieresFactures($limit = 5) {
        $stmt = $this->db->prepare("SELECT f.*, t.nom_raison_sociale 
                                    FROM factures f
                                    LEFT JOIN tiers t ON f.client_id = t.id
                                    WHERE f.statut_paiement != 'Annulé'
                                    ORDER BY f.date_facturation DESC
                                    LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getDernieresLivraisons($limit = 5) {
        $stmt = $this->db->prepare("SELECT bl.*, f.montant_ttc, t.nom_raison_sociale 
                                    FROM bons_livraison bl
                                    JOIN factures f ON bl.facture_id = f.id
                                    LEFT JOIN tiers t ON f.client_id = t.id
                                    WHERE bl.statut IN ('En préparation', 'Prêt à livrer', 'En cours de livraison')
                                    ORDER BY bl.date_livraison DESC
                                    LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

        
    public function getVentesParJourPourGraphique($jours = 7) {
        $sql = "SELECT 
                    DATE(date_facturation) as jour, 
                    SUM(montant_ttc) as total_ventes
                FROM factures
                WHERE date_facturation >= CURDATE() - INTERVAL :jours DAY
                AND statut_paiement != 'Annulé'
                GROUP BY jour
                ORDER BY jour ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':jours' => $jours]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * NOUVEAU : Calcule les KPIs (Indicateurs Clés de Performance) par utilisateur sur le mois en cours.
     */
    public function getKpiParUtilisateur($date_debut, $date_fin) {
        $sql = "SELECT
                    u.nom_complet,
                    COUNT(f.id) as nombre_ventes,
                    SUM(f.montant_ttc) as chiffre_affaires,
                    AVG(f.montant_ttc) as panier_moyen
                FROM factures f
                JOIN utilisateurs u ON f.utilisateur_id = u.id
                WHERE f.statut_paiement != 'Annulé' AND f.date_facturation BETWEEN :debut AND :fin
                GROUP BY u.id, u.nom_complet
                ORDER BY chiffre_affaires DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':debut' => $date_debut, ':fin' => $date_fin]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * NOUVEAU : Récupère les 10 dernières ventes finalisées.
     */
    public function getDernieresVentes($limit = 5) {
        $sql = "SELECT 
                    f.numero_facture, 
                    f.montant_ttc, 
                    t.nom_raison_sociale as client_nom, 
                    u.nom_complet as vendeur_nom
                FROM factures f
                LEFT JOIN tiers t ON f.client_id = t.id
                JOIN utilisateurs u ON f.utilisateur_id = u.id
                WHERE f.statut_paiement != 'Annulé'
                ORDER BY f.date_facturation DESC
                LIMIT :limite";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    

}
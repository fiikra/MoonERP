<?php
// /app/controllers/LivraisonsController.php

class LivraisonsController extends Controller {
    private $livraisonModel;
    private $livreurModel;
    private $factureModel;

    public function __construct() {
        if (!estConnecte()) {
            rediriger('utilisateurs/login');
        }
        // Le modèle principal pour ce contrôleur
        $this->livraisonModel = $this->model('LivraisonModel');
        // On a besoin du modèle Facture pour lire les commandes à livrer
        $this->factureModel = $this->model('FactureModel');
        // On a besoin du modèle Livreur pour assigner un livreur
        $this->livreurModel = $this->model('LivreurModel');
    }

    /**
     * Affiche la liste des factures en attente de préparation ou de livraison.
     * C'est le tableau de bord du magasinier.
     */
      public function index() {
        // PERMISSION : On vérifie que l'utilisateur peut voir la liste
        if (!Auth::can('livraisons_voir_liste')) die('Accès non autorisé.');
        
        $data = [
            'titre' => 'Tableau de Bord des Livraisons',
            // On récupère les BL avec plus de détails (statut paiement, nom livreur)
            'bons_en_attente' => $this->livraisonModel->listerBonsParStatut(['En préparation', 'En cours de livraison','Prêt à livrer']),
            'bons_termines' => $this->livraisonModel->listerBonsParStatut(['Livré', 'Retourné'], 15) // Limite aux 15 derniers
        ];
        $this->view('livraisons/index', $data);
    }

    /**
     * Affiche le détail d'une facture pour préparer le Bon de Livraison.
     */
   public function preparer($facture_id) {
    if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');

    $facture = $this->factureModel->trouverFactureParId($facture_id);
    if (!$facture) {
        rediriger('livraisons');
    }

    // NOUVEAU : On charge la liste des livreurs
    $livreurModel = $this->model('LivreurModel');

    $data = [
        'titre' => 'Préparer le Bon de Livraison pour la Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'lignes' => $this->factureModel->listerLignesParFactureId($facture_id),
        'livreurs' => $livreurModel->listerLivreursActifs() // On passe les livreurs à la vue
    ];
    $this->view('livraisons/preparer', $data);
}
    
    /**
     * Valide la livraison, crée le BL, et DÉCRÉMENTE le stock.
     */
    public function valider($facture_id) {
        if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $lignes_livrees = $_POST['lignes'] ?? [];
            $livreur_id = $_POST['livreur_id']; // <-- On récupère l'ID du livreur depuis le formulaire

            // On vérifie que le livreur a bien été sélectionné
            if (empty($livreur_id)) {
                die('Erreur : Veuillez sélectionner un livreur.');
            }
            
            // On passe maintenant les 4 arguments requis à la méthode
            $bl_id = $this->livraisonModel->validerLivraison($facture_id, $lignes_livrees, $_SESSION['user_id'], $livreur_id);

            if ($bl_id) {
                enregistrerLog("Bon de Livraison #$bl_id créé pour Facture #$facture_id.");
                rediriger('livraisons');
            } else {
                die('Erreur lors de la validation de la livraison.');
            }
        }
    }

    public function validerBL($facture_id) {
        if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $lignes_livrees = $_POST['lignes'] ?? [];
            $livreur_id = $_POST['livreur_id']?? null; // <-- On récupère l'ID du livreur depuis le formulaire

            
            
            // On passe maintenant les 4 arguments requis à la méthode
            $bl_id = $this->livraisonModel->validerLivraison($facture_id, $lignes_livrees, $_SESSION['user_id'], $livreur_id);

            if ($bl_id) {
                enregistrerLog("Bon de Livraison #$bl_id créé pour Facture #$facture_id.");
                rediriger('livraisons');
            } else {
                die('Erreur lors de la validation de la livraison.');
            }
        }
    }

    /**
 * Affiche les détails d'un livreur et son historique de livraisons.
 */


 /**
     * NOUVEAU : Affiche les détails complets d'un bon de livraison.
     */
    public function voir($id) {
        if (!Auth::can('livraisons_voir_liste')) die('Accès non autorisé.');

        $bon_livraison = $this->livraisonModel->trouverBonParId($id);
        if (!$bon_livraison) {
            rediriger('livraisons');
        }

        $data = [
            'titre' => 'Détails du Bon de Livraison ' . $bon_livraison['numero_bl'],
            'facture' => $this->factureModel->trouverFactureParId($bon_livraison['facture_id']),
            'bl' => $bon_livraison,
            'lignes' => $this->livraisonModel->listerLignesParBonId($id)
        ];
        
        $this->view('livraisons/voir', $data);
    }


        /**
     * NOUVEAU: Remplace "preparer". Affiche la nouvelle interface pour assigner un livreur.
     */
    public function assigner($facture_id) {
        if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');

        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) {
            rediriger('livraisons');
        }

        $data = [
            'titre' => 'Préparer et Assigner la Livraison',
            'facture' => $facture,
            'lignes' => $this->factureModel->listerLignesParFactureId($facture_id),
            // On appelle la nouvelle fonction pour n'avoir que les livreurs disponibles
            'livreurs' => $this->livreurModel->listerLivreursActifsEtLibres()
        ];
        $this->view('livraisons/assigner', $data); // Charge la nouvelle vue
    }
    
    /**
     * NOUVEAU: Remplace "valider". Valide l'assignation, crée le BL, et redirige vers l'impression.
     */
    public function validerAssignation($facture_id) {
        if (!Auth::can('livraisons_gerer') || $_SERVER['REQUEST_METHOD'] !== 'POST') die('Accès non autorisé.');
        
        $lignes_livrees = $_POST['lignes'] ?? [];
        $livreur_id = $_POST['livreur_id'] ?? null;

        if (empty($livreur_id)) {
            die('Erreur : Veuillez sélectionner un livreur.');
        }
        
        // On appelle maintenant la nouvelle fonction de mise à jour
        $bl_id = $this->livraisonModel->assignerLivreurEtConfirmerStock($facture_id, $lignes_livrees, $_SESSION['user_id'], $livreur_id);

        if ($bl_id) {
            enregistrerLog("Bon de Livraison #$bl_id mis à jour et assigné pour Facture #$facture_id.");
            // La redirection vers la page d'impression reste la même
            rediriger('livraisons/imprimerBL/' . $bl_id);
        } else {
            die('Erreur lors de la validation de la livraison.');
        }
    }


       public function historique() {
        if (!Auth::can('livraisons_voir_liste')) die('Accès non autorisé.');
        
        $data = [
            'titre' => 'Historique des Livraisons',
            // On récupère tous les bons de livraison pour les filtrer côté client avec DataTables
            'bons_livraison' => $this->livraisonModel->listerTousLesBonsLivraison(),
            // On récupère les livreurs pour le menu déroulant du filtre
            'livreurs' => $this->livreurModel->listerTousLesLivreurs()
        ];
        $this->view('livraisons/historique', $data);
    }

    /**
     * NOUVEAU: Génère la page d'impression pour un Bon de Livraison.
     */
     public function imprimerBL($id) {
        if (!Auth::can('livraisons_voir_liste')) die('Accès non autorisé.');

        $bon_livraison = $this->livraisonModel->trouverBonParId($id);
        if (!$bon_livraison) {
            rediriger('livraisons');
        }

        // NOUVEAU: On récupère la facture pour avoir le montant TTC
        $facture = $this->factureModel->trouverFactureParId($bon_livraison['facture_id']);

        $data = [
            'titre' => 'Bon de Livraison ' . $bon_livraison['numero_bl'],
            'bl' => $bon_livraison,
            'lignes' => $this->livraisonModel->listerLignesParBonId($id),
            'parametres' => $this->model('ParametreModel')->listerTousLesParametres(),
            'facture' => $facture // On passe la facture à la vue
        ];
        
        $this->simpleView('livraisons/imprimer_bl', $data);
    }
    /**
     * NOUVEAU : Action pour marquer une livraison comme 'Livré'.
     */
    public function marquerCommeLivre($id) {
        if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->livraisonModel->changerStatutBon($id, 'Livré');
            enregistrerLog("BL #$id marqué comme 'Livré'");
            rediriger('livraisons/voir/' . $id);
        }
    }

    /**
     * NOUVEAU : Action pour annuler une livraison.
     */
    public function annuler($id) {
        if (!Auth::can('livraisons_gerer')) die('Accès non autorisé.');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if ($this->livraisonModel->annulerBonDeLivraison($id, $_SESSION['user_id'])) {
                enregistrerLog("BL #$id annulé et stock réintégré.");
            } else {
                enregistrerLog("Échec de l'annulation du BL #$id.", "ERROR");
            }
            rediriger('livraisons/voir/' . $id);
        }
    }

}
<?php
// /app/controllers/PaiementsController.php

class PaiementsController extends Controller {
    private $factureModel;
    private $paiementModel; // Ajouter le modèle de paiement

    public function __construct() {
        if (!estConnecte() || !Auth::can('paiements_encaisser')) {
            die('Accès non autorisé.');
        }
        $this->factureModel = $this->model('FactureModel');
        $this->paiementModel = $this->model('PaiementModel'); // Instancier
    }

    // Affiche la liste des paiements en attente
    public function index() {
        $data = [
            'titre' => 'Suivi des Encaissements',
            'factures_en_attente' => $this->factureModel->listerFacturesEnAttenteDePaiement()
        ];
        $this->view('paiements/index', $data);
    }

    // Affiche le formulaire pour enregistrer un paiement
    public function enregistrer($facture_id) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) die('Facture non trouvée');

        $montant_versement = (float)$_POST['montant_versement'];
        $montant_restant_du = $facture['montant_ttc'] - $facture['montant_paye'];

        // S'assurer que le versement ne dépasse pas le montant restant dû
        if ($montant_versement > $montant_restant_du) {
            die('Erreur : Le montant du versement est supérieur au montant restant à payer.');
        }

        $data_paiement = [
            'facture_id' => $facture_id,
            'montant' => $montant_versement,
            'methode_paiement' => $_POST['methode_paiement_encaissement'],
            'reference_paiement' => $_POST['reference_paiement'],
            'utilisateur_id' => $_SESSION['user_id']
        ];
        
        $paiementModel = $this->model('PaiementModel'); // Nouveau modèle à créer
        if ($paiementModel->enregistrerVersement($data_paiement)) {
            enregistrerLog("Versement de $montant_versement DA enregistré pour facture #$facture_id");
            rediriger('factures/voir/' . $facture_id);
        } else {
            die('Erreur lors de l\'enregistrement du versement.');
        }
    }
}



 /**
     * Confirme la réception du paiement pour une commande "Paiement à la livraison".
     * Cette action solde la facture.
     */
    public function confirmerPaiementALaLivraison($facture_id) {
        if (!Auth::can('paiements_encaisser')) {
            die('Accès non autorisé.');
        }

        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) {
            die('Facture non trouvée');
        }

        // Le montant à encaisser est le total de la facture
        $montant_encaisse = $facture['montant_ttc'] - $facture['montant_paye'];

        $data_paiement = [
            'facture_id' => $facture_id,
            'montant' => $montant_encaisse,
            'methode_paiement' => 'Especes', // Le paiement est généralement reçu en espèces par le livreur
            'reference_paiement' => 'Paiement reçu par le livreur',
            'utilisateur_id' => $_SESSION['user_id']
        ];
        
        $paiementModel = $this->model('PaiementModel');
        if ($paiementModel->enregistrerVersement($data_paiement)) {
            // Mettre à jour le statut de livraison si nécessaire (optionnel)
            $livraisonModel = $this->model('LivraisonModel');
            // $livraisonModel->marquerCommeTermineeParFactureId($facture_id);

            enregistrerLog("Paiement à la livraison confirmé pour facture #$facture_id. Montant: $montant_encaisse DA.");
            rediriger('factures/voir/' . $facture_id);
        } else {
            die('Erreur lors de la confirmation du paiement.');
        }
    }
     /**
     * NOUVEAU : Affiche le détail des encaissements pour une facture.
     */
    public function voir($facture_id) {
        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) {
            rediriger('paiements');
        }

        $data = [
            'titre' => 'Détails des Encaissements pour la Facture ' . $facture['numero_facture'],
            'facture' => $facture,
            'paiements' => $this->paiementModel->listerPaiementsParFactureId($facture_id)
        ];
        
        $this->view('paiements/voir', $data);
    }
}
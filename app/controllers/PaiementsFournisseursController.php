<?php
class PaiementsFournisseursController extends Controller {
    private $paiementModel;
    private $factureModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('finance_paiement_fournisseur')) die('Accès non autorisé.'); // Mettez une permission finance
        $this->paiementModel = $this->model('PaiementFournisseurModel');
        $this->factureModel = $this->model('FactureFournisseurModel');
    }

    // Affiche le formulaire pour enregistrer un paiement
    public function creer($facture_id) {
         if (!estConnecte() || !Auth::can('finance_paiement_fournisseur')) die('Accès non autorisé.');
        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) rediriger('facturesfournisseurs');
        
        $data = [
            'titre' => 'Enregistrer un Paiement sur Facture',
            'facture' => $facture
        ];
        $this->view('paiements_fournisseurs/creer', $data);
    }

    // Traite le formulaire
    public function enregistrer($facture_id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $avance= $this->factureModel->trouverFactureParId($facture_id)['montant_avance'] ?? 0;
            $paiement= $this->factureModel->trouverFactureParId($facture_id)['montant'] ?? 0;
            $montant= $avance + $paiement;
            
            $data = [
                'facture_id' => $facture_id,
                'utilisateur_id' => $_SESSION['user_id'],
                'date_paiement' => $_POST['date_paiement'],
                'montant_avance' => $_POST['montant_avance'],
                'montant' => $montant,
                'methode_paiement' => $_POST['methode_paiement'],
                'reference_paiement' => $_POST['reference_paiement'],
                'notes' => $_POST['notes']
            ];

            if ($this->paiementModel->enregistrerPaiement($data)) {
                rediriger('facturesfournisseurs/voir/' . $facture_id);
            } else {
                die("Erreur lors de l'enregistrement du paiement.");
            }
        }
    }


    public function voir($id) {
    $paiement = $this->paiementModel->trouverPaiementParId($id);

    if (!$paiement) {
        rediriger('facturesfournisseurs'); // Rediriger si le paiement n'est pas trouvé
        return;
    }

    $data = [
        'titre' => 'Détails du Paiement',
        'paiement' => $paiement
    ];

    $this->view('paiements_fournisseurs/voir', $data);
}
}
<?php
class RemboursementsController extends Controller {
    private $avoirModel;
    private $remboursementModel;
    private $tiersModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('paiements_encaisser')) die('Accès non autorisé.');
        $this->avoirModel = $this->model('AvoirModel');
        $this->remboursementModel = $this->model('RemboursementModel');
        $this->tiersModel = $this->model('TiersModel');
    }



      public function index() {
        $data = [
            'titre' => 'Historique des Remboursements',
            'remboursements' => $this->remboursementModel->listerTousLesRemboursements()
        ];
        $this->view('remboursements/index', $data);
    }
    // Affiche le formulaire de remboursement
    public function creer($avoir_id) {
        $avoir = $this->avoirModel->trouverAvoirParId($avoir_id);
        $client = $this->tiersModel->trouverTiersParId($avoir['client_id']);

        // Le crédit est négatif, on le prend en positif pour le remboursement
        $credit_disponible = -$client['solde_credit'];

        if (!$avoir || $credit_disponible <= 0) {
            rediriger('avoirs');
        }

        $data = [
            'titre' => 'Rembourser l\'Avoir ' . $avoir['numero_avoir'],
            'avoir' => $avoir,
            'client' => $client,
            'credit_disponible' => $credit_disponible
        ];
        $this->view('remboursements/creer', $data);
    }

    // Traite le remboursement
    public function enregistrer($avoir_id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $avoir = $this->avoirModel->trouverAvoirParId($avoir_id);
            $montant_remboursement = (float)$_POST['montant'];

            $data = [
                'avoir_id' => $avoir_id,
                'client_id' => $avoir['client_id'],
                'montant' => $montant_remboursement,
                'methode' => $_POST['methode_remboursement'],
                'reference' => $_POST['reference'],
                'utilisateur_id' => $_SESSION['user_id']
            ];

            if ($this->remboursementModel->creerRemboursement($data)) {
                enregistrerLog("Remboursement de $montant_remboursement DA pour avoir #$avoir_id.");
                rediriger('avoirs/voir/' . $avoir_id);
            } else {
                die('Erreur lors de l\'enregistrement du remboursement.');
            }
        }
    }
}
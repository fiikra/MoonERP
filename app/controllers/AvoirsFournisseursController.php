<?php
// /app/controllers/AvoirsFournisseursController.php

class AvoirsFournisseursController extends Controller {
    // Déclaration des propriétés qui contiendront les modèles
    private $avoirModel;
    private $tiersModel;
    private $parametreModel;

    private $utilisateurModel;

    /**
     * Le constructeur est exécuté à chaque fois que le contrôleur est appelé.
     * Il sécurise l'accès et prépare les modèles nécessaires.
     */
    public function __construct() {
        // 1. Sécurité : Vérifie si l'utilisateur est connecté et a la permission requise.
        if (!estConnecte() || !Auth::can('avoirs_fournisseurs_voir_liste')) {
            rediriger('dashboard'); // Redirection propre en cas d'accès non autorisé
        }
        
        // 2. Chargement des modèles pour les rendre disponibles dans tout le contrôleur.
        $this->avoirModel = $this->model('AvoirFournisseurModel');
        $this->utilisateurModel = $this->model('UtilisateurModel');
    }
   public function index() {
    $data = [
        'titre' => 'Avoirs Fournisseurs',
        'avoirs' => $this->avoirModel->listerTousLesAvoirs()
    ];
    $this->view('avoirs_fournisseurs/index', $data);
}
    public function voir($avoir_id) {
        $avoir = $this->avoirModel->trouverAvoirParId($avoir_id);
        if (!$avoir) {
            rediriger('avoirs_fournisseurs');
        }
        $lignes = $this->avoirModel->listerLignesParAvoirId($avoir_id);

        $data = [
            'titre' => 'Détails de l\'Avoir ' . $avoir['numero_avoir'],
            'avoir' => $avoir,
            'lignes' => $lignes
        ];
        $this->view('avoirs_fournisseurs/voir', $data);
    }

    // Affiche le formulaire pour créer un avoir à partir d'une facture
  public function creer($facture_id) {
    // Charger les modèles nécessaires
    $factureModel = $this->model('FactureFournisseurModel');
    $achatModel = $this->model('AchatModel');

    // Récupérer la facture et la commande associée
    $facture = $factureModel->trouverFactureParId($facture_id);
    if (!$facture) {
        rediriger('facturesfournisseurs');
    }
    $commande = $achatModel->trouverCommandeParId($facture['commande_id']);
    $lignes_commande = $achatModel->listerLignesParCommandeId($facture['commande_id']);


      // --- NOUVEAU BLOC DE CODE ---
    // Récupérer les quantités déjà créditées pour cette facture
    $quantites_creditees = $this->avoirModel->getQuantitesDejaCrediteesParFacture($facture_id);

    // Calculer la quantité restante pour chaque ligne
    foreach ($lignes_commande as &$ligne) { // Notez le '&' pour modifier le tableau directement
        $deja_credite = $quantites_creditees[$ligne['article_id']] ?? 0;
        $ligne['quantite_restante'] = $ligne['quantite_recue'] - $deja_credite;
    }
    // --- FIN DU NOUVEAU BLOC ---


    $data = [
        'titre' => 'Créer un Avoir sur Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'commande' => $commande,
        'lignes' => $lignes_commande
    ];
    $this->view('avoirs_fournisseurs/creer', $data);
}

public function parFacture($facture_id) {
    // Charger le modèle des factures pour récupérer les détails de la facture parente
    $factureModel = $this->model('FactureFournisseurModel');
    $facture = $factureModel->trouverFactureParId($facture_id);

    if (!$facture) {
        // Rediriger si la facture n'existe pas
        rediriger('facturesfournisseurs');
    }

    // Utiliser la méthode existante pour lister les avoirs par ID de facture
    $avoirs = $this->avoirModel->listerAvoirsParFactureId($facture_id);

    $data = [
        'titre' => 'Avoirs pour la Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'avoirs' => $avoirs
    ];

    // On charge une nouvelle vue dédiée
    $this->view('avoirs_fournisseurs/par_facture', $data);
}
    // Traite la soumission du formulaire
    public function enregistrer($facture_id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // 1. Récupérer les données du formulaire
            $data_avoir = [
                ':facture_id' => $facture_id,
                ':fournisseur_id' => $_POST['fournisseur_id'],
                ':utilisateur_id' => $_SESSION['user_id'],
                ':date_avoir' => $_POST['date_avoir'],
                ':montant_ht' => $_POST['montant_ht_total'], // à calculer
                ':montant_tva' => $_POST['montant_tva_total'], // à calculer
                ':montant_timbre' => $_POST['montant_timbre_total'] ?? 0,
                ':montant_ttc' => $_POST['montant_ttc_total'], // à calculer
                ':raison' => $_POST['raison']
            ];
            $lignes = $_POST['lignes']; // Tableau des lignes à créditer
            $ajuster_stock = isset($_POST['ajuster_stock']);

            // 2. Appeler la procédure dans le modèle
            $avoir_id = $this->avoirModel->creerAvoir($data_avoir, $lignes, $ajuster_stock);

            if ($avoir_id) {
                rediriger('achats'); // Rediriger vers un lieu approprié
            } else {
                die("Erreur lors de la création de l'avoir.");
            }
        }
    }

    public function imprimer($avoir_id) {
    // Charger les modèles supplémentaires nécessaires
    $this->tiersModel = $this->model('TiersModel');
    $this->parametreModel = $this->model('ParametreModel');

    $avoir = $this->avoirModel->trouverAvoirParId($avoir_id);
    if (!$avoir) {
        rediriger('avoirsfournisseurs');
    }

    $lignes = $this->avoirModel->listerLignesParAvoirId($avoir_id);
    $fournisseur = $this->tiersModel->trouverTiersParId($avoir['fournisseur_id']);
    $parametres = $this->parametreModel->listerTousLesParametres();

    $data = [
        'titre' => 'Imprimer Avoir ' . $avoir['numero_avoir'],
        'avoir' => $avoir,
        'lignes' => $lignes,
        'fournisseur' => $fournisseur,
        'parametres' => $parametres
    ];
    
    $this->view('avoirs_fournisseurs/imprimer_av', $data);
}


}
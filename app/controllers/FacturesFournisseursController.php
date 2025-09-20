<?php
// /app/controllers/FacturesFournisseursController.php

class FacturesFournisseursController extends Controller {
    private $factureModel;
    private $utilisateurModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('achats_gerer')) die('Accès non autorisé.');
        $this->factureModel = $this->model('FactureFournisseurModel');
        $this->utilisateurModel = $this->model('UtilisateurModel');
    }

    /**
     * Gère l'enregistrement d'une nouvelle facture et son fichier PDF.
     */
    public function enregistrer($commande_id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // 1. Gérer l'upload du fichier PDF en premier
            require_once ROOT . '/app/controllers/UploadController.php';
            $uploadController = new UploadController();
            $uploadResult = $uploadController->factureFournisseur();

            if (!$uploadResult['success']) {
                // Gérer l'erreur d'upload (ex: afficher un message)
                die('Erreur d\'upload : ' . $uploadResult['error']);
            }

            // 2. Préparer les données pour la base de données
            $commandeModel = $this->model('AchatModel');
            $commande = $commandeModel->trouverCommandeParId($commande_id);

            $data = [
                ':cid' => $commande_id,
                ':fid' => $commande['fournisseur_id'],
                ':uid' => $_SESSION['user_id'],
               
                ':datef' => $_POST['date_facture'],
                ':ht' => $_POST['montant_ht'],
                ':tva' => $_POST['montant_tva'],
                ':ttc' => $_POST['montant_ttc'],
                ':pdf' => $uploadResult['path'], // Le chemin du fichier uploadé
                ':echeance' => !empty($_POST['date_echeance']) ? $_POST['date_echeance'] : null,
                ':timbre' => $commande['montant_timbre'] ?? 0 ,
                ':montant_paye_initial' => $commande['montant_avance'] ?? 0
            ];

            // 3. Enregistrer les informations
            if ($this->factureModel->creerFacture($data)) {
                enregistrerLog("Facture Fournisseur " . $data[':num'] . " enregistrée pour la commande ID: " . $commande_id);
            // --- BLOC DE NOTIFICATION AMÉLIORÉ ---
                $notificationModel = $this->model('NotificationModel');
                
                // On cible les utilisateurs qui ont le droit de gérer les finances
                // Assurez-vous d'avoir une permission comme 'finance_verifier'
                $financiers_ids = $this->utilisateurModel->listerUtilisateursParPermission('finance_verifier'); 

                foreach ($financiers_ids as $user_id) {
                    $notificationModel->creerNotification([
                        'utilisateur_id' => $user_id,
                        'type' => 'warning',
                        'message' => "Nouvelle facture fournisseur #" . $data[':num'] . " à vérifier.",
                        'lien' => '/facturesfournisseurs/verifier/' . $facture_id
                    ]);
                }
            
            
            } else {
                // Gérer l'erreur d'enregistrement
                die('Erreur lors de l\'enregistrement de la facture en base de données.');
            }

            // Rediriger vers la page de la commande
            rediriger('achats/voir/' . $commande_id);
        }
    }
public function voir($facture_id) {
    // Charger le modèle des avoirs
    $avoirModel = $this->model('AvoirFournisseurModel');

    // Récupérer toutes les données
    $facture = $this->factureModel->trouverFactureParId($facture_id);
    if (!$facture) {
        rediriger('facturesfournisseurs');
    }
    $avoirs = $avoirModel->listerAvoirsParFactureId($facture_id);
     // --- AJOUT ---
        // 1. Charger le modèle des paiements
        $paiementModel = $this->model('PaiementFournisseurModel');
        
        // 2. Récupérer les paiements liés à cette facture
        $paiements = $paiementModel->listerPaiementsParFactureId($facture_id);
        // --- FIN DE L'AJOUT ---


    $data = [
        'titre' => 'Détails de la Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'avoirs' => $avoirs,
         'paiements' => $paiements 
    ];

    $this->view('factures_fournisseurs/voir', $data);
}
    public function index() {
    $factures = $this->factureModel->listerToutesLesFactures();
    $data = [
        'titre' => 'Factures Fournisseurs',
        'factures' => $factures
    ];
    $this->view('factures_fournisseurs/index', $data);
}

public function verifier($facture_id) {
    // 1. Charger tous les modèles nécessaires
    $achatModel = $this->model('AchatModel');

    // 2. Récupérer toutes les données
    $facture = $this->factureModel->trouverFactureParId($facture_id); // Méthode à créer
    if (!$facture || $facture['statut'] != 'Non Vérifiée') {
        rediriger('facturesfournisseurs');
    }
    $commande = $achatModel->trouverCommandeParId($facture['commande_id']);
    $lignes_commande = $achatModel->listerLignesParCommandeId($facture['commande_id']);
    $receptions = $achatModel->listerReceptionsParCommandeId($facture['commande_id']);

    // 3. (Logique de comparaison future)
    // Ici, vous pourriez ajouter une logique qui compare les quantités/prix et pré-remplit un statut
    // Pour l'instant, nous passons juste les données brutes.

    $data = [
        'titre' => 'Vérification Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'commande' => $commande,
        'lignes_commande' => $lignes_commande,
        'receptions' => $receptions
    ];

    $this->view('factures_fournisseurs/verifier', $data);
}



/**
 * NOUVELLE FONCTION (ENDPOINT AJAX)
 * Déclenche la mise à jour automatique des statuts de toutes les factures.
 * Retourne une réponse JSON.
 */
public function mettreAJourStatutsAutomatiquement() {
    // Sécurité : S'assurer que seul un utilisateur connecté peut lancer cette action
    if (!estConnecte()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
        exit();
    }

    $factures_mises_a_jour = $this->factureModel->verifierEtMettreAJourTousLesStatuts();

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Vérification terminée.',
        'factures_mises_a_jour' => $factures_mises_a_jour
    ]);
    exit();
}

/**
 * Change le statut d'une facture (Approuvée, En Anomalie, Payée).
 */
public function changerStatut($facture_id) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['statut'])) {
        $nouveau_statut = $_POST['statut'];
        $this->factureModel->changerStatutFacture($facture_id, $nouveau_statut); // Méthode à créer
        enregistrerLog("Statut de la facture ID {$facture_id} changé à {$nouveau_statut}");
        rediriger('facturesfournisseurs');
    }
}


public function voir_pdf($facture_id) {
    // ÉTAPE 1: CONTRÔLE D'ACCÈS
    // Remplacez 'finance_voir_factures' par la permission que vous souhaitez.
    if (!Auth::can('achats_gerer')) { 
        die('Accès non autorisé à ce document.');
    }

    // ÉTAPE 2: RÉCUPÉRER LE CHEMIN DU FICHIER
    $facture = $this->factureModel->trouverFactureParId($facture_id);
    if (!$facture || empty($facture['chemin_fichier_pdf'])) {
        die('Document non trouvé.');
    }
    
    $filePath = ROOT . '/public' . $facture['chemin_fichier_pdf'];

    // ÉTAPE 3: SERVIR LE FICHIER DE MANIÈRE SÉCURISÉE
    if (file_exists($filePath)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: bytes');
        @readfile($filePath);
        exit();
    } else {
        die('Le fichier est introuvable sur le serveur.');
    }
}
}
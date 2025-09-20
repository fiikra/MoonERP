<?php
// /app/controllers/TiersController.php

class TiersController extends Controller {
    private $tiersModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('tiers_voir_liste')) die('Accès non autorisé.');
        $this->tiersModel = $this->model('TiersModel');
    }

    // Affiche la liste des tiers
    public function index() {
        $data = [
            'titre' => 'Gestion des Tiers',
            'tiers' => $this->tiersModel->listerTousLesTiers()
        ];
        $this->view('tiers/index', $data);
    }


    public function voir($id) {
    if (!Auth::can('tiers_voir_liste')) die('Accès non autorisé.');

    $tiers = $this->tiersModel->trouverTiersParId($id);
    if (!$tiers) {
        rediriger('tiers');
    }

    $documentModel = $this->model('DocumentModel');
    $documents = $documentModel->listerDocumentsParTiersId($id);
    
    // --- DÉBUT DE LA NOUVELLE LOGIQUE ---
    $total_operations = 0;
    if ($tiers['type'] == 'Client') {
        $total_operations = $this->tiersModel->getTotalVentesParClientId($id);
    } elseif ($tiers['type'] == 'Fournisseur') {
        // Cette ligne ne fonctionnera que si vous avez une table 'achats'
        $total_operations = $this->tiersModel->getTotalAchatsParFournisseurId($id);
    }
    // --- FIN DE LA NOUVELLE LOGIQUE ---

    enregistrerLog("Consultation du tiers #" . $id . ": " . $tiers['nom_raison_sociale']);

    $data = [
        'titre' => 'Détails du Tiers : ' . htmlspecialchars($tiers['nom_raison_sociale']),
        'tiers' => $tiers,
        'documents' => $documents,
        'total_operations' => $total_operations // On passe le total calculé à la vue
    ];

    $this->view('tiers/voir', $data);
}
    // Gère la création
 public function creer() {
        if (!Auth::can('tiers_gerer')) die('Accès non autorisé.');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            $data = [
                'type' => trim($_POST['type']),
                'nom_raison_sociale' => trim($_POST['nom_raison_sociale']),
                'adresse' => trim($_POST['adresse']),
                'telephone' => trim($_POST['telephone']),
                'email' => trim($_POST['email']),
                'nif' => trim($_POST['nif']),
                'rc' => trim($_POST['rc']),
                'nis' => trim($_POST['nis']),
                'art' => trim($_POST['art']),
                'points_fidelite' => (int)($_POST['points_fidelite'] ?? 0),
                'groupe_remise' => trim($_POST['groupe_remise']),
                'conditions_paiement' => trim($_POST['conditions_paiement'])
            ];

            $tiers_id = $this->tiersModel->creerTiers($data);

            if ($tiers_id) {
                enregistrerLog("Création du tiers: " . $data['nom_raison_sociale'] . " (ID: $tiers_id)" , "by".$_SESSION['user_id']);
                rediriger('tiers');
            } else {
                die('Erreur fatale lors de la création du tiers.');
            }
        } else {
            $data = ['titre' => 'Créer un nouveau Tiers'];
            $this->view('tiers/creer', $data);
        }
    }


    // Gère la modification
    public function modifier($id) {
        if (!Auth::can('tiers_gerer')) die('Accès non autorisé.');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            $data = [
                'id' => $id,
                'type' => trim($_POST['type']),
                'nom_raison_sociale' => trim($_POST['nom_raison_sociale']),
                'adresse' => trim($_POST['adresse']),
                'telephone' => trim($_POST['telephone']),
                'email' => trim($_POST['email']),
                'nif' => trim($_POST['nif']),
                'rc' => trim($_POST['rc']),
                'nis' => trim($_POST['nis']),
                'art' => trim($_POST['art']),
                'points_fidelite' => (int)($_POST['points_fidelite'] ?? 0),
                 'conditions_paiement' => trim($_POST['conditions_paiement']),
                'groupe_remise' => trim($_POST['groupe_remise'])
            ];

            if ($this->tiersModel->modifierTiers($data)) {
                enregistrerLog("Modification du tiers: " . $data['nom_raison_sociale'] . " (ID: $id)");
                rediriger('tiers');
            } else {
                die('Erreur fatale lors de la modification du tiers.');
            }
        } else {
            $data = [
                'titre' => 'Modifier le Tiers',
                'tiers' => $this->tiersModel->trouverTiersParId($id)
            ];
            $this->view('tiers/modifier', $data);
        }
    }

    // Gère la suppression
    public function supprimer($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if ($this->tiersModel->supprimerTiers($id)) {
                enregistrerLog("Suppression du tiers ID: $id", 'WARNING');
                rediriger('tiers');
            } else {
                // Gérer l'erreur (ex: afficher un message que le tiers est utilisé)
                die('Impossible de supprimer ce tiers car il est lié à des factures.');
            }
        }
    }
public function operations($id) {
    if (!Auth::can('tiers_voir_liste')) die('Accès non autorisé.');
    $tiers = $this->tiersModel->trouverTiersParId($id);
    if (!$tiers) rediriger('tiers');

    $operations = $this->tiersModel->listerOperationsParTiersId($id);
    
    // Calcul du solde courant
    $solde_courant = 0;
    foreach($operations as &$op) {
        $solde_courant += $op['debit'] - $op['credit'];
        $op['solde'] = $solde_courant;
    }

    $data = [
        'titre' => 'Historique des Opérations pour ' . $tiers['nom_raison_sociale'],
        'tiers' => $tiers,
        'operations' => $operations
    ];
    $this->view('tiers/operations', $data);
}
    /**
 * Méthode privée pour centraliser la logique d'upload de document
 * et réutiliser le code de UploadController.
 * @param int $tiers_id L'ID du tiers auquel lier le document.
 */
private function handleDocumentUpload($tiers_id) {
    // On charge manuellement le contrôleur d'upload
    require_once ROOT . '/app/controllers/UploadController.php';
    $uploadController = new UploadController();
    
    // On s'assure que le nom du document est bien défini dans $_POST
    // avant d'appeler la méthode de l'autre contrôleur.
    $_POST['nom_document'] = !empty($_POST['nom_document']) ? $_POST['nom_document'] : 'Document principal';
    
    // On appelle la méthode publique de UploadController
    $uploadController->documentTiers($tiers_id);
}
}
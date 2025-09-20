<?php
// /app/controllers/EmplacementsController.php

class EmplacementsController extends Controller {
    private $emplacementModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('stock_gerer')) {
            die('Accès non autorisé.');
        }
        $this->emplacementModel = $this->model('EmplacementModel');
    }

    /**
     * Affiche la liste de tous les emplacements de stock.
     */
    public function index() {
        $data = [
            'titre' => 'Gestion des Emplacements de Stock',
            'emplacements' => $this->emplacementModel->listerTousLesEmplacements()
        ];
        $this->view('emplacements/index', $data);
    }

    /**
     * Affiche le formulaire de création ou traite la soumission.
     */
  public function creer() {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
        
        $data = [
            'nom' => trim($_POST['nom']),
            'adresse' => trim($_POST['adresse']),
            'errors' => []
        ];

        // Validation simple : le nom est obligatoire
        if (empty($data['nom'])) {
            $data['errors']['nom'] = 'Le nom de l\'emplacement est obligatoire.';
        }

        if (empty($data['errors'])) {
            if ($this->emplacementModel->creerEmplacement($data)) {
                enregistrerLog("Création de l'emplacement de stock: " . $data['nom']);
                rediriger('emplacements');
            } else {
                die('Erreur lors de la création de l\'emplacement.');
            }
        } else {
            // S'il y a des erreurs, on recharge la vue avec les erreurs et les données soumises
            $data['titre'] = 'Créer un nouvel Emplacement';
            $this->view('emplacements/creer', $data);
        }

    } else {
        // Affichage initial du formulaire
        $data = [
            'titre' => 'Créer un nouvel Emplacement',
            'nom' => '',
            'adresse' => '',
            'errors' => []
        ];
        $this->view('emplacements/creer', $data);
    }
}

    /**
     * Affiche le formulaire de modification ou traite la soumission.
     */
    public function modifier($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            $data = [
                'id' => $id,
                'nom' => trim($_POST['nom']),
                'adresse' => trim($_POST['adresse']),
                'est_actif' => isset($_POST['est_actif']) ? 1 : 0
            ];

            if (!empty($data['nom'])) {
                if ($this->emplacementModel->modifierEmplacement($data)) {
                    enregistrerLog("Modification de l'emplacement ID: $id (" . $data['nom'] . ")");
                    rediriger('emplacements');
                } else {
                    die('Erreur lors de la modification.');
                }
            }
        } else {
            $emplacement = $this->emplacementModel->trouverEmplacementParId($id);
            if (!$emplacement) {
                rediriger('emplacements');
            }
            $data = [
                'titre' => 'Modifier l\'Emplacement',
                'emplacement' => $emplacement
            ];
            $this->view('emplacements/modifier', $data);
        }
    }

    //     * NOUVEAU: Affiche les détails d'un emplacement et les articles qui y sont stockés.
     
    public function voir($id) {
        $emplacement = $this->emplacementModel->trouverEmplacementParId($id);
        if (!$emplacement) {
            rediriger('emplacements');
        }

        $articlesEnStock = $this->emplacementModel->listerArticlesParEmplacementId($id);

        $data = [
            'titre' => 'Détails de l\'Emplacement : ' . htmlspecialchars($emplacement['nom']),
            'emplacement' => $emplacement,
            'articles_en_stock' => $articlesEnStock
        ];

        $this->view('emplacements/voir', $data);
    }
}
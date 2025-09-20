<?php
// /app/controllers/InventairesController.php

class InventairesController extends Controller {
    private $inventaireModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('stock_gerer')) die('Accès non autorisé.');
        $this->inventaireModel = $this->model('InventaireModel');
    }

    /**
     * Affiche la liste de tous les inventaires.
     */
    public function index() {
        $inventaires = $this->inventaireModel->listerInventaires();
        $data = [
            'titre' => 'Historique des Inventaires',
            'inventaires' => $inventaires
        ];
        $this->view('inventaires/index', $data);
    }

    /**
     * Affiche le formulaire de création d'un nouvel inventaire.
     */
    public function creer() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            
            $data = [
                'type' => $_POST['type'],
                'emplacement' => trim($_POST['emplacement']),
                'notes' => trim($_POST['notes']),
                'utilisateur_id' => $_SESSION['utilisateur_id'] // Assumes user ID is in session
            ];

            $nouvelInventaireId = $this->inventaireModel->creerInventaire($data);

            if ($nouvelInventaireId) {
                // Ajoute les articles à l'inventaire qui vient d'être créé
                $this->inventaireModel->ajouterArticlesPourInventaire($nouvelInventaireId);
                enregistrerLog("Démarrage de l'inventaire #" . $nouvelInventaireId);
                rediriger('inventaires/compter/' . $nouvelInventaireId);
            } else {
                die("Erreur lors de la création de l'inventaire.");
            }

        } else {
            $data = [
                'titre' => 'Démarrer un nouvel inventaire'
            ];
            $this->view('inventaires/creer', $data);
        }
    }

    /**
     * Affiche la page de comptage pour un inventaire spécifique.
     */
    public function compter($id) {
        $inventaire = $this->inventaireModel->trouverInventaireParId($id);

        if (!$inventaire || $inventaire['details']['statut'] !== 'En cours') {
            // Rediriger si l'inventaire n'existe pas ou est déjà validé
            rediriger('inventaires');
        }

        $data = [
            'titre' => 'Comptage Inventaire #' . $id,
            'inventaire' => $inventaire
        ];

        $this->view('inventaires/compter', $data);
    }

    /**
     * Gère la validation finale d'un inventaire.
     */
    public function valider($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $utilisateur_id = $_SESSION['utilisateur_id'];
            if ($this->inventaireModel->validerInventaire($id, $utilisateur_id)) {
                enregistrerLog("Validation de l'inventaire #" . $id);
                // flash('inventaire_message', 'Inventaire validé et stocks ajustés avec succès !');
                rediriger('inventaires/voir/' . $id);
            } else {
                die("Une erreur est survenue lors de la validation.");
            }
        } else {
            rediriger('inventaires');
        }
    }

    /**
     * Affiche le résumé d'un inventaire validé.
     */
    public function voir($id) {
        $inventaire = $this->inventaireModel->trouverInventaireParId($id);
        if (!$inventaire) {
            rediriger('inventaires');
        }

        $data = [
            'titre' => 'Résumé de l\'Inventaire #' . $id,
            'inventaire' => $inventaire
        ];

        $this->view('inventaires/voir', $data);
    }


    /**
     * API endpoint pour sauvegarder une ligne (utilisé par AJAX).
     */
    public function sauvegarderLigne() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $data = json_decode(file_get_contents("php://input"));

            $ligne_id = (int)$data->ligne_id;
            $quantite = (int)$data->quantite;
            $observation = trim(filter_var($data->observation, FILTER_SANITIZE_STRING));

            if ($this->inventaireModel->mettreAJourLigne($ligne_id, $quantite, $observation)) {
                echo json_encode(['success' => true, 'message' => 'Ligne sauvegardée']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur de sauvegarde']);
            }
        }
        exit();
    }
}

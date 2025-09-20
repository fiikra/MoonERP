<?php
class CategoriesController extends Controller {
    private $articleModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('articles_gerer')) die('Accès non autorisé.');
        $this->articleModel = $this->model('ArticleModel');
    }

    public function index() {
        $data = [
            'titre' => 'Gestion des Catégories',
            'categories' => $this->articleModel->listerCategories()
        ];
        $this->view('categories/index', $data);
    }

  public function creer() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            
            $data = [
                'nom' => trim($_POST['nom']),
                'code' => trim(strtoupper($_POST['code'])), // <-- ADDED
                'description' => trim($_POST['description']),
                'couleur' => trim($_POST['couleur'])
            ];

            // Basic validation can be added here

            if ($this->articleModel->creerCategorie($data)) {
                enregistrerLog("Création de la catégorie: " . $data['nom'] . 'par'.$_SESSION['user_id']);
                rediriger('categories');
            } else {
                die('Erreur lors de la création.');
            }
        } else {
            $data = ['titre' => 'Créer une nouvelle catégorie'];
            $this->view('categories/creer', $data);
        }
    }

   public function modifier($id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            
            $data = [
                'id' => $id,
                'nom' => trim($_POST['nom']),
                'code' => trim(strtoupper($_POST['code'])), // <-- ADDED
                'description' => trim($_POST['description']),
                'couleur' => trim($_POST['couleur'])
            ];

            if ($this->articleModel->modifierCategorie($data)) {
                enregistrerLog("Modification de la catégorie ID: $id" ."par". $_SESSION['user_id']);
                rediriger('categories');
            } else {
                die('Erreur lors de la modification.');
            }
        } else {
            $categorie = $this->articleModel->trouverCategorieParId($id);
            if (!$categorie) rediriger('categories');

            $data = [
                'titre' => 'Modifier la catégorie',
                'categorie' => $categorie
            ];
            $this->view('categories/modifier', $data);
        }
    }

   public function supprimer($id) {
        if ($this->articleModel->supprimerCategorie($id)) {
            enregistrerLog("Suppression de la catégorie ID: $id", 'WARNING Par' . $_SESSION['user_id']);
            rediriger('categories');
        } else {
            die('Erreur de suppression.');
        }
    }
}
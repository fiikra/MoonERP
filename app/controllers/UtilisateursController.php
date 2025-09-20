<?php
// /app/controllers/UtilisateursController.php

class UtilisateursController extends Controller {
    
    private $utilisateurModel;

     public function __construct() {
        $this->utilisateurModel = $this->model('UtilisateurModel');
    }




    /**
     * NOUVEAU: Vérifie si l'utilisateur est connecté avant d'accéder aux autres méthodes.
     * Si l'utilisateur n'est pas connecté, il est redirigé vers la page de connexion.
     */
    private function checkAuth() {
        if (!estConnecte()) {
            rediriger('utilisateurs/login');
        }
    }
    /**
     * NOUVEAU: Affiche la liste des utilisateurs.
     */
   /**
     * Displays the list of users. (Protected)
     */
    public function index() {
        $this->checkAuth(); // Security check
        $data = [
            'titre' => 'Gestion des Utilisateurs',
            'utilisateurs' => $this->utilisateurModel->listerUtilisateurs()
        ];
        $this->view('utilisateurs/index', $data);
    }



    // Crée un nouvel utilisateur (Protected)
 /**
     * Handles user creation. (Protected)
     */
   public function creer() {
    $this->checkAuth(); // Security check
    $roleModel = $this->model('RoleModel');
    $emplacementModel = $this->model('EmplacementModel'); // Charger le modèle d'emplacement

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
        
        $data = [
            'nom_complet' => trim($_POST['nom_complet']),
            'email' => trim($_POST['email']),
            'mot_de_passe' => trim($_POST['mot_de_passe']),
            'role_id' => trim($_POST['role_id']),
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0
        ];

        // --- Logique de création en deux étapes ---
        // 1. Créer l'utilisateur principal
        $nouvelUtilisateurId = $this->utilisateurModel->creerUtilisateur($data);

        if ($nouvelUtilisateurId) {
            // 2. Si la création réussit, assigner les emplacements de stock
            if (get_param('gestion_multi_stock') == '1') {
                $emplacements_ids = $_POST['emplacements'] ?? [];
                $this->utilisateurModel->mettreAJourEmplacementsUtilisateur($nouvelUtilisateurId, $emplacements_ids);
            }
            rediriger('utilisateurs');
        } else { 
            die('Erreur de création.'); 
        }

    } else {
        // Afficher le formulaire de création vide
        $data = [
            'titre' => 'Créer un Utilisateur',
            'roles' => $roleModel->listerRoles(),
            'tous_les_emplacements' => $emplacementModel->listerTousLesEmplacements(), // <-- Passer la liste à la vue
            'emplacements_coches' => [] // <-- Aucun emplacement n'est coché au début
        ];
        $this->view('utilisateurs/creer', $data);
    }
}

    /**
     * NOUVEAU: Gère la modification d'un utilisateur.
     */
     public function modifier($id = null) { // Make $id optional
        //$this->checkAuth();

        // If no ID is provided in the URL, redirect to the user list.
        if (is_null($id)) {
            rediriger('utilisateurs');
            return; // Stop execution
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
            $data = [
                'id' => $id,
                'nom_complet' => trim($_POST['nom_complet']),
                'email' => trim($_POST['email']),
                'mot_de_passe' => trim($_POST['mot_de_passe']), // Leave empty to not change
                'role_id' => trim($_POST['role_id']),
                'est_actif' => isset($_POST['est_actif']) ? 1 : 0
            ];

            if ($this->utilisateurModel->modifierUtilisateur($data)) {
                  if (get_param('gestion_multi_stock') == '1') {
                $emplacements_ids = $_POST['emplacements'] ?? [];
                $this->utilisateurModel->mettreAJourEmplacementsUtilisateur($id, $emplacements_ids);
            }
                // enregistrerLog("Modification de l'utilisateur ID: $id (" . $data['email'] . ")");
                rediriger('utilisateurs');
            } else { die('Erreur de modification.'); }

        } else {
        // On charge les emplacements pour les afficher dans le formulaire
        $emplacementModel = $this->model('EmplacementModel');
        $roleModel = $this->model('RoleModel');
        $data = [
            'titre' => 'Modifier un Utilisateur',
            'utilisateur' => $this->utilisateurModel->trouverUtilisateurParId($id),
            'roles' => $roleModel->listerRoles(),
            'tous_les_emplacements' => $emplacementModel->listerTousLesEmplacements(), // <-- NOUVEAU
            'emplacements_assignes' => $this->utilisateurModel->listerEmplacementsPourUtilisateur($id) // <-- NOUVEAU
        ];
        $this->view('utilisateurs/modifier', $data);
    }
    }

    /**
     * NOUVEAU: Gère la suppression d'un utilisateur.
     */
    public function supprimer($id) {
        $this->checkAuth(); // Security check
        // Empêcher l'utilisateur de se supprimer lui-même
        if ($id == $_SESSION['user_id']) {
            rediriger('utilisateurs');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $user = $this->utilisateurModel->trouverUtilisateurParId($id); // Pour le log
            if ($this->utilisateurModel->supprimerUtilisateur($id)) {
                enregistrerLog("Suppression de l'utilisateur: " . $user['email'], 'WARNING');
                rediriger('utilisateurs');
            } else { die('Erreur de suppression.'); }
        }
    }


     /**
     * NOUVEAU: Affiche les détails d'un utilisateur et ses activités.
     */
    public function voir($id) {
        $this->checkAuth(); // Security check
        $utilisateur = $this->utilisateurModel->trouverUtilisateurParId($id);
        if (!$utilisateur) {
            rediriger('utilisateurs');
        }

        // On va chercher les logs pour cet utilisateur
        $logModel = $this->model('LogModel');
        $logs = $logModel->listerLogsParUtilisateur($id);

        // On récupère aussi le nom du rôle
        $roleModel = $this->model('RoleModel');
        $roles = $roleModel->listerRoles();
        $nom_role = '';
        foreach($roles as $role) {
            if ($role['id'] == $utilisateur['role_id']) {
                $nom_role = $role['nom_role'];
                break;
            }
        }

        $data = [
            'titre' => 'Détails de l\'Utilisateur',
            'utilisateur' => $utilisateur,
            'nom_role' => $nom_role,
            'logs' => $logs
        ];

        $this->view('utilisateurs/voir', $data);
    }

   

  

    // Gère l'inscription (pour le premier utilisateur par exemple)
    public function register() {
         // Logique d'inscription similaire à celle du login :
         // 1. Vérifier si POST
         // 2. Nettoyer et valider les données (nom, email, mdp, confirmation mdp)
         // 3. Vérifier si l'email n'existe pas déjà avec le model
         // 4. Si tout est OK, appeler $this->utilisateurModel->creerUtilisateur($data)
         // 5. Rediriger vers la page de connexion avec un message de succès.
         
         // Pour l'instant, on affiche juste la vue
         $this->view('utilisateurs/register');
    }
      
         // Gère la connexion de l'utilisateur
    public function login() {
    if (estConnecte()) {
        rediriger('dashboard');
        return;
    }

    // Récupérer tous les utilisateurs pour le menu déroulant
    // Note: Vous pourriez vouloir ne lister que les utilisateurs actifs (est_actif = 1)
    $allUsers = $this->utilisateurModel->listerUtilisateurs();

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);

        $data = [
            'user_id' => $_POST['user_id'] ?? '',
            'mot_de_passe' => trim($_POST['mot_de_passe']),
            'utilisateurs' => $allUsers, // Passer la liste des utilisateurs à la vue
            'erreur_user' => '',
            'erreur_mdp' => '',
        ];

        // Validation
        if (empty($data['user_id'])) {
            $data['erreur_user'] = 'Veuillez sélectionner un utilisateur.';
        }
        if (empty($data['mot_de_passe'])) {
            $data['erreur_mdp'] = 'Veuillez entrer votre mot de passe.';
        }

        // Si pas d'erreurs de validation, on tente la connexion
        if (empty($data['erreur_user']) && empty($data['erreur_mdp'])) {
            $userToLogin = $this->utilisateurModel->trouverUtilisateurParId($data['user_id']);
            
            if ($userToLogin) {
                // La méthode de connexion du modèle doit être adaptée pour prendre un utilisateur et un mot de passe
                $loggedInUser = $this->utilisateurModel->loginAvecUtilisateur($userToLogin, $data['mot_de_passe']);

                if ($loggedInUser) {
                    $this->creerSessionUtilisateur($loggedInUser);
                } else {
                    $data['erreur_mdp'] = 'Mot de passe incorrect.';
                    $this->view('utilisateurs/login', $data);
                }
            } else {
                $data['erreur_user'] = 'Utilisateur non trouvé.';
                $this->view('utilisateurs/login', $data);
            }
        } else {
            $this->view('utilisateurs/login', $data);
        }

    } else {
        // Afficher le formulaire de connexion vide
        $data = [
            'utilisateurs' => $allUsers,
            'user_id' => '',
            'erreur_user' => '',
            'erreur_mdp' => ''
        ];
        $this->view('utilisateurs/login', $data);
    }
}

    // Crée les variables de session
     private function creerSessionUtilisateur($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom_complet'];
        $_SESSION['user_role_id'] = $user['role_id'];

        // LIGNES AJOUTÉES : Charger les permissions dans la session
        $permissions = $this->utilisateurModel->getPermissionsPourRole($user['role_id']);
        $_SESSION['user_permissions'] = $permissions;

        rediriger('dashboard'); // Rediriger APRÈS avoir tout enregistré
    }
    /**
     * Gère la déconnexion de l'utilisateur.
     */
    public function logout() {
        // Détruire toutes les variables de session.
        session_unset();
        session_destroy();
        
        // Rediriger vers la page de connexion.
        rediriger('utilisateurs/login');
    }


   
}
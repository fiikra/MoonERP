<?php
// /app/controllers/ArticlesController.php

class ArticlesController extends Controller {
    private $articleModel;
    private $stockModel;
    private $tiersModel;
    private $emplacementModel; // NEW

    public function __construct() {
        if (!estConnecte() || !Auth::can('articles_voir_liste')) die('Accès non autorisé.');
        
        $this->articleModel = $this->model('ArticleModel');
        $this->stockModel = $this->model('StockModel');
        $this->tiersModel = $this->model('TiersModel');
        $this->emplacementModel = $this->model('EmplacementModel'); // NEW
    }
    // Affiche la liste des articles
    public function index() {
        $articles = $this->articleModel->listerArticles();
        $data = [
            'titre' => 'Gestion des Articles',
            'articles' => $articles
        ];
        $this->view('articles/index', $data);
    }



     /**
     * NEW: API endpoint to generate a unique internal barcode.
     * This is called via AJAX from the article creation form.
     */
    public function api_generer_code_barre() {
        // Ensure this can't be accessed improperly
        if (!estConnecte() || !Auth::can('articles_gerer')) {
            $this->jsonResponse(['success' => false, 'message' => 'Accès non autorisé.'], 403);
            return;
        }

        try {
            // Call the existing method in the model to generate the code
            $codeBarre = $this->articleModel->genererCodeBarreInterne();
            $this->jsonResponse(['success' => true, 'code_barre' => $codeBarre]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la génération du code-barres.'], 500);
        }
    }


     public function api_generer_reference() {
        if (!estConnecte() || !Auth::can('articles_gerer')) {
            $this->jsonResponse(['success' => false, 'message' => 'Accès non autorisé.'], 403);
            return;
        }

        $categorie_id = filter_input(INPUT_GET, 'categorie_id', FILTER_VALIDATE_INT);

        if (!$categorie_id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID de catégorie manquant ou invalide.'], 400);
            return;
        }

        try {
            // Call the existing method in the model to generate the reference
            $reference = $this->articleModel->genererReferencePourCategorie($categorie_id);
            $this->jsonResponse(['success' => true, 'reference' => $reference]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la génération de la référence.'], 500);
        }
    }


     /**
     * Private helper to return a JSON response.
     * This ensures consistent API responses.
     */
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    // Gère la création d'un article (affichage du formulaire et traitement)
  // In /app/controllers/ArticlesController.php
public function creer() {
    $fournisseurs = $this->tiersModel->listerTiersParType('Fournisseur');
    $categories = $this->articleModel->listerCategories();
     $emplacements = $this->emplacementModel->listerTousLesEmplacements();


    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
        
        // This is the full data array, used for both logic and for repopulating the view on error
        $data = [
            'titre' => 'Créer un nouvel article',
            'reference_mode' => $_POST['reference_mode'],
            'code_barre_mode' => $_POST['code_barre_mode'],
            'reference' => trim($_POST['reference'] ?? ''), // FIX for Warning
            'designation' => trim($_POST['designation']),
            'code_barre' => trim($_POST['code_barre'] ?? ''),
            'categorie_id' => !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null,
            'marque' => trim($_POST['marque']),
            'fournisseur_id' => !empty($_POST['fournisseur_id']) ? (int)$_POST['fournisseur_id'] : null,
            'description' => trim($_POST['description']),
            'image_url' => '',
            'prix_achat_ht' => (float)str_replace(',', '.', $_POST['prix_achat_ht']),
            'prix_vente_ht' => (float)str_replace(',', '.', $_POST['prix_vente_ht']),
            'tva_taux' => !empty($_POST['tva_taux']) ? (float)$_POST['tva_taux'] : (float)get_param('taux_tva_defaut'),
            'est_taxable' => isset($_POST['est_taxable']) ? 1 : 0,
            'prix_promo_ht' => !empty($_POST['prix_promo_ht']) ? (float)str_replace(',', '.', $_POST['prix_promo_ht']) : null,
            'est_stocke' => isset($_POST['est_stocke']) ? 1 : 0,
            'stock_alerte' => (int)$_POST['stock_alerte'],
            'stock_maximum' => !empty($_POST['stock_maximum']) ? (int)$_POST['stock_maximum'] : null,
            'lieu_stockage' => trim($_POST['lieu_stockage']),
            'suivi_lot_serie' => isset($_POST['suivi_lot_serie']) ? 1 : 0,
            'est_perissable' => isset($_POST['est_perissable']) ? 1 : 0,
            'est_bloque_a_la_vente' => isset($_POST['est_bloque_a_la_vente']) ? 1 : 0,
             'emplacements' => $emplacements, // <-- AJOUTER,
            'notes' => trim($_POST['notes']),
            'categories' => $categories,
            'fournisseurs' => $fournisseurs,
            'errors' => []
        ];

        // --- VALIDATION & GENERATION ---
        if ($data['reference_mode'] === 'auto') {
            if (empty($data['categorie_id'])) {
                $data['errors']['categorie_id'] = 'Veuillez sélectionner une catégorie pour la génération automatique.';
            } else {
                $data['reference'] = $this->articleModel->genererReferencePourCategorie($data['categorie_id']);
            }
        } elseif (empty($data['reference'])) {
            $data['errors']['reference'] = 'La référence manuelle ne peut pas être vide.';
        }

        if ($data['code_barre_mode'] === 'auto') {
            $data['code_barre'] = $this->articleModel->genererCodeBarreInterne();
        }

        if (empty($data['designation'])) {
            $data['errors']['designation'] = 'Veuillez entrer une désignation.';
        }

        // Check if there are no errors
        if (empty($data['errors'])) {
            // ... (your image upload logic)

            // FIX for Fatal Error: Create a clean array containing only the data for the database
            $articleData = [
                'reference' => $data['reference'],
                'designation' => $data['designation'],
                'code_barre' => $data['code_barre'],
                'marque' => $data['marque'],
                'fournisseur_id' => $data['fournisseur_id'],
                'description' => $data['description'],
                'categorie_id' => $data['categorie_id'],
                'image_url' => $data['image_url'],
                'prix_achat_ht' => $data['prix_achat_ht'],
                'prix_vente_ht' => $data['prix_vente_ht'],
                'prix_promo_ht' => $data['prix_promo_ht'],
                'est_taxable' => $data['est_taxable'],
                'tva_taux' => $data['tva_taux'],
                'est_stocke' => $data['est_stocke'],
                'stock_alerte' => $data['stock_alerte'],
                'stock_maximum' => $data['stock_maximum'],
                'lieu_stockage' => $data['lieu_stockage'],
                'suivi_lot_serie' => $data['suivi_lot_serie'],
                'est_perissable' => $data['est_perissable'],
                'est_bloque_a_la_vente' => $data['est_bloque_a_la_vente'],
                'notes' => $data['notes'],
                'emplacements' => $emplacements
            ];

            // Pass the clean array to the model
            if ($this->articleModel->creerArticle($articleData)) {
                rediriger('articles');
            } else {
                die('Erreur lors de la création de l\'article.');
            }
        }
        
        // If there were errors, reload the view with the full $data array
        $this->view('articles/creer', $data);

    } else {
        // Display empty form for a GET request
        $data = [
            'titre' => 'Créer un nouvel article',
            'categories' => $categories,
            'fournisseurs' => $fournisseurs,
            'emplacements' => $emplacements
        ];
        $this->view('articles/creer', $data);
    }
}

   public function modifier($id) {
    // 1. Charger les données nécessaires pour les listes déroulantes
    $fournisseurs = $this->tiersModel->listerTiersParType('Fournisseur');
    $categories = $this->articleModel->listerCategories();
    $emplacements = $this->emplacementModel->listerTousLesEmplacements();
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);

        // 2. Construire le tableau de données complet avec les valeurs soumises
        $data = [
            'id' => $id,
            'titre' => 'Modifier l\'article',
            'reference' => trim($_POST['reference']),
            'designation' => trim($_POST['designation']),
            'code_barre' => trim($_POST['code_barre'] ?? ''),
            'categorie_id' => !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null,
            'marque' => trim($_POST['marque']),
            'fournisseur_id' => !empty($_POST['fournisseur_id']) ? (int)$_POST['fournisseur_id'] : null,
            'description' => trim($_POST['description']),
            'current_image' => trim($_POST['current_image']),
            'image_url' => trim($_POST['current_image']), // Start with current image
            'prix_achat_ht' => (float)str_replace(',', '.', $_POST['prix_achat_ht']),
            'prix_vente_ht' => (float)str_replace(',', '.', $_POST['prix_vente_ht']),
            'tva_taux' => !empty($_POST['tva_taux']) ? (float)$_POST['tva_taux'] : (float)get_param('taux_tva_defaut'),
            'est_taxable' => isset($_POST['est_taxable']) ? 1 : 0,
            'prix_promo_ht' => !empty($_POST['prix_promo_ht']) ? (float)str_replace(',', '.', $_POST['prix_promo_ht']) : null,
            'est_stocke' => isset($_POST['est_stocke']) ? 1 : 0,
            'stock_alerte' => (int)$_POST['stock_alerte'],
            'stock_maximum' => !empty($_POST['stock_maximum']) ? (int)$_POST['stock_maximum'] : null,
            'lieu_stockage' => trim($_POST['lieu_stockage']),
            'suivi_lot_serie' => isset($_POST['suivi_lot_serie']) ? 1 : 0,
            'est_perissable' => isset($_POST['est_perissable']) ? 1 : 0,
            'est_bloque_a_la_vente' => isset($_POST['est_bloque_a_la_vente']) ? 1 : 0,
            'notes' => trim($_POST['notes']),
            // Inclure les listes pour re-populer les menus en cas d'erreur
            'categories' => $categories,
            'fournisseurs' => $fournisseurs,
            'emplacements' => $emplacements,
            'errors' => []
        ];

        // 3. Valider les données
        if (empty($data['designation'])) {
            $data['errors']['designation'] = 'Veuillez entrer une désignation.';
        }
        
        // 4. S'il n'y a pas d'erreurs, procéder à la mise à jour
        if (empty($data['errors'])) {
            // Gérer le téléchargement de l'image
            if (!empty($_FILES['image']['name'])) {
                // ... (votre logique de téléchargement d'image ici pour définir $data['image_url'])
            }

            // 5. Créer un tableau "propre" pour la base de données
            $articleData = [
                'id' => $data['id'],
                'reference' => $data['reference'],
                'designation' => $data['designation'],
                'code_barre' => $data['code_barre'],
                'marque' => $data['marque'],
                'fournisseur_id' => $data['fournisseur_id'],
                'description' => $data['description'],
                'categorie_id' => $data['categorie_id'],
                'image_url' => $data['image_url'],
                'prix_achat_ht' => $data['prix_achat_ht'],
                'prix_vente_ht' => $data['prix_vente_ht'],
                'prix_promo_ht' => $data['prix_promo_ht'],
                'est_taxable' => $data['est_taxable'],
                'tva_taux' => $data['tva_taux'],
                'est_stocke' => $data['est_stocke'],
                'stock_alerte' => $data['stock_alerte'],
                'stock_maximum' => $data['stock_maximum'],
                'lieu_stockage' => $data['lieu_stockage'],
                'suivi_lot_serie' => $data['suivi_lot_serie'],
                'est_perissable' => $data['est_perissable'],
                'est_bloque_a_la_vente' => $data['est_bloque_a_la_vente'],
                'notes' => $data['notes']
            ];

            // 6. Passer le tableau propre au modèle
            if ($this->articleModel->modifierArticle($articleData)) {
                enregistrerLog("Article # ". $articleData['reference'] . " modifié par #" . $_SESSION['user_id']);
                rediriger('articles');
            } else {
                die('Erreur lors de la modification.');
            }
        }
        
        // 7. S'il y a des erreurs, recharger la vue avec les données soumises
        $this->view('articles/modifier', $data);

    } else {
        // Gérer la requête GET initiale (inchangé)
        $article = $this->articleModel->trouverArticleParId($id);
        if (!$article) {
            rediriger('articles');
        }

        $data = [
            'titre' => 'Modifier l\'article',
            // La vue utilisera directement les clés du tableau $data
            'id' => $article['id'],
            'reference' => $article['reference'],
            'designation' => $article['designation'],
            'code_barre' => $article['code_barre'],
            'categorie_id' => $article['categorie_id'],
            'marque' => $article['marque'],
            'fournisseur_id' => $article['fournisseur_id'],
            'description' => $article['description'],
            'current_image' => $article['image_url'],
            'image_url' => $article['image_url'],
            'prix_achat_ht' => $article['prix_achat_ht'],
            'prix_vente_ht' => $article['prix_vente_ht'],
            'tva_taux' => $article['tva_taux'],
            'est_taxable' => $article['est_taxable'],
            'prix_promo_ht' => $article['prix_promo_ht'],
            'est_stocke' => $article['est_stocke'],
            'stock_alerte' => $article['stock_alerte'],
            'stock_maximum' => $article['stock_maximum'],
            'lieu_stockage' => $article['lieu_stockage'],
            'suivi_lot_serie' => $article['suivi_lot_serie'],
            'est_perissable' => $article['est_perissable'],
            'est_bloque_a_la_vente' => $article['est_bloque_a_la_vente'] ?? 0,
            'notes' => $article['notes'],
            'categories' => $categories,
            'fournisseurs' => $fournisseurs,
            
        ];
        
        $this->view('articles/modifier', $data);
    }
}
private function uploadImage($file) {
    $targetDir = "uploads/articles/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid() . '.' . $imageFileType;
    $targetFile = $targetDir . $fileName;

    // Check if image file is a actual image
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'error' => 'Le fichier n\'est pas une image'];
    }

    // Check file size (max 2MB)
    if ($file['size'] > 2000000) {
        return ['success' => false, 'error' => 'L\'image est trop volumineuse (max 2MB)'];
    }

    // Allow certain file formats
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        return ['success' => false, 'error' => 'Seuls JPG, JPEG, PNG & GIF sont autorisés'];
    }

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => true, 'path' => $targetFile];
    } else {
        return ['success' => false, 'error' => 'Erreur lors du téléchargement'];
    }
}
    
     /**
     * NOUVEAU: Affiche les détails d'un article et son historique de stock.
     */
    public function voir($id) {
        $article = $this->articleModel->trouverArticleParId($id);
        if (!$article) {
            rediriger('articles');
        }

        // Récupérer l'historique des mouvements pour cet article
        $mouvements = $this->stockModel->listerMouvementsParArticle($id);

        $data = [
            'titre' => 'Détails de l\'article',
            'article' => $article,
            'mouvements' => $mouvements
        ];
        
        $this->view('articles/voir', $data);
    }

    // Gère la suppression (devrait être en POST pour la sécurité)
    public function supprimer($id) {
        // This action should only be performed via POST for security
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Step 1: Fetch the article's data BEFORE deleting it
            $article = $this->articleModel->trouverArticleParId($id);

            if ($article) {
                if ($this->articleModel->supprimerArticle($id)) {
                    // Step 2: Use the fetched data for the log message
                    enregistrerLog("Article # ". $article['reference'] . " supprimé par #" . $_SESSION['user_id']);
                    rediriger('articles');
                } else {
                    die('Erreur de suppression.');
                }
            } else {
                die('Article non trouvé.');
            }
        } else {
            // If not a POST request, redirect or show an error.
            // This prevents accidental deletion via a simple link.
            rediriger('articles');
        }
    }
}
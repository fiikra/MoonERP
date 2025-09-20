<?php
// /app/controllers/StockController.php

class StockController extends Controller {
    private $stockModel;
    private $articleModel;
     private $emplacementModel; // NEW

    public function __construct() {
        if (!estConnecte()) {
            rediriger('utilisateurs/login');
        }
        $this->stockModel = $this->model('StockModel');
        $this->articleModel = $this->model('ArticleModel'); // On en a besoin pour récupérer les infos de l'article
        $this->emplacementModel = $this->model('EmplacementModel');
    }




      private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }


     public function api_rechercher_articles() {
        if (!Auth::can('stock_gerer')) {
            $this->jsonResponse(['success' => false, 'message' => 'Accès non autorisé.'], 403);
            return;
        }
        
        $query = trim($_GET['q'] ?? '');
        
        // Ne pas lancer de recherche si la requête est trop courte
        if (strlen($query) < 2) {
            $this->jsonResponse(['articles' => []]);
            return;
        }

        // Utilise la méthode de recherche existante dans le modèle d'article
        $articles = $this->articleModel->rechercherArticlesParNomOuCode($query);
        $this->jsonResponse(['articles' => $articles]);
    }


      public function transfert() {
        if (!Auth::can('stock_gerer')) die('Accès non autorisé.');

        $data = [
            'titre' => 'Effectuer un Transfert de Stock',
            'emplacements' => $this->emplacementModel->listerTousLesEmplacements()
        ];
        $this->view('stock/transfert', $data);
    }



    /**
     * NEW: Processes the stock transfer form submission.
     */
    public function enregistrerTransfert() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::can('stock_gerer')) {
            rediriger('stock/transfert');
        }

        $data = json_decode(file_get_contents("php://input"), true);
        
        // Basic Validation
        if (empty($data['lignes']) || empty($data['emplacement_source_id']) || empty($data['emplacement_dest_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Données manquantes.']);
            exit;
        }

        $data['utilisateur_id'] = $_SESSION['user_id'];
        
        $transfert_id = $this->stockModel->enregistrerTransfert($data);

        if ($transfert_id) {
            enregistrerLog("Création du transfert de stock ID: " . $transfert_id);
            echo json_encode(['success' => true, 'message' => 'Transfert enregistré !', 'transfert_id' => $transfert_id]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du transfert.']);
        }
        exit;
    }

    // Affiche le formulaire pour ajouter du stock
  
public function entree($article_id) {
    if (!Auth::can('stock_ajuster')) {
        die('Accès non autorisé.');
    }
    
    $article = $this->articleModel->trouverArticleParId($article_id);
    if (!$article) {
        rediriger('articles');
    }

    // On charge les emplacements, même pour la gestion des erreurs POST
    $emplacements = (get_param('gestion_multi_stock') == '1')
                    ? $this->emplacementModel->listerTousLesEmplacements()
                    : [];

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $quantite = (int)($_POST['quantite'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        $emplacement_id = (int)($_POST['emplacement_id'] ?? 0);

        $errors = [];
        // NOUVELLE VALIDATION : La référence (notes) est maintenant obligatoire
        if (empty($notes)) {
            $errors['notes'] = "Une référence de document (BL, facture...) est obligatoire.";
        }
        // NOUVELLE VALIDATION : L'emplacement est obligatoire si le multi-stock est actif
        if (get_param('gestion_multi_stock') == '1' && empty($emplacement_id)) {
            $errors['emplacement'] = "Veuillez sélectionner un emplacement de destination.";
        }

        if ($quantite > 0 && empty($errors)) {
            $data = [
                'article_id' => $article_id,
                'emplacement_id' => $emplacement_id, // <-- AJOUTÉ : L'ID de l'emplacement est maintenant inclus
                'type_mouvement' => 'entree',
                'quantite' => $quantite,
                'prix_unitaire_ht' => $article['prix_achat_ht'],
                'utilisateur_id' => $_SESSION['user_id'],
                'notes' => $notes
            ];

            if ($this->stockModel->creerMouvement($data)) {
                // NOUVEAU : On enregistre l'action dans les logs
                $log_message = "Entrée manuelle de {$quantite} x {$article['designation']} (Réf: {$notes})";
                if ($emplacement_id) {
                    $emplacement = $this->emplacementModel->trouverEmplacementParId($emplacement_id);
                    $log_message .= " dans l'emplacement '{$emplacement['nom']}'.";
                }
                enregistrerLog($log_message);
                
                rediriger('articles/voir/' . $article_id);
            } else {
                die('Erreur lors de l\'enregistrement du mouvement.');
            }
        } else {
            // S'il y a des erreurs, on recharge la vue avec les erreurs
            $data = [
                'titre' => 'Entrée de Stock',
                'article' => $article,
                'emplacements' => $emplacements,
                'errors' => $errors,
                'post_data' => $_POST // Pour re-remplir les champs
            ];
            $this->view('stock/entree', $data);
        }

    } else {
        // Affichage initial du formulaire
        $data = [
            'titre' => 'Entrée de Stock',
            'article' => $article,
            'emplacements' => $emplacements,
            'errors' => []
        ];
        $this->view('stock/entree', $data);
    }
}
    // Affiche la page d'historique pour un article
    public function historique($article_id) {
        $article = $this->articleModel->trouverArticleParId($article_id);
        if (!$article) rediriger('articles');

        $mouvements = $this->stockModel->listerMouvementsParArticle($article_id);

        $data = [
            'titre' => 'Historique de stock pour : ' . htmlspecialchars($article['designation']),
            'article' => $article,
            'mouvements' => $mouvements
        ];

        $this->view('stock/historique', $data);
    }

    // On pourrait ajouter une méthode `sortie($article_id)` sur le même principe pour les pertes.
}
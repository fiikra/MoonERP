<?php
// /app/controllers/UploadController.php

class UploadController extends Controller {

    public function __construct() {
        if (!estConnecte()) {
            // Seuls les utilisateurs connectés peuvent uploader
            die(json_encode(['success' => false, 'message' => 'Accès non autorisé.']));
        }
    }

    /**
     * Gère le téléversement du logo de l'entreprise.
     */
    public function logo() {
        if (!Auth::can('parametres_gerer')) die('Accès non autorisé.');

        if (isset($_FILES['logo_upload']) && $_FILES['logo_upload']['error'] == 0) {
            $file = $_FILES['logo_upload'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            
            if (in_array($file['type'], $allowedTypes) && $file['size'] < 2000000) { // 2MB max
                $uploadDir = ROOT . '/public/uploads/logos/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFileName = 'logo.' . $fileExtension;
                $destination = $uploadDir . $newFileName;
                
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Mettre à jour le chemin dans les paramètres
                    $parametreModel = $this->model('ParametreModel');
                    $dbPath = '/uploads/logos/' . $newFileName;
                    $parametreModel->sauvegarderParametres(['logo_url' => $dbPath]);
                    
                    enregistrerLog("Le logo de l'entreprise a été mis à jour.");
                    rediriger('parametres');
                }
            }
        }
        // Gérer l'erreur si l'upload échoue
        rediriger('parametres?erreur=upload');
    }

    // Nous ajouterons ici les méthodes pour les images d'articles et les documents

    public function articleImage($article_id) {
    if (!Auth::can('articles_gerer')) die('Accès non autorisé.');

    if (isset($_FILES['article_image']) && $_FILES['article_image']['error'] == 0) {
        $file = $_FILES['article_image'];
        // ... (logique de validation similaire au logo)
        
        $uploadDir = ROOT . '/public/uploads/articles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        // On nomme l'image avec l'ID de l'article pour garantir l'unicité
        $newFileName = $article_id . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            // Mettre à jour le chemin dans la table articles
            $articleModel = $this->model('ArticleModel');
            $dbPath = '/uploads/articles/' . $newFileName;
            $articleModel->updateImagePath($article_id, $dbPath); // Nouvelle méthode à créer
            
            enregistrerLog("Image mise à jour pour l'article ID #$article_id.");
            rediriger('articles/voir/' . $article_id);
        }
    }
    rediriger('articles/voir/' . $article_id . '?erreur=upload');
}


public function documentTiers($tiers_id) {
    if (!Auth::can('documents_tiers_gerer')) {
        die("Accès non autorisé.");
    }

    // Vérifier si un fichier a bien été envoyé
    if (isset($_FILES['document_upload']) && $_FILES['document_upload']['error'] == 0) {
        $file = $_FILES['document_upload'];
        
        // 1. Validation du type et de la taille
        if ($file['type'] !== 'application/pdf' || $file['size'] > 5000000) { // 5MB max
            // Redirige avec un message d'erreur si le fichier est invalide
            rediriger('tiers/voir/' . $tiers_id . '?erreur=upload_pdf');
            return;
        }

        // 2. Préparation du chemin et du nom de fichier
        $uploadDir = ROOT . '/public/uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $nomOriginal = pathinfo($file['name'], PATHINFO_FILENAME);
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Sécuriser le nom du fichier pour éviter les caractères problématiques
        $nomSecurise = preg_replace("/[^a-zA-Z0-9_-]/", "", $nomOriginal);
        $newFileName = $tiers_id . '_' . $nomSecurise . '_' . time() . '.' . $fileExtension;
        
        $destination = $uploadDir . $newFileName;
        
        // 3. Déplacement du fichier
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            // 4. Enregistrement en base de données
            $documentModel = $this->model('DocumentModel');
            $data = [
                'tiers_id' => $tiers_id,
                'nom' => trim($_POST['nom_document']),
                'chemin' => '/uploads/documents/' . $newFileName,
                'user_id' => $_SESSION['user_id']
            ];

            if ($documentModel->creerDocument($data)) {
                enregistrerLog("Upload du document '" . $data['nom'] . "' pour le tiers ID #$tiers_id.");
                // La redirection est gérée par la méthode appelante (TiersController)
                return; 
            }
        }
    }
    // Si l'upload échoue pour une raison quelconque, on redirige avec une erreur
    rediriger('tiers/voir/' . $tiers_id . '?erreur=upload_general');
}

public function factureFournisseur() {
    if (!Auth::can('achats_gerer')) {
        return ['success' => false, 'error' => 'Accès non autorisé.'];
    }

    if (isset($_FILES['facture_pdf']) && $_FILES['facture_pdf']['error'] == 0) {
        $file = $_FILES['facture_pdf'];
        
        if ($file['type'] !== 'application/pdf' || $file['size'] > 5000000) { // 5MB max
            return ['success' => false, 'error' => 'Le fichier doit être un PDF de moins de 5MB.'];
        }

        $uploadDir = ROOT . '/public/uploads/factures_fournisseurs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $newFileName = 'facture_' . time() . '_' . uniqid() . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $dbPath = '/uploads/factures_fournisseurs/' . $newFileName;
            return ['success' => true, 'path' => $dbPath];
        }
    }
    return ['success' => false, 'error' => 'Aucun fichier reçu ou erreur de téléversement.'];
}
}
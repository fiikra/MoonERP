<?php
// /app/controllers/AchatsController.php

class AchatsController extends Controller {
    private $achatModel;
    private $devisModel;
    private $parametreModel;
    private $tiersModel;
    private $utilisateurModel; 
     private $emplacementModel; // NEW


    public function __construct() {
        if (!estConnecte() || !Auth::can('achats_voir_liste')) die('Accès non autorisé.');
        $this->achatModel = $this->model('AchatModel');
          $this->devisModel = $this->model('DevisFournisseurModel'); 
        $this->parametreModel = $this->model('ParametreModel');
        $this->tiersModel = $this->model('TiersModel');
        $this->utilisateurModel = $this->model('UtilisateurModel');
         $this->emplacementModel = $this->model('EmplacementModel'); // NEW
    }

    // Affiche la liste des commandes fournisseurs
    public function index() {
        $achatModel = $this->model('AchatModel');
        $data = [
            'titre' => 'Commandes Fournisseurs',
            'commandes' => $achatModel->listerToutesLesCommandes()
        ];
        $this->view('achats/index', $data);
    }


   public function api_search_fournisseurs() {
        $tiersModel = $this->model('TiersModel');
        $query = trim($_GET['q'] ?? '');
        if (strlen($query) < 1) { // Search from the first character
            $this->jsonResponse(['success' => true, 'fournisseurs' => []]);
            return;
        }
        $fournisseurs = $tiersModel->rechercherTiersParNom($query, 'Fournisseur');
        $this->jsonResponse(['success' => true, 'fournisseurs' => $fournisseurs]);
    }



// NOUVELLE MÉTHODE pour transformer un devis en commande
// REMPLACEZ l'ancienne méthode creerDepuisDevis par celle-ci
public function creerDepuisDevis($devis_id) {
    if (!Auth::can('achats_gerer')) die('Accès non autorisé.');

    // 1. Récupérer les informations du devis et ses lignes
    $devis = $this->devisModel->trouverDevisParId($devis_id);
    if (!$devis || $devis['statut'] !== 'En attente') {
        rediriger('achats/devis'); // Redirige si le devis n'est pas valide
        return;
    }
    $lignes_devis = $this->devisModel->listerLignesParDevisId($devis_id);
    
    // 2. Récupérer les informations complètes du fournisseur (pour le solde crédit)
    $tiersModel = $this->model('TiersModel');
    $fournisseur = $tiersModel->trouverTiersParId($devis['fournisseur_id']);

    // 3. Préparer les données pour la page de création de commande
    $dataPourCommande = [
        'fournisseur' => $fournisseur, // On passe l'objet fournisseur complet
        'lignes' => array_map(function($ligne) {
            return [
                'id' => $ligne['article_id'],
                'designation' => $ligne['designation'],
                'quantite' => $ligne['quantite'],
                'prix_achat' => $ligne['prix_achat_unitaire_ht']
            ];
        }, $lignes_devis),
        'est_taxable' => ($devis['est_taxable'] == 1),
        'notes' => "Commande basée sur le devis fournisseur #" . $devis['id']
    ];

    // 4. Stocker ces données dans la session et rediriger
    $_SESSION['commande_depuis_devis'] = $dataPourCommande;
    rediriger('achats/creer');
}

/**
 * Affiche la liste des devis fournisseurs.
 */
public function devis() {
    // Utilise la nouvelle méthode pour récupérer les données
    $devis = $this->devisModel->listerTousLesDevis();

    $data = [
        'titre' => 'Devis Fournisseurs',
        'devis' => $devis // Passe les devis récupérés à la vue
    ];
    $this->view('achats/devis_index', $data);
}


/**
 * Affiche le formulaire de création de devis.
 */
public function creer_devis() {
    $parametreModel = $this->model('ParametreModel');
    $taux_tva_defaut = $parametreModel->getParametre('taux_tva_defaut_achat') ?? 19;

    $data = [
        'titre' => 'Créer un nouveau Devis Fournisseur',
        'taux_tva_defaut' => $taux_tva_defaut
    ];
    $this->view('achats/devis_creer', $data);
}

/**
 * Affiche les détails d'un devis spécifique.
 */
public function voir_devis($id) {
    $devis = $this->devisModel->trouverDevisParId($id);
    if (!$devis) {
        rediriger('achats/devis');
    }

    $lignes = $this->devisModel->listerLignesParDevisId($id);

    $data = [
        'titre' => 'Détails du Devis ' . ($devis['numero_devis'] ?? 'N°' . $devis['id']),
        'devis' => $devis,
        'lignes' => $lignes
    ];
    
    $this->view('achats/devis_voir', $data);
}

/**
 * Traite la soumission du formulaire de création de devis.
 * C'est une méthode qui répond à une requête AJAX (similaire à 'enregistrer').
 */
public function enregistrer_devis() {
    // ... (début de la méthode inchangé)

    $data = json_decode(file_get_contents("php://input"), true);
    $lignes = $data['lignes'] ?? [];
    $est_taxable = $data['est_taxable'] ?? false; // On récupère la nouvelle variable

    // ... (validation inchangée)

    // Calculs mis à jour
    $total_ht = array_reduce($lignes, function($sum, $ligne) {
        return $sum + ($ligne['prix_achat'] * $ligne['quantite']);
    }, 0);
    
    $total_tva = 0;
    if ($est_taxable) {
        $parametreModel = $this->model('ParametreModel');
        $taux_tva_defaut = (float)$parametreModel->getParametre('taux_tva_defaut_achat') ?? 19;
        $total_tva = $total_ht * ($taux_tva_defaut / 100);
    }
    
    $total_ttc = $total_ht + $total_tva;

    $data_devis = [
        'fournisseur_id' => $data['fournisseur_id'],
        'utilisateur_id' => $_SESSION['user_id'],
        'date_devis' => $data['date_devis'] ?? date('Y-m-d'),
        'date_validite' => $data['date_validite'] ?? null,
        'montant_ht' => $total_ht,
        'montant_tva' => $total_tva, // TVA maintenant correcte
        'montant_ttc' => $total_ttc,
        'est_taxable' => $est_taxable ? 1 : 0, // On sauvegarde le choix
        'notes' => $data['notes'] ?? ''
    ];

    $devis_id = $this->devisModel->creerDevis($data_devis, $lignes);


    if ($devis_id) {
        enregistrerLog("Création du Devis Fournisseur ID: " . $devis_id);
        $this->jsonResponse(['success' => true, 'message' => 'Devis créé !', 'devis_id' => $devis_id]);
    } else {
        $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la création du devis.'], 500);
    }
}

    /**
     * NOUVEAU: Endpoint API pour la recherche d'articles.
     */
    public function api_search_articles() {
        $articleModel = $this->model('ArticleModel');
        $query = trim($_GET['q'] ?? '');
        if (strlen($query) < 2) {
            $this->jsonResponse(['success' => true, 'articles' => []]);
            return;
        }
        $articles = $articleModel->rechercherArticlesParNomOuCode($query);
        $this->jsonResponse(['success' => true, 'articles' => $articles]);
    }

    /**
     * Helper privé pour retourner une réponse au format JSON.
     */
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    // Affiche le formulaire de création de commande
 public function creer() {
    // Vérifier s'il y a des données de devis dans la session
    $data_devis = null;
    if (isset($_SESSION['commande_depuis_devis'])) {
        $data_devis = $_SESSION['commande_depuis_devis'];
        unset($_SESSION['commande_depuis_devis']); // Nettoyer la session après usage
    }

    $tiersModel = $this->model('TiersModel');
    $articleModel = $this->model('ArticleModel');
    $parametreModel = $this->model('ParametreModel'); // Assurez-vous qu'il est chargé
    
    $data = [
        'titre' => 'Créer une Commande Fournisseur',
        'fournisseurs' => $tiersModel->listerTiersParType('Fournisseur'),
        'articles' => $articleModel->listerArticles(),
        'parametres' => [ // Assurez-vous de passer les paramètres à la vue
            'taux_tva_defaut_achat' => $parametreModel->getParametre('taux_tva_defaut_achat') ?? 19
        ],
        'data_devis' => $data_devis // On passe les données du devis à la vue
    ];
    $this->view('achats/creer', $data);
}
   

     // MODIFIÉ: Gère la logique de TVA, timbre, paiement et crédit fournisseur
    public function enregistrer() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') die('Méthode non autorisée');

        $data = json_decode(file_get_contents("php://input"), true);
        $lignes = $data['lignes'] ?? [];

        if (empty($data['fournisseur_id']) || empty($lignes)) {
            $this->jsonResponse(['success' => false, 'message' => 'Fournisseur ou articles manquants.'], 400);
            return;
        }

        $total_ht = 0;
        foreach ($lignes as $ligne) {
            $total_ht += (float)$ligne['prix_achat'] * (int)$ligne['quantite'];
        }

        $total_tva = 0;
        if ($data['est_taxable']) {
            $parametreModel = $this->model('ParametreModel');
            $taux_tva_defaut = (float)$parametreModel->getParametre('taux_tva_defaut') ?? 19;
            $total_tva = $total_ht * ($taux_tva_defaut / 100);
        }

        $total_avant_timbre = $total_ht + $total_tva;
        $timbre = 0;
        if (($data['methode_paiement'] ?? '') == 'Especes' && function_exists('calculerDroitDeTimbre')) {
            $timbre = calculerDroitDeTimbre($total_avant_timbre);
        }

        $total_ttc = $total_avant_timbre + $timbre;
        $credit_utilise = (float)($data['credit_utilise'] ?? 0);
        $montant_paye = (float)($data['montant_paye'] ?? 0) + $credit_utilise;
        
        $notes = $data['notes'] ?? '';
        if ($credit_utilise > 0) {
            $notes .= "\nCrédit fournisseur de " . number_format($credit_utilise, 2) . " DA utilisé.";
        }

        $data_commande = [
            'fournisseur_id' => $data['fournisseur_id'],
            'utilisateur_id' => $_SESSION['user_id'],
            'montant_ht' => $total_ht,
            'montant_tva' => $total_tva,
            'montant_timbre' => $timbre,
            'montant_ttc' => $total_ttc,
            'montant_paye' => $montant_paye?? 0,
            'methode_paiement' => $data['methode_paiement'],
            'reference_paiement' => $data['reference_paiement'] ?? null,
            'notes' => trim($notes)
        ];

        $commande_id = $this->achatModel->creerCommande($data_commande, $lignes);

        if ($commande_id) {

             $notificationModel = $this->model('NotificationModel');
            
            // On cible les utilisateurs qui ont le droit de gérer les achats (ou de valider)
            $validateurs_ids = $this->utilisateurModel->listerUtilisateursParPermission('achats_gerer');

            foreach ($validateurs_ids as $user_id) {
                $notificationModel->creerNotification([
                    'utilisateur_id' => $user_id,
                    'type' => 'info',
                    'message' => "Nouvelle commande #" . $commande_id . " à valider.",
                    'lien' => '/achats/voir/' . $commande_id
                ]);
            }

            $tiersModel = $this->model('TiersModel');
            if ($credit_utilise > 0) {
                // Pour un fournisseur, un crédit utilisé signifie qu'on leur doit MOINS.
                $tiersModel->mettreAJourSoldeCredit($data['fournisseur_id'], $credit_utilise);
            }
            // Le montant restant est une dette envers le fournisseur.
            $montant_restant = $total_ttc - $montant_paye;
            if ($montant_restant > 0) {
                $tiersModel->mettreAJourSoldeCredit($data['fournisseur_id'], -$montant_restant);
            }

            enregistrerLog("Création Commande Fournisseur ID: " . $commande_id);
            $this->jsonResponse(['success' => true, 'message' => 'Commande créée !', 'commande_id' => $commande_id]);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la création.'], 500);
        }
    }
     /**
     * NOUVEAU: Affiche la page pour réceptionner une commande.
     */
    public function recevoir($commande_id) {
        $commande = $this->achatModel->trouverCommandeParId($commande_id);
        // NOUVEAU CODE
if (!$commande || ($commande['statut'] != 'Validé' && $commande['statut'] != 'Reçu Partiellement')) { 
            rediriger('achats');
        }

        $lignes = $this->achatModel->listerLignesParCommandeId($commande_id);
        $emplacements = $this->emplacementModel->listerTousLesEmplacements(); // NEW


        $data = [
            'titre' => 'Réception de la Commande ' . $commande['numero_commande'],
            'commande' => $commande,
            'lignes' => $lignes,
            'emplacements' => $emplacements // Pass locations to the view
        ];
        $this->view('achats/recevoir', $data);
    }

    /**
     * NOUVEAU: Traite le formulaire de réception.
     */
  public function enregistrerReception($commande_id) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $lignes_recues = $_POST['lignes'] ?? [];
            $data_reception = [
                'reference_livraison' => $_POST['reference_livraison'] ?? 'N/A',
                'notes' => $_POST['notes'] ?? ''
            ];

            // The model now handles the emplacement_id passed from the form
            if ($this->achatModel->enregistrerNouvelleReception($commande_id, $data_reception, $lignes_recues, $_SESSION['user_id'])) {
                enregistrerLog("Réception marchandise pour Commande ID: " . $commande_id);
                rediriger('achats/voir/' . $commande_id);
            } else {
                die('Erreur lors de lenregistrement de la réception.');
            }
        }
    }
       
     // NOUVEAU: Affiche les détails d'une commande spécifique.
     
 public function voir($commande_id) {
    $avoirModel = $this->model('AvoirFournisseurModel');
    $avoirs = $avoirModel->listerAvoirsParCommandeId($commande_id);
    $commande = $this->achatModel->trouverCommandeParId($commande_id);
    if (!$commande) {
        rediriger('achats');
    }

    $lignes = $this->achatModel->listerLignesParCommandeId($commande_id);
    $receptions = $this->achatModel->listerReceptionsParCommandeId($commande_id);
    
    // AJOUTEZ CES DEUX LIGNES
    $factureModel = $this->model('FactureFournisseurModel');
    $factures = $factureModel->listerFacturesParCommandeId($commande_id);

    $data = [
        'titre' => 'Détails de la Commande ' . $commande['numero_commande'],
        'commande' => $commande,
        'lignes' => $lignes,
        'receptions' => $receptions,
        'factures' => $factures, // ON PASSE LES FACTURES À LA VUE
        'avoirs' => $avoirs 
    ];
    
    $this->view('achats/voir', $data);
}

public function valider($commande_id) {
    if (!Auth::can('achats_gerer')) die('Accès non autorisé.');

    // On pourrait ajouter une vérification pour s'assurer que la commande est bien en 'Brouillon'
    $commande = $this->achatModel->trouverCommandeParId($commande_id);

    if ($commande && $commande['statut'] == 'Brouillon') {
        if ($this->achatModel->changerStatutCommande($commande_id, 'Validé')) {
            enregistrerLog("Commande Fournisseur ID: " . $commande_id . " validée.");
             $notificationModel = $this->model('NotificationModel');
                
                // On cible les utilisateurs qui ont le droit de gérer le stock
                $magasiniers_ids = $this->utilisateurModel->listerUtilisateursParPermission('stock_gerer');

                foreach ($magasiniers_ids as $user_id) {
                    $notificationModel->creerNotification([
                        'utilisateur_id' => $user_id,
                        'type' => 'info',
                        'message' => "Commande #" . $commande['numero_commande'] . " prête à être réceptionnée.",
                        'lien' => '/achats/voir/' . $commande_id
                    ]);
                }
                // --- FIN DU BLOC ---
        }
    }
    // On redirige vers la page de détails dans tous les cas
    rediriger('achats/voir/' . $commande_id);
}

public function imprimer($commande_id) {
    // S'assurer que les modèles nécessaires sont chargés
    $this->tiersModel = $this->model('TiersModel');
    $this->parametreModel = $this->model('ParametreModel');

    $commande = $this->achatModel->trouverCommandeParId($commande_id);
    if (!$commande) {
        rediriger('achats');
    }

    $lignes = $this->achatModel->listerLignesParCommandeId($commande_id);
    $fournisseur = $this->tiersModel->trouverTiersParId($commande['fournisseur_id']);
    $parametres = $this->parametreModel->listerTousLesParametres();

    $data = [
        'titre' => 'Imprimer le Bon de Commande ' . $commande['numero_commande'],
        'commande' => $commande,
        'lignes' => $lignes,
        'fournisseur' => $fournisseur,
        'parametres' => $parametres
    ];
    
    // Charger une nouvelle vue dédiée à l'impression
    $this->simpleView('achats/imprimer_bc', $data);
}


public function annuler($commande_id) {
    $commande = $this->achatModel->trouverCommandeParId($commande_id);
    if ($commande && $commande['statut'] == 'Brouillon') {
        $this->achatModel->changerStatutCommande($commande_id, 'Annulé');
        enregistrerLog("Commande Fournisseur ID: " . $commande_id . " annulée. par " . $_SESSION['user_id']. " nom utilisateur: " . $_SESSION['user_nom']);
    }
    rediriger('achats');
}

public function supprimer($commande_id) {
    $commande = $this->achatModel->trouverCommandeParId($commande_id);
    if ($commande && $commande['statut'] == 'Annulé'|| $commande['statut'] == 'brouillon') {
        if ($this->achatModel->supprimerCommande($commande_id)) {
            enregistrerLog("Commande Fournisseur ID: " . $commande_id . " supprimée.  par " . $_SESSION['user_id']. " nom utilisateur: " . $_SESSION['user_nom']);
        }
    }
    rediriger('achats');
}


public function supprimer_devis($devis_id) {
    $devis = $this->devisModel->trouverDevisParId($devis_id);
    if ($devis && $devis['statut'] == 'En attente') {
        $this->devisModel->supprimerDevis($devis_id);
        enregistrerLog("Devis Fournisseur ID: " . $devis_id . " supprimé. par " . $_SESSION['user_id'] . " nom utilisateur: " . $_SESSION['user_nom']);
    }
    rediriger('achats/devis');
}
}
<?php
class FacturesController extends Controller {
     private $factureModel;
    private $tiersModel;
    private $venteModel;
    private $parametreModel;
    private $articleModel;
    private $livraisonModel; // <-- AJOUTER CETTE LIGNE

    public function __construct() {
        if (!estConnecte()) rediriger('utilisateurs/login');
        $this->factureModel = $this->model('FactureModel');
        $this->tiersModel = $this->model('TiersModel');
        $this->venteModel = $this->model('VenteModel');
        $this->parametreModel = $this->model('ParametreModel');
        $this->articleModel = $this->model('ArticleModel');
        $this->livraisonModel = $this->model('LivraisonModel'); // <-- AJOUTER CETTE LIGNE
        
    }
   



    /**
     * NOUVEAU: Endpoint API pour la recherche d'articles en AJAX
     */
    public function api_search_articles() {
        $query = trim($_GET['q'] ?? '');

        if (strlen($query) < 2) {
            $this->jsonResponse(['success' => true, 'articles' => []]);
            return;
        }

        // Appelle la méthode de recherche dans le modèle d'articles
        $articles = $this->articleModel->rechercherArticlesParNomOuCode($query);
        
        $this->jsonResponse(['success' => true, 'articles' => $articles]);
    }

    
    /**
     * NOUVEAU: Endpoint API pour récupérer les détails d'un client (y compris son crédit)
     */
    public function api_get_client_details($client_id) {
        $client = $this->tiersModel->trouverTiersParId($client_id);
        if ($client) {
            $this->jsonResponse(['success' => true, 'client' => $client]);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Client non trouvé'], 404);
        }
    }

   public function creer() {
    if (!Auth::can('factures_creer')) die('Accès non autorisé.');
    
    $data_devis = null;
    if (isset($_SESSION['facture_depuis_devis'])) {
        $data_devis = $_SESSION['facture_depuis_devis'];
        unset($_SESSION['facture_depuis_devis']);
    }

    $data = [
        'titre' => 'Créer une nouvelle facture',
        'parametres' => $this->parametreModel->listerTousLesParametres(),
        'data_devis' => $data_devis // On passe les données à la vue
    ];
    $this->view('factures/creer', $data);
}

     public function api_search_clients() {
        // This version uses GET, which is simpler for search queries.
        $query = trim($_GET['q'] ?? '');

        if (strlen($query) < 2) {
            $this->jsonResponse(['success' => true, 'clients' => []]);
            return;
        }

        $clients = $this->tiersModel->rechercherTiersParNom($query, 'Client');
        $this->jsonResponse(['success' => true, 'clients' => $clients]);
    }

    /**
     * MODIFIÉ: Gère la remise, le crédit utilisé et les notes.
     */
    public function enregistrer() {
        if (!Auth::can('factures_creer') || $_SERVER['REQUEST_METHOD'] !== 'POST') die('Accès non autorisé.');

          

        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['client_id']) || empty($data['lignes'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Client ou articles manquants.'], 400);
            return;
        }

        $total_ht = 0;
        $total_tva = 0;
        $taux_tva_defaut = (float)($this->parametreModel->getParametre('taux_tva_defaut') ?? 19);

        foreach ($data['lignes'] as $ligne) {
            $prix_total_ligne_ht = (float)$ligne['prix_unitaire_ht'] * (int)$ligne['quantite'];
            $total_ht += $prix_total_ligne_ht;
            $taux_applicable = (isset($ligne['taux_tva']) && $ligne['taux_tva'] !== '') ? (float)$ligne['taux_tva'] : $taux_tva_defaut;
            $total_tva += $prix_total_ligne_ht * ($taux_applicable / 100);
        }

        $remise = (float)($data['remise'] ?? 0);
        $total_ht_apres_remise = $total_ht - $remise;
        // Recalculer la TVA sur le montant après remise
        $total_tva_apres_remise = $total_ht_apres_remise * ($taux_tva_defaut / 100);
        
        $cout_livraison = (float)($data['cout_livraison'] ?? 0);
        $total_avant_timbre = $total_ht_apres_remise + $total_tva_apres_remise + $cout_livraison;

        $timbre = 0;
        if (($data['methode_paiement'] ?? '') == 'Especes') {
            $timbre = calculerDroitDeTimbre($total_avant_timbre);
        }

        $total_ttc = $total_avant_timbre + $timbre;
        $credit_utilise = (float)($data['credit_utilise'] ?? 0);
        $montant_paye = (float)($data['montant_paye'] ?? 0) + $credit_utilise;

        $statut_paiement = 'En attente';
        if ($montant_paye >= $total_ttc) $statut_paiement = 'Payé';
        elseif ($montant_paye > 0) $statut_paiement = 'Partiellement payé';


        if ($data['methode_paiement'] === 'Paiement a la livraison') {
            $statut_paiement = 'En attente';
        }

        $notes = $data['notes'] ?? '';
        if ($credit_utilise > 0) {
            $notes .= "\nCrédit client de " . number_format($credit_utilise, 2) . " DA utilisé.";
        }
          // === CORRECTION: Déterminer le statut de livraison ===
        $statut_livraison = 'Non applicable'; // Valeur par défaut
        if (isset($data['avec_livraison']) && $data['avec_livraison'] === true) {
            $statut_livraison = 'En attente de préparation';
        }
        elseif (isset($data['avec_livraison']) && $data['avec_livraison'] === false) {
            $statut_livraison = 'Prêt à livrer';
        }
        
        $data_facture = [
            'utilisateur_id' => $_SESSION['user_id'],
            'total_ht' => $total_ht, 
            'montant_remise' => $remise, 
            'total_tva' => $total_tva_apres_remise,
            'timbre' => $timbre, 
            'cout_livraison' => $cout_livraison, 
            'cout_achat_ht' => $data['cout_achat_ht'] ?? 0, // Ajout du coût d'achat si disponible
            'total_ttc' => $total_ttc,
            'montant_paye' => $montant_paye, 
            'statut_livraison' => $statut_livraison,
            'methode_paiement' => $data['methode_paiement'],
            'statut_paiement' => $statut_paiement,
            'client_id' => $data['client_id'],
            'type_document' => 'Facture',
            'notes' => trim($notes),
            'reference_paiement' => $data['reference_paiement'] ?? null
        ];

         $facture_id = $this->venteModel->creerFacture($data_facture, $data['lignes']);
            if (!$facture_id) {
                throw new Exception("La création de la facture a échoué dans le VenteModel.");
            }
        
        if ($facture_id) {
            if (isset($data['devis_id']) && !empty($data['devis_id'])) {
    $devisModel = $this->model('DevisClientModel');
    $devisModel->lierFacture($data['devis_id'], $facture_id);
}
            $paiementModel = $this->model('PaiementModel');
            // Enregistrer le paiement réel (si existant)
            if((float)($data['montant_paye'] ?? 0) > 0){
                 $paiementModel->enregistrerVersement([
                    'facture_id' => $facture_id, 'montant' => (float)($data['montant_paye'] ?? 0),
                    'methode_paiement' => $data['methode_paiement'], 'reference_paiement' => $data['reference_paiement'] ?? null,
                    'utilisateur_id' => $_SESSION['user_id']
                ], false);
            }
            // Enregistrer l'utilisation du crédit comme un paiement
            if ($credit_utilise > 0) {
                $this->tiersModel->mettreAJourSoldeCredit($data['client_id'], $credit_utilise); // Le crédit est une dette, on la diminue
                $paiementModel->enregistrerVersement([
                    'facture_id' => $facture_id, 'montant' => $credit_utilise,
                    'methode_paiement' => 'Utilisation Crédit', 'reference_paiement' => 'Déduction du solde',
                    'utilisateur_id' => $_SESSION['user_id']
                ], false);
            }
            // Mettre à jour la dette du client pour le montant restant
            $montant_restant = $total_ttc - $montant_paye;
            if ($montant_restant > 0) {
                $this->tiersModel->mettreAJourSoldeCredit($data['client_id'], $montant_restant);
            }


             if (isset($data['avec_livraison']) && $data['avec_livraison'] === true) {
                // On doit récupérer le client pour l'adresse de livraison
                $client = $this->tiersModel->trouverTiersParId($data['client_id']);
                $data_facture_pour_bl = $data_facture;
                $data_facture_pour_bl['adresse_livraison'] = $client['adresse']; // Utiliser l'adresse principale du client
                $data_facture_pour_bl['livreur_id'] = null; // Pas de livreur assigné pour le moment

                // On réutilise la fonction du modèle de livraison
                $this->livraisonModel->creerBonDeLivraisonPourFacture($facture_id, $data_facture_pour_bl, $data['lignes']);
            }
            elseif ($statut_livraison === 'Prêt à livrer') {
                // On doit marquer la facture comme prête à livrer
                $client = $this->tiersModel->trouverTiersParId($data['client_id']);
                $data_facture_pour_bl = $data_facture;
                $data_facture_pour_bl['adresse_livraison'] = $client['adresse']; // Utiliser l'adresse principale du client
                $data_facture_pour_bl['livreur_id'] = null; 
                $this->livraisonModel->creerBonDeLivraisonPourFacture($facture_id, $data_facture_pour_bl, $data['lignes']);
            }
            
            $this->jsonResponse(['success' => true, 'message' => 'Facture créée !', 'facture_id' => $facture_id]);
        } else { 
            $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la création.'], 500);
        }
    }

     /**
     * Helper to return a JSON success response.
     */
    private function jsonResponse($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    /**
     * NOUVEAU: Affiche les détails d'une facture spécifique.
     */
public function voir($facture_id) {
    $facture = $this->factureModel->trouverFactureParId($facture_id);
    if (!$facture) {
        rediriger('factures');
    }

    $lignes = $this->factureModel->listerLignesParFactureId($facture_id);

    // Récupérer les avoirs existants
    $avoirModel = $this->model('AvoirModel');
    $avoirs_existants = $avoirModel->trouverAvoirsParFactureId($facture_id);
    $total_deja_rembourse = 0;
    foreach ($avoirs_existants as $avoir) {
        $total_deja_rembourse += $avoir['montant_ttc'];
    }

    // Récupérer la livraison associée
    $livraisonModel = $this->model('LivraisonModel');
    $bon_livraison = $livraisonModel->trouverBonParFactureId($facture_id);

    $data = [
        'titre' => 'Détails de la Facture ' . $facture['numero_facture'],
        'facture' => $facture,
        'lignes' => $lignes,
        'total_deja_rembourse' => $total_deja_rembourse,
        'avoirs_existants' => $avoirs_existants, // On passe la liste des avoirs à la vue
        'bon_livraison' => $bon_livraison
    ];
    
    $this->view('factures/voir', $data);
}

    public function imprimer($id) {
        $factureModel = $this->model('FactureModel');
        $facture = $factureModel->trouverFactureParId($id);
        $lignes = $factureModel->listerLignesParFactureId($id);

        if (!$facture) {
            rediriger('factures');
        }

        $data = [
            'titre' => 'Facture N° ' . $facture['numero_facture'],
            'facture' => $facture,
            'lignes' => $lignes
        ];
        $this->simpleView('factures/imprimer', $data);
    }

     public function encaisser($facture_id) {
        if (!Auth::can('paiements_encaisser')) die('Accès non autorisé.');

        $facture = $this->factureModel->trouverFactureParId($facture_id);
        if (!$facture) {
            rediriger('factures');
        }

        $data = [
            'titre' => 'Encaisser la Facture ' . $facture['numero_facture'],
            'facture' => $facture
        ];
        
        // On va créer cette nouvelle vue
        $this->view('paiements/encaisser', $data);
    }

    /**
     * Traite l'enregistrement du paiement et met à jour la facture.
     */
    public function enregistrerPaiement($facture_id) {
        if (!Auth::can('paiements_encaisser') || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            die('Accès non autorisé.');
        }

        $facture = $this->factureModel->trouverFactureParId($facture_id);
        $montant_versement = (float)$_POST['montant_versement'];
        $montant_deja_paye = (float)$facture['montant_paye'];
        $nouveau_montant_paye = $montant_deja_paye + $montant_versement;

        // Mise à jour du statut de paiement
        $statut_paiement = 'Partiellement payé';
        if ($nouveau_montant_paye >= (float)$facture['montant_ttc']) {
            $statut_paiement = 'Payé';
        }

        $data_paiement = [
            'montant_paye' => $nouveau_montant_paye,
            'statut_paiement' => $statut_paiement,
            'methode_paiement' => $_POST['methode_paiement_encaissement'],
            'reference_paiement' => $_POST['reference_paiement'],
            'date_encaissement' => date('Y-m-d H:i:s')
        ];

        if ($this->factureModel->mettreAJourPaiement($facture_id, $data_paiement)) {
            // Si c'est un crédit, on met aussi à jour le solde du client (réduction de la dette)
            if ($facture['methode_paiement'] == 'Credit') {
                 $this->tiersModel->mettreAJourSoldeCredit($facture['client_id'], -$montant_versement);
            }
            enregistrerLog("Versement de $montant_versement DA pour facture #$facture_id.");
            rediriger('factures/voir/' . $facture_id);
        } else {
            die('Erreur lors de l\'enregistrement du paiement.');
        }
    }

     /**
     * Affiche UNIQUEMENT la liste des factures (format FAC-{YYYY}-{N} par défaut)
     */
    public function index() {
        if (!Auth::can('factures_voir_liste')) {
            die('Accès non autorisé.');
        }

        // Récupérer le format de numérotation des factures depuis les paramètres
        $format = $this->parametreModel->getParametre('format_numero_facture') ?? 'FAC-';
        // Extraire le préfixe (tout ce qui se trouve avant la première accolade '{')
        $prefixe = substr($format, 0, strpos($format, '{'));
        
        // Appeler la nouvelle méthode du modèle avec le préfixe
        $factures = $this->factureModel->listerFacturesParPrefixe($prefixe);

        $data = [
            'titre' => 'Liste des Factures',
            'factures' => $factures
        ];
        $this->view('factures/index', $data);
    }

    /**
     * NOUVELLE METHODE: Affiche UNIQUEMENT la liste des tickets de caisse (format POS-...)
     */
    public function tickets() {
        if (!Auth::can('ticket_voir')) { // On peut utiliser la même permission
            die('Accès non autorisé.');
        }

        // Récupérer le format de numérotation des tickets depuis les paramètres
        $format = $this->parametreModel->getParametre('format_numero_ticket') ?? 'POS-';
        // Extraire le préfixe
        $prefixe = substr($format, 0, strpos($format, '{'));
        
        // Appeler la nouvelle méthode du modèle avec le préfixe des tickets
        $tickets = $this->factureModel->listerFacturesParPrefixe($prefixe);

        $data = [
            'titre' => 'Liste des Tickets de Caisse (POS)',
            'factures' => $tickets // La vue utilisera la même variable $factures
        ];
        // On charge une nouvelle vue dédiée aux tickets
        $this->view('factures/tickets', $data);
    }

    public function creerDepuisDevis($devis_id) {
    if (!Auth::can('factures_creer')) die('Accès non autorisé.');
    $devisModel = $this->model('DevisClientModel');
    $devis = $devisModel->trouverDevisParId($devis_id);
    $lignes = $devisModel->listerLignesParDevisId($devis_id);
    
    // On stocke les données du devis dans la session pour pré-remplir le formulaire de facturation
    $_SESSION['facture_depuis_devis'] = ['devis' => $devis, 'lignes' => $lignes];
    rediriger('factures/creer');
}

}
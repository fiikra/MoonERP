<?php
// /app/controllers/PosController.php

class PosController extends Controller
{
    private $articleModel;
    private $venteModel;
    private $tiersModel;
    private $caisseModel;
    private $factureModel;
    private $stockModel;
    private $livreurModel; // Add this
    private $livraisonModel; // Add this
       private $emplacementModel; // Ajout du modèle d'emplacement
    private $utilisateurModel; // Ajout du modèle utilisateur


    public function __construct()
    {
         if (!estConnecte() || !Auth::can('pos_utiliser')) {
             // Pour les appels API, on renvoie une erreur JSON. Sinon, on redirige.
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                $this->jsonError('Accès non autorisé.', 403);
            } else {
                rediriger('utilisateurs/login');
            }
        }

        $this->articleModel = $this->model('ArticleModel');
        $this->venteModel = $this->model('VenteModel');
        $this->tiersModel = $this->model('TiersModel');
        $this->caisseModel = $this->model('CaisseModel'); // Corrected typo here
        $this->stockModel = $this->model('StockModel');
        $this->livreurModel = $this->model('LivreurModel'); // And this
        $this->livraisonModel = $this->model('LivraisonModel'); // Add this
        $this->factureModel = $this->model('FactureModel'); // Add this for invoice handling
         $this->utilisateurModel = $this->model('UtilisateurModel'); // <-- NOUVEAU
        $this->emplacementModel = $this->model('EmplacementModel'); // <-- NOUVEAU
       
    }

    /**
     * Display the main POS interface.
     */
   public function index()
    {
        // Forcer la sélection d'un emplacement si le multi-stock est actif
        if (get_param('gestion_multi_stock') == '1' && empty($_SESSION['pos_emplacement_id'])) {
            rediriger('pos/choisir_emplacement');
        }

        $parametreModel = $this->model('ParametreModel');
        $articles = []; // Initialiser la variable articles

        // --- DÉBUT DE LA MODIFICATION ---
        // Charger les articles en fonction du mode de gestion de stock
        if (get_param('gestion_multi_stock') == '1') {
            // En mode multi-stock, ne charger que les articles de l'emplacement sélectionné
            $emplacement_id = $_SESSION['pos_emplacement_id'];
            $articles = $this->articleModel->listerArticlesPourPOS($emplacement_id);
        } else {
            // En mode mono-stock, charger tous les articles
            $articles = $this->articleModel->listerArticles();
        }
        // --- FIN DE LA MODIFICATION ---

        $data = [
            'titre' => 'Point de Vente',
            'articles' => $articles, // Utilise la liste d'articles filtrée
            'categories' => $this->articleModel->listerCategories() ?? [],
            'livreurs' => $this->livreurModel->listerLivreursActifs(),
            'caisse_session' => $this->caisseModel->trouverSessionOuverteParUtilisateur($_SESSION['user_id']),
            'parametres' => $parametreModel->listerTousLesParametres()
        ];

        // Récupérer le nom de l'emplacement sélectionné pour l'afficher
        if (isset($_SESSION['pos_emplacement_id'])) {
            $emplacement = $this->emplacementModel->trouverEmplacementParId($_SESSION['pos_emplacement_id']);
            $data['emplacement_actif'] = $emplacement;
        }

        $this->simpleView('pos/index', $data);
    }

       
    public function choisir_emplacement() {
        if (get_param('gestion_multi_stock') != '1') {
            // Si le multi-stock n'est pas actif, on n'a pas besoin de cette page.
            rediriger('pos');
        }

        // On ne montre que les emplacements auxquels l'utilisateur est assigné
        $emplacements_ids = $this->utilisateurModel->listerEmplacementsPourUtilisateur($_SESSION['user_id']);
        $tous_les_emplacements = $this->emplacementModel->listerTousLesEmplacements();
        
        $emplacements_autorises = array_filter($tous_les_emplacements, function($emp) use ($emplacements_ids) {
            // L'admin (role_id 1) a accès à tout
            return $_SESSION['user_role_id'] == 1 || in_array($emp['id'], $emplacements_ids);
        });

        // Si l'utilisateur n'a accès qu'à un seul emplacement, on le sélectionne automatiquement.
        if (count($emplacements_autorises) === 1) {
            $_SESSION['pos_emplacement_id'] = reset($emplacements_autorises)['id'];
            rediriger('pos');
        }

        $data = [
            'titre' => 'Choisir Emplacement de Travail',
            'emplacements' => $emplacements_autorises
        ];
        $this->simpleView('pos/selection_emplacement', $data);
    }

    /**
     * NOUVEAU : Traite le formulaire de sélection d'emplacement et le sauvegarde en session.
     */
    public function selectionner() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['emplacement_id'])) {
            // On vérifie que l'utilisateur a bien le droit d'accéder à cet emplacement (sécurité)
            $emplacements_ids = $this->utilisateurModel->listerEmplacementsPourUtilisateur($_SESSION['user_id']);
            if ($_SESSION['user_role_id'] == 1 || in_array($_POST['emplacement_id'], $emplacements_ids)) {
                $_SESSION['pos_emplacement_id'] = (int)$_POST['emplacement_id'];
                rediriger('pos');
            } else {
                die('Erreur : Vous n\'avez pas accès à cet emplacement.');
            }
        } else {
            rediriger('pos/choisir_emplacement');
        }
    }

    /**
     * NOUVEAU : Permet à l'utilisateur de changer d'emplacement.
     */
    public function changer_emplacement() {
        unset($_SESSION['pos_emplacement_id']);
        rediriger('pos/choisir_emplacement');
    }


    /**
     * API: Search for clients via AJAX.
     */
  public function api_search_clients()
{
    // Read the JSON data sent from the JavaScript POST request
    $data = json_decode(file_get_contents("php://input"), true);
    $query = trim($data['query'] ?? '');

    if (strlen($query) < 2) {
        $this->jsonResponse(['success' => true, 'clients' => []]);
        return;
    }

    $clients = $this->tiersModel->rechercherTiersParNom($query, 'Client');
    $this->jsonResponse(['success' => true, 'clients' => $clients]);
}

    /**
     * API: Manage cash register sessions (open/close).
     */
    public function api_caisse($action)
    {
        $data = json_decode(file_get_contents("php://input"));

        if ($action == 'ouvrir') {
            $montant_initial = (float)($data->montant_initial ?? 0);
            if ($this->caisseModel->ouvrirCaisse($_SESSION['user_id'], $montant_initial)) {
                enregistrerLog("Caisse ouverte avec un fond de $montant_initial DA.");
                $this->jsonResponse(['success' => true, 'message' => 'Caisse ouverte.']);
            } else {
                $this->jsonError('Erreur lors de l\'ouverture de la caisse.');
            }
        } elseif ($action == 'fermer') {
            $montant_final = (float)($data->montant_final ?? 0);
            $session = $this->caisseModel->trouverSessionOuverteParUtilisateur($_SESSION['user_id']);
            if ($session && $this->caisseModel->fermerCaisse($session['id'], $montant_final)) {
                enregistrerLog("Caisse fermée avec un montant compté de $montant_final DA.");
                $this->jsonResponse(['success' => true, 'message' => 'Caisse fermée.']);
            } else {
                $this->jsonError('Aucune session ouverte ou erreur lors de la fermeture.');
            }
        }
    }
    /**
     * Helper to return a JSON error response.
     */
    private function jsonError($message, $statusCode = 400)
    {
        http_response_code($statusCode);
        echo json_encode(['success' => false, 'message' => $message]);
        exit();
    }
    /**
     * API: Finalize the sale.
     * This method is significantly updated to handle the new logic.
     */
    
public function api_finaliserVente() {
    $saleData = json_decode(file_get_contents("php://input"), true);

    if (empty($saleData['cart'])) $this->jsonError('Le panier est vide.');

    $client = $saleData['client'] ?? null;
    $payment = $saleData['payment'] ?? [];
    $delivery = $saleData['delivery'] ?? [];
    
    if (in_array($payment['method'], ['Virement', 'Credit']) && !$client) {
        $this->jsonError('Un client enregistré est requis pour ce mode de paiement.');
    }
    
    $total_ht = 0;
    foreach($saleData['cart'] as $item) {
        $total_ht += (float)$item['prix_vente_ht'] * (int)$item['qte'];
    }
    $montant_total_ttc = $total_ht - (float)($saleData['discount'] ?? 0) + (float)($delivery['cost'] ?? 0);
    $credit_applique = (float)($saleData['credit_used'] ?? 0);
    $montant_a_regler = $montant_total_ttc - $credit_applique;

    $methode_paiement_finale = $payment['method'] ?? 'Especes';
    $isPayOnDelivery = $delivery['isPayOnDelivery'] ?? false;
    
    $statut_paiement_final = 'Payé';
    $montant_enregistre_paye = $montant_total_ttc;

    if ($isPayOnDelivery) {
        $statut_paiement_final = 'En attente';
        $methode_paiement_finale = 'Paiement a la livraison';
        $montant_enregistre_paye = $credit_applique;
    } elseif (in_array($methode_paiement_finale, ['Credit', 'Virement'])) {
        $statut_paiement_final = 'En attente';
        $montant_enregistre_paye = $credit_applique;
    }
    
    if ($montant_a_regler <= 0) {
        $montant_a_regler = 0;
        if ($methode_paiement_finale === 'Especes' && $credit_applique > 0) {
            $methode_paiement_finale = 'Utilisation Crédit';
        }
    }
    
    $data_facture = [
        'client_id' => $client['id'] ?? null,
        'utilisateur_id' => $_SESSION['user_id'],
        'montant_ht' => $total_ht,
        'montant_tva' => 0,
        'montant_timbre' => 0,
        'montant_remise' => (float)($saleData['discount'] ?? 0),
        'cout_livraison' => (float)($delivery['cost'] ?? 0),
        'montant_ttc' =>     $montant_total_ttc,
        'montant_paye' => $montant_enregistre_paye,
        'methode_paiement' => $methode_paiement_finale,
        'reference_paiement' => $payment['reference'] ?? null,
        'statut_paiement' => $statut_paiement_final,
        'statut_livraison' => !empty($delivery['address']) ? 'En attente de préparation' : 'Livré',
        'adresse_livraison' => $delivery['address'] ?? null,
        'livreur_id' => $delivery['livreur_id'] ?? null,
        'credit_applique' => (float)($saleData['credit_used'] ?? 0), // Toujours 0 ou la valeur positive
        'notes' => $credit_applique > 0 ? "Crédit client de " . number_format($credit_applique, 2) . " DA utilisé." : null,
    ];

    $ticket_id = $this->venteModel->creerTicketPos($data_facture, $saleData['cart']);

    if ($ticket_id) {
        $paiementModel = $this->model('PaiementModel');

        // Enregistrement de l'utilisation du crédit
        if ($credit_applique > 0 && $client) {
            $this->tiersModel->mettreAJourSoldeCredit($client['id'], $credit_applique);
            
            // On passe 'false' pour ne PAS mettre à jour la facture
            $paiementModel->enregistrerVersement([
                'facture_id' => $ticket_id,
                'montant' => $credit_applique,
                'methode_paiement' => 'Utilisation Crédit',
                'reference_paiement' => 'Déduction du solde client',
                'utilisateur_id' => $_SESSION['user_id']
            ], false); // <-- MODIFICATION CLÉ
        }

        // Enregistrement du paiement complémentaire
        if ($montant_a_regler > 0 && in_array($methode_paiement_finale, ['Especes', 'TPE'])) {
            
            // On passe 'false' pour ne PAS mettre à jour la facture
            $paiementModel->enregistrerVersement([
                'facture_id' => $ticket_id,
                'montant' => $montant_a_regler,
                'methode_paiement' => $methode_paiement_finale,
                'reference_paiement' => $payment['reference'] ?? null,
                'utilisateur_id' => $_SESSION['user_id']
            ], false); // <-- MODIFICATION CLÉ
        }
        
        if (!empty($data_facture['adresse_livraison'])) {
            $this->livraisonModel->creerBonDeLivraisonDepuisPos($ticket_id, $data_facture, $saleData['cart']);
        }

        $ticket_info = $this->venteModel->trouverFactureParId($ticket_id);
        enregistrerLog("Vente POS Ticket #{$ticket_info['numero_facture']} créée.");
        
        $this->jsonResponse(['success' => true, 'message' => 'Vente enregistrée !', 'facture_id' => $ticket_id, 'numero_facture' => $ticket_info['numero_facture']]);
    } else {
        $this->jsonError('Erreur serveur lors de la création du ticket.');
    }
}




    /**
     * Fetches data for a specific ticket and renders the print view.
     * @param int $id The ID of the ticket/facture.
     */
    public function imprimerTicket($id)
    {
        //$this->simpleView($id); // Prevents loading the main header/footer

        $parametreModel = $this->model('ParametreModel');

        $ticket = $this->venteModel->trouverFactureParId($id);
        $lignes = $this->venteModel->trouverLignesParFactureId($id);
        $parametres = $parametreModel->listerTousLesParametres();

        $client = null;
        if ($ticket && !empty($ticket['client_id'])) {
            $client = $this->tiersModel->trouverTiersParId($ticket['client_id']);
        }

        if (!$ticket) {
            die("Ticket non trouvé.");
        }

        $data = [
            'ticket' => $ticket,
            'lignes' => $lignes,
            'parametres' => $parametres,
            'client' => $client
        ];

        $this->simpleView('pos/print_ticket', $data);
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
}

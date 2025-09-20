<?php
// /app/controllers/DevisClientsController.php

class DevisClientsController extends Controller {
    private $devisModel;
    private $parametreModel;

    public function __construct() {
        if (!estConnecte()) {
            rediriger('utilisateurs/login');
        }
        $this->devisModel = $this->model('DevisClientModel');
        $this->parametreModel = $this->model('ParametreModel');
    }

    /**
     * Affiche la liste de tous les devis clients.
     */
    public function index() {
       // if (!Auth::can('devis_clients_voir_liste')) die('Accès non autorisé.');

        $data = [
            'titre' => 'Liste des Devis Clients',
            'devis' => $this->devisModel->listerTousLesDevis()
        ];
        $this->view('devis_clients/index', $data);
    }

    /**
     * Affiche le formulaire de création de devis.
     */
    public function creer() {
        if (!Auth::can('devis_clients_creer')) die('Accès non autorisé.');
        
        $data = [
            'titre' => 'Créer un Devis Client',
            'parametres' => [
                'taux_tva_defaut' => $this->parametreModel->getParametre('taux_tva_defaut') ?? 19
            ]
        ];
        $this->view('devis_clients/creer', $data);
    }

    /**
     * Enregistre un nouveau devis (endpoint AJAX).
     */
    public function enregistrer() {
        if (!Auth::can('devis_clients_creer') || $_SERVER['REQUEST_METHOD'] !== 'POST') die('Accès non autorisé.');

        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['client_id']) || empty($data['lignes'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Client ou articles manquants.'], 400);
            return;
        }

        // Recalcul des totaux côté serveur pour la sécurité
        $total_ht = 0;
        $total_tva = 0;
        $taux_tva_defaut = (float)($this->parametreModel->getParametre('taux_tva_defaut') ?? 19);
        foreach ($data['lignes'] as $ligne) {
            $prix_total_ligne_ht = (float)$ligne['prix_unitaire_ht'] * (int)$ligne['quantite'];
            $total_ht += $prix_total_ligne_ht;
            $taux_applicable = $ligne['taux_tva'] ?? $taux_tva_defaut;
            $total_tva += $prix_total_ligne_ht * ($taux_applicable / 100);
        }
        $remise = (float)($data['remise'] ?? 0);
        $total_ht_remise = $total_ht - $remise;
        $total_tva_remise = $total_ht_remise * ($taux_tva_defaut / 100);
        $total_avant_timbre = $total_ht_remise + $total_tva_remise;
        $timbre = calculerDroitDeTimbre($total_avant_timbre);
        $total_ttc = $total_avant_timbre + $timbre;

        $data_devis = [
            ':client_id' => $data['client_id'],
            ':utilisateur_id' => $_SESSION['user_id'],
            ':date_devis' => date('Y-m-d'),
            ':date_validite' => !empty($data['date_validite']) ? $data['date_validite'] : null,
            ':montant_ht' => $total_ht,
            ':montant_remise' => $remise,
            ':montant_tva' => $total_tva_remise,
            ':montant_timbre' => $timbre,
            ':montant_ttc' => $total_ttc,
            ':notes' => $data['notes'] ?? ''
        ];
        
        $devis_id = $this->devisModel->creerDevis($data_devis, $data['lignes']);
        if ($devis_id) {
            enregistrerLog("Création du Devis Client ID: " . $devis_id);
            $this->jsonResponse(['success' => true, 'message' => 'Devis créé !', 'devis_id' => $devis_id]);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Erreur lors de la création du devis.'], 500);
        }
    }

    /**
     * Affiche les détails d'un devis.
     */
    public function voir($id) {
        if (!Auth::can('devis_clients_voir_liste')) die('Accès non autorisé.');
        $devis = $this->devisModel->trouverDevisParId($id);
        if (!$devis) rediriger('devisclients');

        $data = [
            'titre' => 'Détails du Devis ' . $devis['numero_devis'],
            'devis' => $devis,
            'lignes' => $this->devisModel->listerLignesParDevisId($id)
        ];
        $this->view('devis_clients/voir', $data);
    }

    /**
     * Annule un devis en statut 'Brouillon'.
     */
    public function annuler($id) {
        if (!Auth::can('devis_clients_gerer')) die('Accès non autorisé.');
        $devis = $this->devisModel->trouverDevisParId($id);
        if ($devis && $devis['statut'] == 'Brouillon') {
            $this->devisModel->changerStatutDevis($id, 'Annulé');
            enregistrerLog("Annulation du Devis Client ID: " . $id);
        }
        rediriger('devisclients/voir/' . $id);
    }

    /**
     * Supprime un devis en statut 'Annulé'.
     */
    public function supprimer($id) {
        if (!Auth::can('devis_clients_gerer')) die('Accès non autorisé.');
        $devis = $this->devisModel->trouverDevisParId($id);
        if ($devis && $devis['statut'] == 'Annulé') {
            if ($this->devisModel->supprimerDevis($id)) {
                enregistrerLog("Suppression du Devis Client ID: " . $id);
                rediriger('devisclients');
            }
        }
        rediriger('devisclients/voir/' . $id);
    }

    /**
     * Affiche la page d'impression pour un devis.
     */
    public function imprimer($id) {
        if (!Auth::can('devis_clients_voir_liste')) die('Accès non autorisé.');
        
        $devis = $this->devisModel->trouverDevisParId($id);
        if (!$devis) rediriger('devisclients');

        $lignes = $this->devisModel->listerLignesParDevisId($id);
        $client = $this->model('TiersModel')->trouverTiersParId($devis['client_id']);

        $data = [
            'titre' => 'Devis ' . $devis['numero_devis'],
            'devis' => $devis,
            'lignes' => $lignes,
            'client' => $client,
            'parametres' => $this->parametreModel->listerTousLesParametres()
        ];
        
        enregistrerLog("Impression du Devis Client ID: " . $id);
        $this->view('devis_clients/imprimer_devis', $data);
    }

    /**
     * Helper pour les réponses AJAX.
     */
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
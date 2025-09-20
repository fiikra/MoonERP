<?php
// /app/controllers/DashboardController.php

class DashboardController extends Controller {

    public function __construct() {
        if (!estConnecte()) {
            rediriger('utilisateurs/login');
        }
    }

public function index() {
    if (!Auth::can('dashboard_voir')) die('Accès non autorisé.');
    
    $dashboardModel = $this->model('DashboardModel');
    $month_start = date('Y-m-01 00:00:00');
    $month_end = date('Y-m-t 23:59:59');
    
    $data = [
        'titre' => 'Tableau de Bord',
        'stats' => $dashboardModel->getStatistiquesCompletes(),
        'ventes_graph_data' => $dashboardModel->getVentesParJourPourGraphique(7), // Données pour le graph des 7 derniers jours
        'kpi_vendeurs' => $dashboardModel->getKpiParUtilisateur($month_start, $month_end), // KPIs du mois en cours
        'dernieres_ventes' => $dashboardModel->getDernieresVentes(5) // Les 10 dernières ventes
    ];
    
    $this->view('dashboard/index', $data);
}
}
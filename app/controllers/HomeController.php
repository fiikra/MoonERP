<?php
// /app/controllers/HomeController.php

class HomeController extends Controller {
    
    /**
     * Point d'entrée principal de l'application.
     * Redirige l'utilisateur ou affiche la page de connexion.
     */
    public function index() {
        // Si l'utilisateur est connecté, on l'envoie au tableau de bord.
        if (estConnecte()) {
            rediriger('dashboard');
        } else {
            // CORRECTION : On initialise un tableau de données pour la vue.
            // Cela évite les erreurs si la vue essaie d'accéder à ces variables.
            $data = [
                'email' => '',
                'erreur_email' => '',
                'erreur_mdp' => ''
            ];

            // On passe les données initialisées à la vue de connexion.
            $this->view('utilisateurs/login', $data);
        }
    }
}

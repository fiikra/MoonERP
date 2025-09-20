<?php
// /app/controllers/WorkerController.php

class WorkerController extends Controller {
    public function run() {
        // Sécurité : s'assurer que ce n'est pas un appel direct
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
            die('Accès non autorisé.');
        }

        require_once APP_ROOT . '/app/core/JobManager.php';
        $jobManager = new JobManager();

        // Récupérer et exécuter une seule tâche en attente
        $job = $jobManager->recupererProchainJob();

        if ($job) {
            // Ignorer l'abandon de l'utilisateur et continuer l'exécution
            ignore_user_abort(true);
            // Augmenter le temps d'exécution pour les tâches lourdes
            set_time_limit(300); // 5 minutes

            $jobManager->executerJob($job);
            echo json_encode(['success' => true, 'message' => 'Job ' . $job['id'] . ' traité.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Aucun job en attente.']);
        }
        exit;
    }
}
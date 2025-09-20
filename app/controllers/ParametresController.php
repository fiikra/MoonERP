<?php
// /app/controllers/ParametresController.php

class ParametresController extends Controller {
    private $parametreModel;
    private $tiersModel; // <-- ADD THIS

    public function __construct() {
        if (!estConnecte() || !Auth::can('parametres_gerer')) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
            } else {
                die('Accès non autorisé.');
            }
            exit;
        }
        $this->parametreModel = $this->model('ParametreModel');
        $this->tiersModel = $this->model('TiersModel'); // <-- AND THIS
    }

    public function index() {
        $clients = $this->tiersModel->listerTiersParType('Client');
        $data = [
            'titre' => 'Paramètres Généraux',
            'parametres' => $this->parametreModel->listerTousLesParametres(),
            'clients' => $clients // <-- PASS CLIENTS TO THE VIEW
        ];
        $this->view('parametres/index', $data);
    }
    public function system_log() {
        $clients = $this->tiersModel->listerTiersParType('Client');
        $data = [
            'titre' => 'Log',
            'parametres' => $this->parametreModel->listerTousLesParametres(),
            'clients' => $clients // <-- PASS CLIENTS TO THE VIEW
        ];
        $this->view('parametres/system_log', $data);
    }

    /**
     * SIMPLIFIED: Saves parameters and relies on exceptions from the model for error handling.
     */
    public function sauvegarder() {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['params'])) {
            // ... (error handling for invalid request remains the same)
            return;
        }

        try {
            $paramsToSave = $_POST['params'];

            if (isset($paramsToSave['ftp_pass']) && empty($paramsToSave['ftp_pass'])) {
                unset($paramsToSave['ftp_pass']);
            }

            $existingParams = $this->parametreModel->listerTousLesParametres();
            $existingKeys = array_keys($existingParams);
            $submittedKeys = array_keys($paramsToSave);
            $newKeys = array_diff($submittedKeys, $existingKeys);
            $updatedKeys = array_intersect($submittedKeys, $existingKeys);

            // **SIMPLIFIED LOGIC**: We no longer check for a 'false' return.
            // The model will now throw an exception on failure, which will be
            // caught by the 'catch' block below.
            $this->parametreModel->sauvegarderParametres($paramsToSave);

            // This code only runs if the save was successful
            if (!empty($newKeys)) enregistrerLog("Nouveaux paramètres enregistrés: " . implode(', ', $newKeys), "INFO");
            if (!empty($updatedKeys)) enregistrerLog("Paramètres mis à jour: " . implode(', ', $updatedKeys), "INFO");

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Configuration sauvegardée avec succès !']);
            } else {
                rediriger('parametres');
            }

        } catch (Exception $e) {
            // This now catches the DETAILED exception from the model
            error_log("ERREUR - Sauvegarde Paramètres: " . $e->getMessage());
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(500);
                // The user will see the specific error message from the model
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la sauvegarde: ' . $e->getMessage()]);
            } else {
                die('Erreur lors de la sauvegarde des paramètres: ' . $e->getMessage());
            }
        }
        exit;
    }
}
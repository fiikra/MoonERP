<?php
// /app/controllers/NotificationsController.php

class NotificationsController extends Controller {
    private $notificationModel;

    public function __construct() {
        if (!estConnecte()) $this->jsonResponse(['error' => 'Non autorisé'], 403);
        $this->notificationModel = $this->model('NotificationModel');
    }

    public function api_get_notifications() {
        $user_id = $_SESSION['user_id'];
        $data = [
            'count' => $this->notificationModel->compterNotificationsNonLues($user_id),
            'notifications' => $this->notificationModel->listerNotificationsParUtilisateur($user_id)
        ];
        $this->jsonResponse($data);
    }

    public function api_marquer_comme_lue($id) {
        $user_id = $_SESSION['user_id'];
        if ($this->notificationModel->marquerCommeLue($id, $user_id)) {
            $this->jsonResponse(['success' => true]);
        } else {
            $this->jsonResponse(['success' => false], 400);
        }
    }
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode($data);
        exit();
    }

     public function index() {
        $user_id = $_SESSION['user_id'];
        $data = [
            'titre' => 'Toutes les notifications',
            'notifications' => $this->notificationModel->listerToutesNotificationsParUtilisateur($user_id)
        ];
        $this->view('notifications/index', $data);
    }

    /**
     * NOUVEAU: Action pour marquer toutes les notifications comme lues.
     */
    public function marquer_tout_lu() {
        $user_id = $_SESSION['user_id'];
        $this->notificationModel->marquerToutesCommeLues($user_id);
        rediriger('notifications');
    }
}


<?php
// /app/models/NotificationModel.php

class NotificationModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function creerNotification($data) {
        $sql = "INSERT INTO notifications (utilisateur_id, type, message, lien) VALUES (:uid, :type, :msg, :lien)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':uid'  => $data['utilisateur_id'],
            ':type' => $data['type'],
            ':msg'  => $data['message'],
            ':lien' => $data['lien']
        ]);
    }

    public function listerNotificationsParUtilisateur($user_id, $limit = 7) {
        $sql = "SELECT * FROM notifications WHERE utilisateur_id = :uid ORDER BY date_creation DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compterNotificationsNonLues($user_id) {
        $sql = "SELECT COUNT(id) FROM notifications WHERE utilisateur_id = :uid AND est_lu = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        return $stmt->fetchColumn();
    }

    public function marquerCommeLue($notification_id, $user_id) {
        $sql = "UPDATE notifications SET est_lu = 1 WHERE id = :id AND utilisateur_id = :uid";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $notification_id, ':uid' => $user_id]);
    }

    /**
     * NOUVEAU: Récupère TOUTES les notifications pour un utilisateur, sans limite.
     */
    public function listerToutesNotificationsParUtilisateur($user_id) {
        $sql = "SELECT * FROM notifications WHERE utilisateur_id = :uid ORDER BY date_creation DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * NOUVEAU: Marque toutes les notifications non lues d'un utilisateur comme lues.
     */
    public function marquerToutesCommeLues($user_id) {
        $sql = "UPDATE notifications SET est_lu = 1 WHERE utilisateur_id = :uid AND est_lu = 0";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':uid' => $user_id]);
    }
}
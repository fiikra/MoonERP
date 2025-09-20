<?php
// /app/models/DocumentModel.php

class DocumentModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function creerDocument($data) {
        $sql = "INSERT INTO documents_tiers (tiers_id, nom_document, chemin_fichier, utilisateur_id) 
                VALUES (:tiers_id, :nom, :chemin, :user_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function listerDocumentsParTiersId($tiers_id) {
        $sql = "SELECT d.*, u.nom_complet as uploader_nom 
                FROM documents_tiers d
                JOIN utilisateurs u ON d.utilisateur_id = u.id
                WHERE d.tiers_id = :tiers_id 
                ORDER BY d.date_upload DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tiers_id' => $tiers_id]);
        return $stmt->fetchAll();
    }
}
<?php
// /app/models/EmplacementModel.php

class EmplacementModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée un nouvel emplacement de stock.
     * @param array $data Données de l'emplacement (nom, adresse).
     * @return bool True si succès, false sinon.
     */
    public function creerEmplacement($data) {
        $sql = "INSERT INTO emplacements (nom, adresse, est_actif) VALUES (:nom, :adresse, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nom' => $data['nom'],
            ':adresse' => $data['adresse']
        ]);
    }

    /**
     * Met à jour un emplacement de stock existant.
     * @param array $data Données de l'emplacement incluant son ID.
     * @return bool True si succès, false sinon.
     */
    public function modifierEmplacement($data) {
        $sql = "UPDATE emplacements SET nom = :nom, adresse = :adresse, est_actif = :est_actif WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $data['id'],
            ':nom' => $data['nom'],
            ':adresse' => $data['adresse'],
            ':est_actif' => $data['est_actif']
        ]);
    }

    /**
     * Récupère tous les emplacements de stock.
     * @return array La liste des emplacements.
     */
    public function listerTousLesEmplacements() {
        return $this->db->query("SELECT * FROM emplacements ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Trouve un emplacement par son ID.
     * @param int $id L'ID de l'emplacement.
     * @return mixed Les données de l'emplacement ou false si non trouvé.
     */
    public function trouverEmplacementParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM emplacements WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

     public function listerArticlesParEmplacementId($emplacement_id) {
        $sql = "SELECT s.quantite, a.id, a.reference, a.designation
                FROM article_stock s
                JOIN articles a ON s.article_id = a.id
                WHERE s.emplacement_id = :emplacement_id AND s.quantite > 0
                ORDER BY a.designation ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':emplacement_id' => $emplacement_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
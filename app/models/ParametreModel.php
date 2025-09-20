<?php
// /app/models/ParametreModel.php

class ParametreModel {
    private $db;
 
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function listerTousLesParametres() {
        $sql = "SELECT cle, valeur FROM parametres";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function sauvegarderParametres($params) {
        // Corrected SQL statement using VALUES()
        $sql = "INSERT INTO parametres (cle, valeur) VALUES (:cle, :valeur)
                ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)";

        $stmt = $this->db->prepare($sql);

        try {
            $this->db->beginTransaction();
            foreach ($params as $cle => $valeur) {
                if ($valeur === null) $valeur = '';
                if (is_array($valeur) || is_object($valeur)) $valeur = json_encode($valeur);
                if (is_string($valeur) && strlen($valeur) > 255) $valeur = substr($valeur, 0, 255);
                
                $success = $stmt->execute([':cle' => $cle, ':valeur' => $valeur]);

                if (!$success) {
                    $errorInfo = $stmt->errorInfo();
                    throw new Exception("Échec de la sauvegarde du paramètre '$cle'. Erreur BDD: " . ($errorInfo[2] ?? 'Inconnue'));
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getParametre($cle) {
        $sql = "SELECT valeur FROM parametres WHERE cle = :cle";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cle' => $cle]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : null;
    }
}
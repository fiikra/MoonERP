<?php
// /app/models/CaisseModel.php

class CaisseModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ouvre une nouvelle session de caisse pour un utilisateur.
     * @param int $user_id L'ID de l'utilisateur.
     * @param float $montant_initial Le montant de départ dans la caisse.
     * @return int|false L'ID de la nouvelle session ou false.
     */
    public function ouvrirCaisse($user_id, $montant_initial) {
        $sql = "INSERT INTO caisse_sessions (utilisateur_id, montant_initial, statut) 
                VALUES (:user_id, :montant, 'Ouverte')";
        $stmt = $this->db->prepare($sql);
        if ($stmt->execute([':user_id' => $user_id, ':montant' => $montant_initial])) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Trouve la session de caisse actuellement ouverte pour un utilisateur.
     * @param int $user_id L'ID de l'utilisateur.
     * @return array|false Les données de la session ou false.
     */
    public function trouverSessionOuverteParUtilisateur($user_id) {
        $sql = "SELECT * FROM caisse_sessions WHERE utilisateur_id = :user_id AND statut = 'Ouverte' LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch();
    }
    
    /**
     * Ferme une session de caisse.
     * Calcule les totaux et met à jour la session.
     * @param int $session_id L'ID de la session à fermer.
     * @param float $montant_reel Le montant réellement compté dans la caisse.
     * @return bool True si succès.
     */
    public function fermerCaisse($session_id, $montant_reel) {
        // Cette fonction sera plus complexe et calculera les totaux des ventes
        // pour la session avant de la fermer.
        // Pour l'instant, on fait une fermeture simple.
        $sql = "UPDATE caisse_sessions 
                SET date_fermeture = NOW(), 
                    montant_final_reel = :montant_reel, 
                    statut = 'Fermée' 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':montant_reel' => $montant_reel, ':id' => $session_id]);
    }
}

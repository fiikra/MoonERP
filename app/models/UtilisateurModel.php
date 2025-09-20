<?php
// /app/models/UtilisateurModel.php

class UtilisateurModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Handles user login by verifying credentials.
     * @param string $email The user's email.
     * @param string $password The user's plain-text password.
     * @return mixed Returns user data on success, false on failure.
     */
    public function login($email, $password) {
        $user = $this->trouverUtilisateurParEmail($email);

        if ($user) {
            // Verify the hashed password
            if (password_verify($password, $user['mot_de_passe'])) {
                return $user; // Password is correct
            }
        }
        return false; // User not found or password incorrect
    }

    public function loginAvecUtilisateur($user, $password) {
    if ($user && password_verify($password, $user['mot_de_passe'])) {
        return $user; // Password is correct
    }
    return false; // Password incorrect
}


  /**
     * NOUVEAU : Récupère les IDs des emplacements assignés à un utilisateur.
     */
    public function listerEmplacementsPourUtilisateur($utilisateur_id) {
        $stmt = $this->db->prepare("SELECT emplacement_id FROM utilisateur_emplacements WHERE utilisateur_id = :id");
        $stmt->execute([':id' => $utilisateur_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * NOUVEAU : Met à jour la liste des emplacements pour un utilisateur.
     */
    public function mettreAJourEmplacementsUtilisateur($utilisateur_id, $emplacements_ids) {
        $this->db->beginTransaction();
        try {
            // 1. Supprimer les anciennes assignations
            $stmt_delete = $this->db->prepare("DELETE FROM utilisateur_emplacements WHERE utilisateur_id = :id");
            $stmt_delete->execute([':id' => $utilisateur_id]);

            // 2. Insérer les nouvelles
            if (!empty($emplacements_ids)) {
                $sql_insert = "INSERT INTO utilisateur_emplacements (utilisateur_id, emplacement_id) VALUES (:user_id, :emp_id)";
                $stmt_insert = $this->db->prepare($sql_insert);
                foreach ($emplacements_ids as $emp_id) {
                    $stmt_insert->execute([':user_id' => $utilisateur_id, ':emp_id' => (int)$emp_id]);
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur dans mettreAJourEmplacementsUtilisateur: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Finds a user by their email address.
     */
    public function trouverUtilisateurParEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Creates a new user in the database.
     */
    public function creerUtilisateur($data) {
        $sql = "INSERT INTO utilisateurs (nom_complet, email, mot_de_passe, role_id) VALUES (:nom_complet, :email, :mot_de_passe, :role_id)";
        $stmt = $this->db->prepare($sql);
        
        $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);
        
        return $stmt->execute([
            ':nom_complet' => $data['nom_complet'],
            ':email' => $data['email'],
            ':mot_de_passe' => $data['mot_de_passe'],
            ':role_id' => $data['role_id']
        ]);
    }

    /**
     * Retrieves all users with their role names.
     */
    public function listerUtilisateurs() {
        $sql = "SELECT u.id, u.nom_complet, u.email, u.est_actif, r.nom_role 
                FROM utilisateurs u
                JOIN roles r ON u.role_id = r.id
                ORDER BY u.nom_complet ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Finds a user by their ID.
     */
    public function trouverUtilisateurParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Updates a user's information in the database.
     */
    public function modifierUtilisateur($data) {
        if (!empty($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);
            $sql = "UPDATE utilisateurs SET nom_complet = :nom, email = :email, role_id = :role_id, est_actif = :est_actif, mot_de_passe = :mot_de_passe WHERE id = :id";
        } else {
            $sql = "UPDATE utilisateurs SET nom_complet = :nom, email = :email, role_id = :role_id, est_actif = :est_actif WHERE id = :id";
        }

        $stmt = $this->db->prepare($sql);
        $params = [
            ':id' => $data['id'],
            ':nom' => $data['nom_complet'],
            ':email' => $data['email'],
            ':role_id' => $data['role_id'],
            ':est_actif' => $data['est_actif']
        ];
        if (!empty($data['mot_de_passe'])) {
            $params[':mot_de_passe'] = $data['mot_de_passe'];
        }
        return $stmt->execute($params);
    }

    /**
     * Deletes a user from the database.
     */
    public function supprimerUtilisateur($id) {
        $stmt = $this->db->prepare("DELETE FROM utilisateurs WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Retrieves all permission slugs for a given role.
     */
    public function getPermissionsPourRole($role_id) {
        $sql = "SELECT p.slug 
                FROM role_permissions rp
                JOIN permissions p ON rp.permission_id = p.id
                WHERE rp.role_id = :role_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':role_id' => $role_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }


       public function listerUtilisateursParPermission($permission_slug) {
        $sql = "SELECT DISTINCT u.id
                FROM utilisateurs u
                JOIN role_permissions rp ON u.role_id = rp.role_id
                JOIN permissions p ON rp.permission_id = p.id
                WHERE p.slug = :slug";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':slug' => $permission_slug]);
        
        // Retourne un tableau plat d'IDs, ex: [1, 5, 12]
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

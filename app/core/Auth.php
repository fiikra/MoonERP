<?php
// /app/core/Auth.php

class Auth {
    /**
     * Vérifie si l'utilisateur connecté a une permission spécifique.
     * @param string $permissionSlug Le slug de la permission à vérifier.
     * @return bool True si l'utilisateur a la permission, false sinon.
     */
    public static function can($permissionSlug) {
        // Utilise la fonction d'aide pour vérifier si l'utilisateur est connecté.
        if (!estConnecte()) {
            return false;
        }
        
        // Vérifie si le tableau des permissions existe dans la session
        // et si le slug de la permission requise s'y trouve.
        return isset($_SESSION['user_permissions']) && in_array($permissionSlug, $_SESSION['user_permissions']);
    }
}

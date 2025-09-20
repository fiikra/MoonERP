<?php
// /app/models/InventaireModel.php

class InventaireModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée une nouvelle session d'inventaire.
     * @param array $data Données de l'inventaire (type, emplacement, utilisateur_id, notes).
     * @return int|false L'ID du nouvel inventaire ou false en cas d'échec.
     */
    public function creerInventaire($data) {
        $sql = "INSERT INTO inventaires (type, emplacement, utilisateur_id, notes, statut) 
                VALUES (:type, :emplacement, :utilisateur_id, :notes, 'En cours')";
        
        $stmt = $this->db->prepare($sql);
        if ($stmt->execute($data)) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Ajoute tous les articles pertinents à une session d'inventaire.
     * @param int $inventaire_id L'ID de l'inventaire.
     * @param array $filters Filtres optionnels (ex: categorie_id).
     * @return bool True si succès.
     */
    public function ajouterArticlesPourInventaire($inventaire_id, $filters = []) {
        // Pour l'instant, on ajoute tous les articles qui sont stockés.
        // On pourra ajouter des filtres plus tard.
        $sql = "INSERT INTO inventaire_lignes (inventaire_id, article_id, designation, prix_achat_ht, quantite_theorique)
                SELECT :inventaire_id, id, designation, prix_achat_ht, stock_actuel
                FROM articles
                WHERE est_stocke = 1";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':inventaire_id' => $inventaire_id]);
    }

    /**
     * Récupère un inventaire par son ID avec ses lignes.
     * @param int $id L'ID de l'inventaire.
     * @return array|false Les données de l'inventaire.
     */
    public function trouverInventaireParId($id) {
        $inventaire = [];
        
        // Infos générales
        $stmt = $this->db->prepare("SELECT i.*, u.nom as utilisateur_nom FROM inventaires i LEFT JOIN utilisateurs u ON i.utilisateur_id = u.id WHERE i.id = :id");
        $stmt->execute([':id' => $id]);
        $inventaire['details'] = $stmt->fetch();

        if (!$inventaire['details']) return false;

        // Lignes d'articles
        $stmt_lignes = $this->db->prepare("SELECT * FROM inventaire_lignes WHERE inventaire_id = :id ORDER BY designation ASC");
        $stmt_lignes->execute([':id' => $id]);
        $inventaire['lignes'] = $stmt_lignes->fetchAll();

        return $inventaire;
    }

    /**
     * Liste tous les inventaires.
     * @return array La liste des inventaires.
     */
    public function listerInventaires() {
        $sql = "SELECT i.*, u.nom as utilisateur_nom FROM inventaires i 
                LEFT JOIN utilisateurs u ON i.utilisateur_id = u.id 
                ORDER BY i.date_creation DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Met à jour la quantité physique d'un article dans un inventaire.
     * @param int $ligne_id L'ID de la ligne d'inventaire.
     * @param int $quantite La quantité physique comptée.
     * @param string $observation Note optionnelle.
     * @return bool True si succès.
     */
    public function mettreAJourLigne($ligne_id, $quantite, $observation) {
        $sql = "UPDATE inventaire_lignes 
                SET quantite_physique = :quantite, observation = :observation 
                WHERE id = :ligne_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':quantite' => $quantite,
            ':observation' => $observation,
            ':ligne_id' => $ligne_id
        ]);
    }

    /**
     * Valide un inventaire et ajuste les stocks.
     * @param int $inventaire_id L'ID de l'inventaire.
     * @return bool True si succès.
     */
    public function validerInventaire($inventaire_id, $utilisateur_id) {
        $this->db->beginTransaction();
        try {
            // 1. Récupérer toutes les lignes avec un écart
            $lignes = $this->db->prepare("SELECT * FROM inventaire_lignes WHERE inventaire_id = :id AND ecart != 0");
            $lignes->execute([':id' => $inventaire_id]);
            
            $stockModel = new StockModel(); // Assurez-vous que ce modèle est accessible

            foreach ($lignes->fetchAll() as $ligne) {
                // 2. Créer un mouvement de stock pour chaque écart
                $type_mouvement = $ligne['ecart'] > 0 ? 'ajustement_entree' : 'ajustement_sortie';
                $notes = "Ajustement suite à l'inventaire #{$inventaire_id}. Obs: " . $ligne['observation'];
                
                $stockModel->creerMouvement([
                    'article_id' => $ligne['article_id'],
                    'type_mouvement' => $type_mouvement,
                    'quantite' => abs($ligne['ecart']),
                    'utilisateur_id' => $utilisateur_id,
                    'notes' => $notes
                ]);
            }

            // 3. Mettre à jour le statut de l'inventaire et la date de validation
            $stmt_update = $this->db->prepare("
                UPDATE inventaires 
                SET statut = 'Validé', date_validation = NOW(), 
                    total_ecart_valeur = (SELECT SUM(ecart_valeur) FROM inventaire_lignes WHERE inventaire_id = :id)
                WHERE id = :id
            ");
            $stmt_update->execute([':id' => $inventaire_id]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            // Loggez l'erreur $e->getMessage()
            return false;
        }
    }
}

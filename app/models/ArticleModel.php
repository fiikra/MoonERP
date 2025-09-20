<?php
// /app/models/ArticleModel.php

class ArticleModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Récupère tous les articles, triés par désignation.
     * @return array La liste des articles.
     */
// Add these methods to your ArticleModel class


/**
     * MODIFIED: Lists articles, calculating total stock from all locations if multi-stock is active.
     */
    public function listerArticles() {
        $isMultiStock = get_param('gestion_multi_stock') == '1';
        
        $stockField = $isMultiStock 
            ? "(SELECT SUM(s.quantite) FROM article_stock s WHERE s.article_id = a.id) as stock_actuel"
            : "a.stock_actuel";

        $stmt = $this->db->query("
            SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur, 
                   {$stockField}
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            ORDER BY a.designation ASC
        ");
        return $stmt->fetchAll();
    }





    


    /**
     * Met à jour un article existant.
     * @param array $data Les nouvelles données de l'article, incluant son ID.
     * @return bool True si succès, false sinon.
     */
 
    
    /**
     * Supprime un article par son ID.
     * @param int $id L'ID de l'article à supprimer.
     * @return bool True si succès, false sinon.
     */
    public function supprimerArticle($id) {
        $stmt = $this->db->prepare("DELETE FROM articles WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function updateImagePath($article_id, $path) {
    $sql = "UPDATE articles SET image_url = :path WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':path' => $path, ':id' => $article_id]);
}

    /**
     * MODIFIED: Creates an article, handling the new 'est_bloque_a_la_vente' field.
     */
    public function creerArticle($data) {
        $sql = "INSERT INTO articles (
            reference, designation, code_barre, 
            prix_achat_ht, prix_vente_ht, tva_taux,
            stock_alerte, est_stocke, categorie_id, 
            notes, image_url,
            marque, fournisseur_id, description, est_taxable,
            prix_promo_ht, stock_maximum, lieu_stockage,
            suivi_lot_serie, est_perissable, est_bloque_a_la_vente
        ) VALUES (
            :reference, :designation, :code_barre,
            :prix_achat_ht, :prix_vente_ht, :tva_taux,
            :stock_alerte, :est_stocke, :categorie_id,
            :notes, :image_url,
            :marque, :fournisseur_id, :description, :est_taxable,
            :prix_promo_ht, :stock_maximum, :lieu_stockage,
            :suivi_lot_serie, :est_perissable, :est_bloque_a_la_vente
        )";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }


       //modifier un article 
      public function modifierArticle($data) {
        $sql = "UPDATE articles SET 
                    reference = :reference, 
                    designation = :designation, 
                    code_barre = :code_barre, 
                    prix_achat_ht = :prix_achat_ht, 
                    prix_vente_ht = :prix_vente_ht,
                    tva_taux = :tva_taux,
                    stock_alerte = :stock_alerte, 
                    est_stocke = :est_stocke,
                    categorie_id = :categorie_id,
                    notes = :notes,
                    image_url = :image_url,
                    marque = :marque,
                    fournisseur_id = :fournisseur_id,
                    description = :description,
                    est_taxable = :est_taxable,
                    prix_promo_ht = :prix_promo_ht,
                    stock_maximum = :stock_maximum,
                    lieu_stockage = :lieu_stockage,
                    suivi_lot_serie = :suivi_lot_serie,
                    est_perissable = :est_perissable,
                    est_bloque_a_la_vente = :est_bloque_a_la_vente
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

 /**
     * MODIFIED: Finds an article by ID, now includes stock details per location.
     */
    public function trouverArticleParId($id) {
        $isMultiStock = get_param('gestion_multi_stock') == '1';
        
        $stockField = $isMultiStock 
            ? "(SELECT SUM(s.quantite) FROM article_stock s WHERE s.article_id = a.id) as stock_actuel"
            : "a.stock_actuel";

        $stmt = $this->db->prepare("
            SELECT 
                a.*, 
                c.nom as categorie_nom, 
                c.code as categorie_code,
                c.couleur as categorie_couleur,
                t.nom_raison_sociale as fournisseur_nom,
                {$stockField}
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            LEFT JOIN tiers t ON a.fournisseur_id = t.id AND t.type = 'Fournisseur'
            WHERE a.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $article = $stmt->fetch();

        if ($article && $isMultiStock) {
            $stmt_stock = $this->db->prepare("
                SELECT s.quantite, e.nom as emplacement_nom, e.id as emplacement_id
                FROM article_stock s
                JOIN emplacements e ON s.emplacement_id = e.id
                WHERE s.article_id = :id
            ");
            $stmt_stock->execute(['id' => $id]);
            $article['stock_par_emplacement'] = $stmt_stock->fetchAll(PDO::FETCH_ASSOC);
        }

        return $article;
    }


    /**
     * NEW: Assigns an article to a stock location.
     * If the assignment already exists, it does nothing.
     * @param int $article_id
     * @param int $emplacement_id
     * @return bool
     */
    public function assignerArticleAEmplacement($article_id, $emplacement_id) {
        // Use INSERT IGNORE to prevent errors if the combination already exists.
        $sql = "INSERT IGNORE INTO article_stock (article_id, emplacement_id, quantite) VALUES (:article_id, :emplacement_id, 0)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':article_id' => $article_id,
            ':emplacement_id' => $emplacement_id
        ]);
    }


    //   categories section 


    /**
 * List all categories
 */
 public function listerCategories() {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY nom ASC");
        return $stmt->fetchAll();
    }

/**
 * Find category by ID
 */
 public function trouverCategorieParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

/**
 * Create new category
 */
 public function creerCategorie($data) {
        $stmt = $this->db->prepare("
            INSERT INTO categories (nom, code, description, couleur) 
            VALUES (:nom, :code, :description, :couleur)
        ");
        return $stmt->execute($data);
    }


/**
 * Update category
 */
 public function modifierCategorie($data) {
        $stmt = $this->db->prepare("
            UPDATE categories SET 
                nom = :nom,
                code = :code,
                description = :description,
                couleur = :couleur
            WHERE id = :id
        ");
        return $stmt->execute($data);
    }

/**
 * Delete category
 */
 public function supprimerCategorie($id) {
        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }


    /**
     * Generates a new unique article reference based on its category.
     * Ex: BS-0001
     * @param int $categorie_id The ID of the article's category.
     * @return string The new generated reference.
     */
    public function genererReferencePourCategorie($categorie_id) {
        // 1. Get the category code
        $categorie = $this->trouverCategorieParId($categorie_id);
        if (!$categorie || empty($categorie['code'])) {
            // Fallback if category has no code
            return 'ART-' . date('YmdHis');
        }
        $prefix = $categorie['code'];

        // 2. Find the last number used for this prefix
        $stmt = $this->db->prepare("SELECT reference FROM articles WHERE reference LIKE :prefix ORDER BY reference DESC LIMIT 1");
        $stmt->execute([':prefix' => $prefix . '-%']);
        $dernier = $stmt->fetchColumn();

        // 3. Increment the number
        $numero = 1;
        if ($dernier) {
            $parties = explode('-', $dernier);
            $numero = (int)end($parties) + 1;
        }

        // 4. Format the new reference (e.g., BS-0001)
        return $prefix . '-' . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }

      /**
     * NOUVEAU : Recherche des articles par nom ou code-barres pour l'autocomplétion.
     *
     * @param string $query Le terme de recherche.
     * @return array La liste des articles correspondants.
     */
    public function rechercherArticlesParNomOuCode($query) {
        // CORRECTION: Utilisation de placeholders positionnels (?) pour chaque LIKE
        $sql = "SELECT id, designation, code_barre, prix_vente_ht, tva_taux ,prix_achat_ht
                FROM articles 
                WHERE designation LIKE ? OR code_barre LIKE ?
                LIMIT 10"; 

        $stmt = $this->db->prepare($sql);
        
        // CORRECTION: Fournir une valeur pour chaque placeholder '?' dans le tableau
        $searchTerm = '%' . $query . '%';
        $stmt->execute([$searchTerm, $searchTerm]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Generates a unique 13-digit internal barcode (EAN-13 format).
     * Prefixed with '200' to avoid conflicts with official barcodes.
     * @return string The new generated barcode.
     */
    public function genererCodeBarreInterne() {
        do {
            // 1. Prefix '200' is for internal use
            $prefix = '200';
            // 2. Generate 9 random digits for the main part
            $randomPart = str_pad(mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT);
            $base = $prefix . $randomPart;
            
            // 3. Calculate the EAN-13 check digit
            $sum1 = 0; $sum2 = 0;
            for ($i = 0; $i < 12; $i++) {
                if ($i % 2 == 0) {
                    $sum1 += (int)$base[$i];
                } else {
                    $sum2 += (int)$base[$i];
                }
            }
            $checksum = (10 - (($sum1 + ($sum2 * 3)) % 10)) % 10;
            $codeBarre = $base . $checksum;

            // 4. Check if it already exists (highly unlikely, but safe)
            $stmt = $this->db->prepare("SELECT id FROM articles WHERE code_barre = :code_barre");
            $stmt->execute([':code_barre' => $codeBarre]);
        } while ($stmt->fetch());

        return $codeBarre;
    }


        public function listerArticlesPourPOS($emplacement_id) {
        $sql = "SELECT 
                    a.*, 
                    s.quantite as stock_actuel -- Le stock actuel est celui de l'emplacement spécifique
                FROM articles a
                JOIN article_stock s ON a.id = s.article_id
                WHERE 
                    a.est_bloque_a_la_vente = 0 
                    AND s.emplacement_id = :emplacement_id 
                    AND s.quantite > 0
                ORDER BY a.designation ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':emplacement_id' => $emplacement_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


}
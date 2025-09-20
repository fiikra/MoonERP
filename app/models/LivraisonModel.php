<?php
// /app/models/LivraisonModel.php

class LivraisonModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

     public function validerLivraison($facture_id, $lignes_livrees, $magasinier_id, $livreur_id) {
       try {
            $this->db->beginTransaction();

            // 1. Trouver le Bon de Livraison existant lié à la facture.
            $bon_livraison = $this->trouverBonParFactureId($facture_id);
            if (!$bon_livraison) {
                throw new Exception("Aucun Bon de Livraison à préparer n'a été trouvé pour cette facture.");
            }
            $bon_livraison_id = $bon_livraison['id'];

            // 2. Mettre à jour le BL avec le livreur et le nouveau statut.
            $sql_update_bl = "UPDATE bons_livraison 
                              SET livreur_id = :livreur_id, magasinier_id = :magasinier_id, statut = 'Livré' 
                              WHERE id = :id";
            $stmt_update_bl = $this->db->prepare($sql_update_bl);
            $stmt_update_bl->execute([
                ':livreur_id' => 'a domicile',
                ':magasinier_id' => $magasinier_id,
                ':id' => $bon_livraison_id
            ]);

            // 3. Mettre à jour les lignes du BL et décrémenter le stock
            // (Cette étape suppose que les quantités peuvent être modifiées sur la page d'assignation)
            $sql_ligne = "UPDATE bon_livraison_lignes SET quantite_livree = :qte WHERE bon_livraison_id = :bl_id AND article_id = :art_id";
            $stmt_ligne = $this->db->prepare($sql_ligne);
            $stockModel = new StockModel();

            foreach ($lignes_livrees as $ligne) {
                if ($ligne['quantite_livree'] >= 0) {
                    $stmt_ligne->execute([
                        ':qte' => $ligne['quantite_livree'],
                        ':bl_id' => $bon_livraison_id,
                        ':art_id' => $ligne['article_id']
                    ]);

                    // Enregistrer la sortie de stock
                    if ($ligne['quantite_livree'] > 0) {
                        $stockModel->creerMouvement([
                            'article_id'     => $ligne['article_id'],
                            'type_mouvement' => 'sortie_vente',
                            'quantite'       => $ligne['quantite_livree'],
                            'utilisateur_id' => $magasinier_id,
                            'notes'          => "Sortie pour BL #" . $bon_livraison['numero_bl']
                        ], false); // false pour ne pas gérer de transaction imbriquée
                    }
                }
            }
            
            // 4. Mettre à jour le statut de la facture originale
            $sql_update_facture = "UPDATE factures SET statut_livraison = 'Livré' WHERE id = :facture_id";
            $stmt_update_facture = $this->db->prepare($sql_update_facture);
            $stmt_update_facture->execute([':facture_id' => $facture_id]);

            $this->db->commit();
            return $bon_livraison_id;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Erreur dans assignerLivreurEtConfirmerStock: " . $e->getMessage());
            return false;
        }
    }



    

     /**
     * NOUVELLE MÉTHODE : Récupère les bons de livraison en filtrant par un ou plusieurs statuts.
     * C'est la méthode qui manquait et causait l'erreur.
     */
    public function listerBonsParStatut(array $statuts, $limit = null) {
        $sql = "SELECT 
                    bl.*, 
                    f.numero_facture, 
                    f.statut_paiement, 
                    t.nom_raison_sociale as client_nom,
                    l.nom_complet as livreur_nom
                FROM bons_livraison bl
                JOIN factures f ON bl.facture_id = f.id
                LEFT JOIN tiers t ON f.client_id = t.id
                LEFT JOIN livreurs l ON bl.livreur_id = l.id";
        
        // Construit la clause WHERE IN (...) pour les statuts
        if (!empty($statuts)) {
            $placeholders = implode(',', array_fill(0, count($statuts), '?'));
            $sql .= " WHERE bl.statut IN ($placeholders)";
        }

        $sql .= " ORDER BY bl.date_livraison DESC";

        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($statuts);
        return $stmt->fetchAll();
    }

       public function listerTousLesBonsLivraison() {
        $sql = "SELECT 
                    bl.*, 
                    f.numero_facture, 
                    f.statut_paiement, 
                    t.nom_raison_sociale as client_nom,
                    l.nom_complet as livreur_nom
                FROM bons_livraison bl
                JOIN factures f ON bl.facture_id = f.id
                LEFT JOIN tiers t ON f.client_id = t.id
                LEFT JOIN livreurs l ON bl.livreur_id = l.id
                ORDER BY bl.date_livraison DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * BONUS : Assurez-vous d'avoir aussi une méthode pour lister TOUS les bons.
     * C'est une bonne pratique de l'avoir pour d'autres usages potentiels.
     */
  

 public function listerBonsParLivreurId($livreur_id, $date_debut = null, $date_fin = null) {
    $sql = "SELECT bl.*, f.numero_facture, f.montant_ttc as valeur_facture, t.nom_raison_sociale as client_nom
            FROM bons_livraison bl
            JOIN factures f ON bl.facture_id = f.id
            LEFT JOIN tiers t ON f.client_id = t.id
            WHERE bl.livreur_id = :livreur_id";

    // Ajout du filtre par date
    if ($date_debut && $date_fin) {
        $sql .= " AND bl.date_livraison BETWEEN :date_debut AND :date_fin";
    }

    $sql .= " ORDER BY bl.date_livraison DESC";
            
    $stmt = $this->db->prepare($sql);
    $params = [':livreur_id' => $livreur_id];
    if ($date_debut && $date_fin) {
        $params[':date_debut'] = $date_debut;
        $params[':date_fin'] = $date_fin;
    }
    $stmt->execute($params);
    return $stmt->fetchAll();
}


 /**
     * NOUVEAU : Trouve un Bon de Livraison par son ID avec toutes les infos associées.
     */
    public function trouverBonParId($id) {
    // La requête est modifiée pour utiliser u.nom au lieu de u.username
    $sql = "SELECT 
                bl.*, 
                f.numero_facture, f.client_id,
                t.nom_raison_sociale AS client_nom,
                l.nom_complet AS livreur_nom,
                u.nom_complet AS magasinier_nom -- MODIFIÉ ICI
            FROM bons_livraison bl
            JOIN factures f ON bl.facture_id = f.id
            LEFT JOIN tiers t ON f.client_id = t.id
            LEFT JOIN livreurs l ON bl.livreur_id = l.id
            LEFT JOIN utilisateurs u ON bl.magasinier_id = u.id
            WHERE bl.id = :id";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

    /**
     * NOUVEAU : Liste les articles (lignes) d'un bon de livraison spécifique.
     */
    public function listerLignesParBonId($bon_id) {
        $sql = "SELECT bll.*, a.designation 
                FROM bon_livraison_lignes bll
                JOIN articles a ON bll.article_id = a.id
                WHERE bll.bon_livraison_id = :bon_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':bon_id' => $bon_id]);
        return $stmt->fetchAll();
    }

    /**
     * NOUVEAU : Méthode générique pour changer le statut d'un BL.
     */
    public function changerStatutBon($bon_id, $nouveau_statut) {
        $sql = "UPDATE bons_livraison SET statut = :statut WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':statut' => $nouveau_statut, ':id' => $bon_id]);
    }

    /**
     * NOUVEAU : Gère l'annulation d'un BL et la réintégration du stock.
     */
    public function annulerBonDeLivraison($bon_id, $utilisateur_id) {
    $lignes = $this->listerLignesParBonId($bon_id);
    $bon = $this->trouverBonParId($bon_id);

    try {
        $this->db->beginTransaction();

        // 1. Changer le statut du BL en 'Annulé' (inchangé)
        $this->changerStatutBon($bon_id, 'Annulé');

        // 2. MODIFIÉ : Mettre à jour les statuts de la facture originale à 'Annulé'
        $sql_update_facture = "UPDATE factures SET statut_paiement = 'Annulé', statut_livraison = 'Annulé' WHERE id = :facture_id";
        $stmt_update_facture = $this->db->prepare($sql_update_facture);
        $stmt_update_facture->execute([':facture_id' => $bon['facture_id']]);

        // 3. Réintégrer le stock pour chaque article (inchangé)
        $stockModel = new StockModel();
        foreach ($lignes as $ligne) {
            $stockModel->creerMouvement([
                'article_id' => $ligne['article_id'],
                'type_mouvement' => 'entree_annulation',
                'quantite' => $ligne['quantite_livree'],
                'utilisateur_id' => $utilisateur_id,
                'notes' => "Retour stock suite à annulation BL #" . $bon['numero_bl']
            ]);
        }
        
        // 4. NOUVEAU : Annuler la créance client si la vente était à crédit ou en paiement à la livraison
        $factureModel = new FactureModel(); // On a besoin du modèle Facture
        $facture = $factureModel->trouverFactureParId($bon['facture_id']);

        if ($facture && in_array($facture['methode_paiement'], ['Credit', 'Paiement a la livraison'])) {
            if ($facture['client_id']) {
                $tiersModel = new TiersModel(); // On a besoin du modèle Tiers
                // On SOUSTRAIT le montant de la facture à la dette du client pour l'annuler
                $tiersModel->mettreAJourSoldeCredit($facture['client_id'], -$facture['montant_ttc']);
            }
        }

        $this->db->commit();
        return true;
        
    } catch (Exception $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
        error_log("Erreur lors de l'annulation du BL #$bon_id: " . $e->getMessage());
        return false;
    }
}

public function trouverBonParFactureId($facture_id) {
    $sql = "SELECT * FROM bons_livraison WHERE facture_id = :facture_id LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':facture_id' => $facture_id]);
    return $stmt->fetch();
}


    public function creerBonDeLivraisonDepuisPos($facture_id, $data_facture, $lignes_facture) {
        try {
            $this->db->beginTransaction();

            // 1. Créer le Bon de Livraison principal
            $numero_bl = 'BL-POS-' . date('Ymd-His');
            $sql_bl = "INSERT INTO bons_livraison (facture_id, numero_bl, statut, adresse_livraison, cout_livraison, magasinier_id, livreur_id, date_livraison)
                       VALUES (:fid, :num, :statut, :adresse, :cout, :mid, :lid, NOW())";
            $stmt_bl = $this->db->prepare($sql_bl);
            $stmt_bl->execute([
                ':fid'      => $facture_id,
                ':num'      => $numero_bl,
                ':statut'   => 'Prêt à livrer', // Nouveau statut direct
                ':adresse'  => $data_facture['adresse_livraison'],
                ':cout'     => $data_facture['cout_livraison'],
                ':mid'      => $data_facture['utilisateur_id'], // L'utilisateur du TPV est le préparateur
                ':lid'      => $data_facture['livreur_id']
            ]);
            $bon_livraison_id = $this->db->lastInsertId();

            // 2. Insérer les lignes du BL
            $sql_ligne = "INSERT INTO bon_livraison_lignes (bon_livraison_id, article_id, quantite_livree) VALUES (:bl_id, :art_id, :qte)";
            $stmt_ligne = $this->db->prepare($sql_ligne);

            foreach ($lignes_facture as $ligne) {
                // 'id' de l'article dans le panier correspond à 'article_id'
                if ($ligne['qte'] > 0) {
                    $stmt_ligne->execute([
                        ':bl_id'  => $bon_livraison_id,
                        ':art_id' => $ligne['id'], 
                        ':qte'    => $ligne['qte']
                    ]);
                }
            }

            // 3. Mettre à jour le statut de la facture originale pour refléter que le BL est créé
            $sql_update_facture = "UPDATE factures SET statut_livraison = 'Préparé' WHERE id = :facture_id";
            $stmt_update_facture = $this->db->prepare($sql_update_facture);
            $stmt_update_facture->execute([':facture_id' => $facture_id]);

            $this->db->commit();

              $notificationModel = new NotificationModel();
            $notificationModel->creerNotification([
                'utilisateur_id' => $data_facture['utilisateur_id'], // Notifier le magasinier qui a préparé
                'type' => 'nouvelle_livraison',
                'message' => 'Le BL ' . $numero_bl . ' est prêt à être assigné.',
                'lien' => '/livraisons/assigner/' . $facture_id
            ]);
            return $bon_livraison_id;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur lors de la création du BL depuis le TPV : " . $e->getMessage());
            return false;
        }
    }



     /**
 * Génère le prochain numéro pour un Bon de Livraison.
 */ private function genererProchainNumeroBL() {
    $db = Database::getInstance()->getConnection();
    
    // Clés spécifiques pour les bons de livraison
    $cle_format = 'format_numero_bl';
    $cle_sequence = 'prochain_numero_bl';

    try {
        // 1. Récupérer le format et le prochain numéro
        $stmt = $db->prepare("SELECT cle, valeur FROM parametres WHERE cle = :cle_format OR cle = :cle_sequence FOR UPDATE");
        $stmt->execute([':cle_format' => $cle_format, ':cle_sequence' => $cle_sequence]);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (!isset($params[$cle_format]) || !isset($params[$cle_sequence])) {
            throw new Exception("Paramètres de numérotation manquants pour les Bons de Livraison.");
        }
        
        $format = $params[$cle_format];
        $sequence = (int)$params[$cle_sequence];

        // 2. Incrémenter la séquence
        $stmt_update = $db->prepare("UPDATE parametres SET valeur = :valeur WHERE cle = :cle_sequence");
        $stmt_update->execute([':valeur' => $sequence + 1, ':cle_sequence' => $cle_sequence]);

        // 3. Générer le numéro actuel
        $remplacements = [
            '{YYYY}' => date('Y'),
            '{YY}' => date('y'),
                 '{NNNNNNNNNN}' => str_pad($sequence, 10, '0', STR_PAD_LEFT),
            '{NNNNNNNNN}' => str_pad($sequence, 9, '0', STR_PAD_LEFT),
            '{NNNNNNNN}' => str_pad($sequence, 8, '0', STR_PAD_LEFT),
            '{NNNNNNN}' => str_pad($sequence, 7, '0', STR_PAD_LEFT),
            '{NNNNNN}' => str_pad($sequence, 6, '0', STR_PAD_LEFT),
            '{NNNNN}' => str_pad($sequence, 5, '0', STR_PAD_LEFT),
            '{NNNN}' => str_pad($sequence, 4, '0', STR_PAD_LEFT),
            '{NNN}' => str_pad($sequence, 3, '0', STR_PAD_LEFT),
            '{NNN}' => str_pad($sequence, 2, '0', STR_PAD_LEFT)
        ];
        $numero_genere = str_replace(array_keys($remplacements), array_values($remplacements), $format);

        return $numero_genere;

    } catch (Exception $e) {
        error_log("Erreur dans genererProchainNumeroBL: " . $e->getMessage());
        return 'ERREUR-NUM';
    }
}

     public function creerBonDeLivraisonPourFacture($facture_id, $data_facture, $lignes_facture) {
        try {
            // La transaction est gérée par le VenteModel qui appelle cette fonction
            
            // 1. Créer le Bon de Livraison principal
            // Le numéro est différent pour distinguer l'origine (FAC = Facture)
            $numero_bl = $this->genererProchainNumeroBL();
            $sql_bl = "INSERT INTO bons_livraison (facture_id, numero_bl, statut, adresse_livraison, cout_livraison, magasinier_id, livreur_id, date_livraison)
                       VALUES (:fid, :num, :statut, :adresse, :cout, :mid, :lid, NOW())";
            $stmt_bl = $this->db->prepare($sql_bl);
            $stmt_bl->execute([
                ':fid'      => $facture_id,
                ':num'      => $numero_bl,
                // Le statut par défaut est "En préparation", car il ne s'agit pas d'une vente immédiate
                ':statut'   => 'En préparation', 
                ':adresse'  => $data_facture['adresse_livraison'],
                ':cout'     => $data_facture['cout_livraison'],
                ':mid'      => $data_facture['utilisateur_id'],
                ':lid'      => $data_facture['livreur_id'] ?? null
            ]);
            $bon_livraison_id = $this->db->lastInsertId();
            if (!$bon_livraison_id) return false;

              $notificationModel = new NotificationModel();
            $notificationModel->creerNotification([
                'utilisateur_id' => $data_facture['utilisateur_id'], // Notifier le magasinier qui a préparé
                'type' => 'nouvelle_livraison',
                'message' => 'Le BL ' . $numero_bl . ' est prêt à être assigné.',
                'lien' => '/livraisons/assigner/' . $facture_id
            ]);

            // 2. Insérer les lignes du BL
            $sql_ligne = "INSERT INTO bon_livraison_lignes (bon_livraison_id, article_id, quantite_livree) VALUES (:bl_id, :art_id, :qte)";
            $stmt_ligne = $this->db->prepare($sql_ligne);

            foreach ($lignes_facture as $ligne) {
                if ($ligne['quantite'] > 0) {
                    $stmt_ligne->execute([
                        ':bl_id'  => $bon_livraison_id,
                        ':art_id' => $ligne['article_id'], // Utilise 'article_id' depuis le formulaire de facture
                        ':qte'    => $ligne['quantite']
                    ]);
                }
            }

            return $bon_livraison_id;

        } catch (Exception $e) {
            error_log("Erreur lors de la création du BL depuis Facture : " . $e->getMessage());
            return false;
        }
    }


     /**
     * NOUVEAU: Met à jour un BL existant avec un livreur, confirme les articles et met à jour le stock.
     * Remplace l'ancienne logique de "validerLivraison" qui créait un duplicata.
     */
    public function assignerLivreurEtConfirmerStock($facture_id, $lignes_livrees, $magasinier_id, $livreur_id) {
        try {
            $this->db->beginTransaction();

            // 1. Trouver le Bon de Livraison existant lié à la facture.
            $bon_livraison = $this->trouverBonParFactureId($facture_id);
            if (!$bon_livraison) {
                throw new Exception("Aucun Bon de Livraison à préparer n'a été trouvé pour cette facture.");
            }
            $bon_livraison_id = $bon_livraison['id'];

            // 2. Mettre à jour le BL avec le livreur et le nouveau statut.
            $sql_update_bl = "UPDATE bons_livraison 
                              SET livreur_id = :livreur_id, magasinier_id = :magasinier_id, statut = 'Prêt à livrer' 
                              WHERE id = :id";
            $stmt_update_bl = $this->db->prepare($sql_update_bl);
            $stmt_update_bl->execute([
                ':livreur_id' => $livreur_id,
                ':magasinier_id' => $magasinier_id,
                ':id' => $bon_livraison_id
            ]);

            // 3. Mettre à jour les lignes du BL et décrémenter le stock
            // (Cette étape suppose que les quantités peuvent être modifiées sur la page d'assignation)
            $sql_ligne = "UPDATE bon_livraison_lignes SET quantite_livree = :qte WHERE bon_livraison_id = :bl_id AND article_id = :art_id";
            $stmt_ligne = $this->db->prepare($sql_ligne);
            $stockModel = new StockModel();

            foreach ($lignes_livrees as $ligne) {
                if ($ligne['quantite_livree'] >= 0) {
                    $stmt_ligne->execute([
                        ':qte' => $ligne['quantite_livree'],
                        ':bl_id' => $bon_livraison_id,
                        ':art_id' => $ligne['article_id']
                    ]);

                    // Enregistrer la sortie de stock
                    if ($ligne['quantite_livree'] > 0) {
                        $stockModel->creerMouvement([
                            'article_id'     => $ligne['article_id'],
                            'type_mouvement' => 'sortie_vente',
                            'quantite'       => $ligne['quantite_livree'],
                            'utilisateur_id' => $magasinier_id,
                            'notes'          => "Sortie pour BL #" . $bon_livraison['numero_bl']
                        ], false); // false pour ne pas gérer de transaction imbriquée
                    }
                }
            }
            
            // 4. Mettre à jour le statut de la facture originale
            $sql_update_facture = "UPDATE factures SET statut_livraison = 'En cours de préparation' WHERE id = :facture_id";
            $stmt_update_facture = $this->db->prepare($sql_update_facture);
            $stmt_update_facture->execute([':facture_id' => $facture_id]);

            $this->db->commit();
            return $bon_livraison_id;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Erreur dans assignerLivreurEtConfirmerStock: " . $e->getMessage());
            return false;
        }
    }




}
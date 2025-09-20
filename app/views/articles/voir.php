<?php 
// /app/views/articles/voir.php

$article = $data['article']; 
$mouvements = $data['mouvements'];

// --- Calculations for display ---
$tva = ($article['est_taxable'] ?? 1) ? (float)($article['tva_taux'] ?? get_param('taux_tva_defaut')) : 0;
$prix_vente_ttc = ($article['prix_vente_ht'] ?? 0) * (1 + $tva);
$prix_achat_ttc = ($article['prix_achat_ht'] ?? 0) * (1 + $tva);

$prix_vente_ht = $article['prix_vente_ht'] ?? 0;
$prix_achat_ht = $article['prix_achat_ht'] ?? 0;
$marge = ($prix_vente_ht > 0) ? (($prix_vente_ht - $prix_achat_ht) / $prix_vente_ht) * 100 : 0;
?>

<div class="details-container">
    <!-- Header Section -->
     <div class="header-actions">
    <a href="/articles/modifier/<?php echo $article['id']; ?>" class="btn btn-warning">Modifier</a>
    
    <?php if (Auth::can('stock_gerer')): ?>
        <a href="/stock/transfert?article_id=<?php echo $article['id']; ?>&article_designation=<?php echo urlencode($article['designation']); ?>" class="btn btn-info">
            <span class="material-icons" style="vertical-align: middle;">swap_horiz</span> Transférer le Stock
        </a>
    <?php endif; ?>
    <a href="/articles" class="btn btn-secondary">Retour à la liste</a>
</div>
    <div class="details-header">
        <div class="header-image">
            <img src="/<?php echo htmlspecialchars($article['image_url'] ?? 'assets/img/placeholder.png'); ?>" alt="Photo de l'article">
        </div>
        <div class="header-info">
            <h2 class="article-title"><?php echo htmlspecialchars($article['designation']); ?></h2>
            <p class="article-reference">Référence: <strong><?php echo htmlspecialchars($article['reference']); ?></strong></p>
            <div class="header-actions">
                <a href="/articles/modifier/<?php echo $article['id']; ?>" class="btn btn-warning">Modifier</a>
                <a href="/articles" class="btn btn-secondary">Retour à la liste</a>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="details-grid">
        <!-- Card 1: Informations de base -->
        <div class="details-card">
            <h3 class="card-title">Informations de base</h3>
            <div class="card-item"><span>Catégorie</span><strong><?php echo htmlspecialchars($article['categorie_nom'] ?? 'N/A'); ?></strong></div>
            <div class="card-item"><span>Marque</span><strong><?php echo htmlspecialchars($article['marque'] ?? 'N/A'); ?></strong></div>
            <div class="card-item"><span>Fournisseur</span><strong><?php echo htmlspecialchars($article['fournisseur_nom'] ?? 'N/A'); ?></strong></div>
            <div class="card-item"><span>Code-barres</span><strong><?php echo htmlspecialchars($article['code_barre'] ?? 'N/A'); ?></strong></div>
            <div class="card-item full-width">
                <span>Description</span>
                <p><?php echo nl2br(htmlspecialchars($article['description'] ?? 'Aucune description.')); ?></p>
            </div>
        </div>

        <!-- Card 2: Informations commerciales -->
        <div class="details-card">
            <h3 class="card-title">Informations commerciales</h3>
            <div class="card-item"><span>Prix d'Achat</span><strong><?php echo number_format($prix_achat_ht, 2); ?> HT / <?php echo number_format($prix_achat_ttc, 2); ?> TTC</strong></div>
            <div class="card-item"><span>Prix de Vente</span><strong><?php echo number_format($prix_vente_ht, 2); ?> HT / <?php echo number_format($prix_vente_ttc, 2); ?> TTC</strong></div>
            <div class="card-item"><span>Prix Promo</span><strong><?php echo !empty($article['prix_promo_ht']) ? number_format($article['prix_promo_ht'], 2) . ' HT' : 'N/A'; ?></strong></div>
            <div class="card-item"><span>Marge</span><strong class="text-success"><?php echo number_format($marge, 2); ?> %</strong></div>
            <div class="card-item"><span>Taxe (TVA)</span><strong><?php echo ($article['est_taxable'] ?? 1) ? ($tva * 100) . ' %' : 'Non applicable'; ?></strong></div>
        </div>

        <!-- Card 3: Informations de stock -->
      <div class="details-card">
    <h3 class="card-title">Informations de stock</h3>

    <?php if (get_param('gestion_multi_stock') == '1'): ?>
        <div class="card-item">
            <span>Stock Total (tous emplacements)</span>
            <strong class="stock-big"><?php echo $article['stock_actuel'] ?? 0; ?></strong>
        </div>
        
        <div class="stock-locations-table">
            <table>
                <thead>
                    <tr>
                        <th>Emplacement</th>
                        <th style="text-align: right;">Quantité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($article['stock_par_emplacement'])): ?>
                        <?php foreach($article['stock_par_emplacement'] as $stock_loc): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stock_loc['emplacement_nom']); ?></td>
                            <td style="text-align: right; font-weight: bold;"><?php echo $stock_loc['quantite']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" style="text-align: center; font-style: italic;">Cet article n'est stocké dans aucun emplacement.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="card-item">
            <span>Stock Actuel</span>
            <strong class="stock-big"><?php echo $article['stock_actuel'] ?? 0; ?></strong>
        </div>
    <?php endif; ?>

    <div class="card-item"><span>Seuil d'Alerte</span><strong><?php echo $article['stock_alerte'] ?? 'N/A'; ?></strong></div>
    <div class="card-item"><span>Stock Maximum</span><strong><?php echo $article['stock_maximum'] ?? 'N/A'; ?></strong></div>
    
    <div class="card-item full-width">
        <span>Options de suivi</span>
        <div class="tags">
            <?php if($article['est_stocke'] ?? 1): ?><span class="tag">Stock Géré</span><?php endif; ?>
            <?php if($article['suivi_lot_serie'] ?? 0): ?><span class="tag">Suivi Lot/Série</span><?php endif; ?>
            <?php if($article['est_perissable'] ?? 0): ?><span class="tag">Périssable</span><?php endif; ?>
            <?php if($article['est_bloque_a_la_vente'] ?? 0): ?><span class="tag" style="background-color: #e74c3c; color: white;">Vente Bloquée</span><?php endif; ?>
        </div>
    </div>
</div>
    </div>

    <!-- Mouvements de Stock -->
    <div class="mouvements-section">
        <h3 class="section-title">Historique des Mouvements de Stock</h3>
        <table class="mouvements-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Quantité</th>
                    <th>Utilisateur</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mouvements)): ?>
                    <tr><td colspan="5">Aucun mouvement enregistré pour cet article.</td></tr>
                <?php else: ?>
                    <?php foreach($mouvements as $mvt): ?>
                    <tr class="<?php echo strpos($mvt['type_mouvement'], 'entree') !== false ? 'entree' : 'sortie'; ?>">
                        <td><?php echo date('d/m/Y H:i', strtotime($mvt['date_mouvement'])); ?></td>
                        <td><?php echo htmlspecialchars($mvt['type_mouvement']); ?></td>
                        <td class="quantite"><strong><?php echo strpos($mvt['type_mouvement'], 'entree') !== false ? '+' : '-'; ?><?php echo $mvt['quantite']; ?></strong></td>
                        <td><?php echo htmlspecialchars($mvt['utilisateur_nom']); ?></td>
                        <td><?php echo htmlspecialchars($mvt['notes']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
/* Styles modernes pour la page de détails */
.details-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
    color: #34495e;
}
.details-header {
    display: flex;
    gap: 2rem;
    align-items: center;
    margin-bottom: 2rem;
    background: #fff;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}
.header-image img {
    width: 150px;
    height: 150px;
    border-radius: 8px;
    object-fit: cover;
}
.article-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 0.5rem 0;
}
.article-reference {
    font-size: 1rem;
    color: #7f8c8d;
    margin: 0 0 1.5rem 0;
}
.header-actions {
    display: flex;
    gap: 1rem;
}
.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    font-size: 1rem;
    text-align: center;
}
.btn-warning { background-color: #ffc107; color: #212529; }
.btn-warning:hover { background-color: #e0a800; }
.btn-secondary { background-color: #ecf0f1; color: #2c3e50; }
.btn-secondary:hover { background-color: #bdc3c7; }

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2rem;
}
.details-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.card-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 0 0 0.5rem 0;
    border-bottom: 1px solid #eee;
    padding-bottom: 0.75rem;
}
.card-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    padding: 0.5rem 0;
}
.card-item.full-width {
    flex-direction: column;
    align-items: flex-start;
}
.card-item span { color: #7f8c8d; }
.card-item strong { text-align: right; }
.card-item p { margin: 0.5rem 0 0 0; line-height: 1.6; }
.text-success { color: #27ae60; }
.stock-big { font-size: 2rem; font-weight: 700; color: #3498db; }

.tags { display: flex; gap: 0.5rem; margin-top: 0.5rem; flex-wrap: wrap; }
.tag { background-color: #ecf0f1; color: #34495e; padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.85rem; }

.mouvements-section {
    margin-top: 3rem;
}
.section-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 1.5rem;
}
.mouvements-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}
.mouvements-table th, .mouvements-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #ecf0f1;
}
.mouvements-table th {
    background-color: #f9fafb;
    font-weight: 600;
}
.mouvements-table tbody tr:last-child td {
    border-bottom: none;
}
.mouvements-table .entree { background-color: rgba(46, 204, 113, 0.05); }
.mouvements-table .sortie { background-color: rgba(231, 76, 60, 0.05); }
.mouvements-table .quantite strong {
    font-size: 1.1rem;
}
.entree .quantite strong { color: #27ae60; }
.sortie .quantite strong { color: #c0392b; }


.stock-locations-table {
    width: 100%;
    margin-top: 0.5rem;
}
.stock-locations-table table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}
.stock-locations-table th, .stock-locations-table td {
    padding: 0.5rem;
    border-bottom: 1px solid #ecf0f1;
}
.stock-locations-table th {
    text-align: left;
    color: #7f8c8d;
    font-weight: 500;
}
.stock-locations-table tbody tr:last-child td {
    border-bottom: none;
}
</style>

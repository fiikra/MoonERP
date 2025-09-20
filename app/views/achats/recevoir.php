<?php 
// /app/views/achats/recevoir.php
$commande = $data['commande'];
$lignes = $data['lignes'];
?>
<div class="container-fluid py-4">
    <form action="/achats/enregistrerReception/<?= $commande['id']; ?>" method="post" onsubmit="return confirm('Confirmez-vous la réception de ces quantités ? Le stock sera mis à jour de manière irréversible.');">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><span class="material-icons me-2">inventory</span><?= htmlspecialchars($data['titre']); ?></h2>
                <p class="text-muted mb-0">Fournisseur: <strong><?= htmlspecialchars($commande['fournisseur_nom']); ?></strong></p>
            </div>
            <button type="submit" class="btn btn-success btn-lg"><i class="material-icons me-1">check_circle</i> Enregistrer la Réception</button>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-6">
                        <label for="reference_livraison" class="form-label">Référence du Bon de Livraison Fournisseur</label>
                        <input type="text" id="reference_livraison" name="reference_livraison" class="form-control" placeholder="N° du BL sur le carton">
                    </div>
                     <div class="col-md-6">
                        <label for="notes" class="form-label">Notes sur cette réception</label>
                        <textarea id="notes" name="notes" class="form-control" rows="1"></textarea>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-dark">
                         <tr>
        <th>Article</th>
        <th class="text-center">Qté Restante</th>
        <?php if(get_param('gestion_multi_stock') == '1'): ?>
        <th style="width: 200px;">Emplacement</th>
        <?php endif; ?>
        <th class="text-center" style="width: 150px;">Qté Reçue</th>
        <th class="text-center">N° de Lot</th>
        <th class="text-center">Date Péremption</th>
    </tr>
                    </thead>
                   <tbody>
    <?php foreach($lignes as $ligne): ?>
        <?php $quantite_restante = $ligne['quantite_commandee'] - $ligne['quantite_recue']; ?>
        <?php if($quantite_restante > 0): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($ligne['designation']); ?>
                    <input type="hidden" name="lignes[<?= $ligne['id']; ?>][article_id]" value="<?= $ligne['article_id']; ?>">
                    <input type="hidden" name="lignes[<?= $ligne['id']; ?>][suivi_lot_serie]" value="<?= $ligne['suivi_lot_serie'] ?? 0; ?>">
                </td>
                <td class="text-center fw-bold fs-5"><?= $quantite_restante; ?></td>
                <td>
                    <input type="number" name="lignes[<?= $ligne['id']; ?>][quantite_recue]" value="<?= $quantite_restante; ?>" min="0" max="<?= $quantite_restante; ?>" class="form-control form-control-lg text-center">
                </td>
                  <?php if(get_param('gestion_multi_stock') == '1'): ?>
                <td>
                    <select name="lignes[<?= $ligne['id']; ?>][emplacement_id]" class="form-select" required>
                        <option value="">Choisir...</option>
                        <?php foreach($data['emplacements'] as $emp): ?>
                        <option value="<?= $emp['id']; ?>"><?= htmlspecialchars($emp['nom']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <?php endif; ?>
                <td>
                    <?php if (!empty($ligne['suivi_lot_serie'])): // Utiliser !empty() est plus sûr ?>
                        <input type="text" name="lignes[<?= $ligne['id']; ?>][numero_lot]" class="form-control" placeholder="N° de Lot">
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($ligne['suivi_lot_serie'])): ?>
                        <input type="date" name="lignes[<?= $ligne['id']; ?>][date_peremption]" class="form-control">
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
    <?php endforeach; ?>
</tbody>
                </table>
            </div>
        </div>
    </form>
</div>
<?php 
// /app/views/avoirs/creer.php


$facture = $data['facture'];
$lignes = $data['lignes'];
?>

<div class="container-fluid py-4">
    <form action="/avoirs/enregistrer" method="post" onsubmit="return confirm('Confirmez-vous la création de cet avoir ? L\'opération impactera les stocks et le solde du client.');">
        <input type="hidden" name="facture_originale_id" value="<?= $facture['id']; ?>">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><span class="material-icons me-2" style="vertical-align:bottom;">assignment_return</span><?= htmlspecialchars($data['titre']); ?></h2>
                <p class="text-muted mb-0">Pour la facture <a href="/factures/voir/<?= $facture['id'] ?>"><strong><?= htmlspecialchars($facture['numero_facture']) ?></strong></a></p>
            </div>
            <button type="submit" class="btn btn-success btn-lg"><i class="material-icons me-1">save</i> Générer l'Avoir</button>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Articles à Retourner</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Article</th>
                                    <th class="text-center">Qté Facturée</th>
                                    <th class="text-center" style="width: 150px;">Qté à Retourner</th>
                                    <th class="text-center" style="width: 150px;">Remis en stock ?</th>
                                </tr>
                            </thead>
                            <tbody id="lignes-avoir">
    <?php foreach($lignes as $index => $ligne): ?>
        <tr class="ligne-item" data-prix-ht="<?= $ligne['prix_unitaire_ht']; ?>" data-tva-taux="<?= $ligne['taux_tva']; ?>">
            <td>
                <?= htmlspecialchars($ligne['designation']); ?>
                
                <input type="hidden" name="lignes[<?= $index; ?>][article_id]" value="<?= $ligne['article_id']; ?>">
                <input type="hidden" name="lignes[<?= $index; ?>][designation]" value="<?= htmlspecialchars($ligne['designation']); ?>">
                <input type="hidden" name="lignes[<?= $index; ?>][prix_unitaire_ht]" value="<?= $ligne['prix_unitaire_ht']; ?>">
                <input type="hidden" name="lignes[<?= $index; ?>][taux_tva]" value="<?= $ligne['taux_tva']; ?>">
            </td>
            <td class="text-center fw-bold fs-5"><?= $ligne['quantite']; ?></td>
            <td class="text-center">
                <input type="number" name="lignes[<?= $index; ?>][quantite_retournee]" class="form-control form-control-lg text-center qte-retour" value="0" min="0" max="<?= $ligne['quantite']; ?>">
            </td>
            <td class="text-center">
                <div class="form-check form-switch d-flex justify-content-center">
                    <input class="form-check-input" type="checkbox" name="lignes[<?= $index; ?>][remis_en_stock]" value="1" checked style="font-size: 1.5rem;">
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 1rem;">
                    <div class="card-header"><h4><i class="material-icons me-2">receipt</i> Résumé de l'Avoir</h4></div>
                    <div class="card-body">

                        <?php if ($data['isMultiStock']): ?>
                            <div class="form-group mb-3">
                                <label for="emplacement_id" class="form-label">
                                    Emplacement de destination du stock <span class="text-danger">*</span>
                                </label>
                                <select name="emplacement_id" id="emplacement_id" class="form-select" required>
                                    <option value="" disabled selected>-- Sélectionner un emplacement --</option>
                                    <?php foreach ($data['emplacements'] as $emplacement): ?>
                                        <option value="<?= $emplacement['id']; ?>">
                                            <?= htmlspecialchars($emplacement['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="form-group mb-3">
                            <label for="notes" class="form-label">Notes sur le retour</label>
                            <textarea name="notes" id="notes" class="form-control" rows="3"></textarea>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Total HT</span><span id="total-ht">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Total TVA</span><span id="total-tva">0.00 DA</span></div>
                        <div class="d-flex justify-content-between h4 mt-2">
                            <span>MONTANT TOTAL</span>
                            <span id="total-ttc" class="fw-bolder">0.00 DA</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// ... (Your existing JavaScript code does not need to be changed)
document.addEventListener('DOMContentLoaded', function() {
    const lignesTbody = document.getElementById('lignes-avoir');
    const totalHtEl = document.getElementById('total-ht');
    const totalTvaEl = document.getElementById('total-tva');
    const totalTtcEl = document.getElementById('total-ttc');
    const submitButton = document.querySelector('button[type="submit"]');

    function calculerTotaux() {
        let totalHt = 0;
        let totalTva = 0;
        
        lignesTbody.querySelectorAll('.ligne-item').forEach(row => {
            const qteRetour = parseFloat(row.querySelector('.qte-retour').value) || 0;
            const prixHt = parseFloat(row.dataset.prixHt) || 0;
            const tvaTaux = parseFloat(row.dataset.tvaTaux) || 0;

            const ligneTotalHt = qteRetour * prixHt;
            totalHt += ligneTotalHt;
            totalTva += ligneTotalHt * (tvaTaux / 100);
        });

        const totalTtc = totalHt + totalTva;

        totalHtEl.textContent = totalHt.toFixed(2) + ' DA';
        totalTvaEl.textContent = totalTva.toFixed(2) + ' DA';
        totalTtcEl.textContent = totalTtc.toFixed(2) + ' DA';
        
        if (totalTtc > 0) {
            submitButton.disabled = false;
        } else {
            submitButton.disabled = true;
        }
    }

    lignesTbody.addEventListener('input', function(e) {
        if (e.target.classList.contains('qte-retour')) {
            const quantiteSaisie = parseInt(e.target.value, 10);
            const quantiteMax = parseInt(e.target.max, 10);

            if (quantiteSaisie > quantiteMax) {
                alert(`Attention : La quantité retournée (${quantiteSaisie}) ne peut pas dépasser la quantité facturée (${quantiteMax}).`);
                e.target.value = quantiteMax;
            }
            calculerTotaux();
        }
    });
    
    calculerTotaux();
});
</script>

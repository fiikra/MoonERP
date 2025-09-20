<?php
// /app/views/avoirs_fournisseurs/creer.php
$facture = $data['facture'];
$commande = $data['commande'];
$lignes = $data['lignes'];
?>

<div class="container-fluid py-4">
    <form id="form-creer-avoir" 
          action="/avoirsfournisseurs/enregistrer/<?= $facture['id']; ?>" 
          method="post"
          data-facture-ht="<?= $facture['montant_ht']; ?>"
      data-facture-tva="<?= $facture['montant_tva']; ?>"
      data-facture-timbre="<?= $facture['montant_timbre'] ?? 0; ?>"
      data-facture-paiement="<?= htmlspecialchars($facture['methode_paiement']); ?>"> ```

        
        <input type="hidden" name="fournisseur_id" value="<?= $facture['fournisseur_id']; ?>">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="material-icons me-2">replay_circle_filled</i><?= htmlspecialchars($data['titre']); ?></h2>
                <p class="text-muted mb-0">Commande associée : <a href="/achats/voir/<?= $commande['id']; ?>"><?= $commande['numero_commande']; ?></a></p>
            </div>
            <button type="submit" class="btn btn-success btn-lg"><i class="material-icons me-1">save</i> Enregistrer l'Avoir</button>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h4>Informations Générales</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="date_avoir" class="form-label">Date de l'Avoir <span class="text-danger">*</span></label>
                            <input type="date" id="date_avoir" name="date_avoir" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="raison" class="form-label">Raison de l'avoir</label>
                            <textarea id="raison" name="raison" class="form-control" rows="3" placeholder="Ex: Retour de marchandise endommagée..."></textarea>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="ajuster_stock" name="ajuster_stock" value="1" checked>
                            <label class="form-check-label" for="ajuster_stock"><strong>Retour de marchandise (ajuster le stock)</strong></label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h4>Articles à créditer</h4></div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Article</th>
                                    <th class="text-center">Qté Reçue</th>
                                    <th style="width: 150px;">Qté à Créditer</th>
                                    <th class="text-end">P.U. HT</th>
                                    <th class="text-end">Total Ligne HT</th>
                                </tr>
                            </thead>
                            <tbody>
                              <?php foreach($lignes as $ligne): ?>
    <tr class="ligne-avoir">
        <td>
            <?= htmlspecialchars($ligne['designation']); ?>
            </td>
        <td class="text-center">
            <span class="badge bg-secondary">Reçu: <?= $ligne['quantite_recue'] ?></span><br>
            <span class="badge bg-info">Restant: <?= $ligne['quantite_restante'] ?></span>
        </td>
        <td>
            <input type="number" name="lignes[<?= $ligne['id'] ?>][quantite]" class="form-control form-control-sm text-center quantite-credit" 
                   value="0" min="0" max="<?= $ligne['quantite_restante'] ?>" data-prix="<?= $ligne['prix_achat_unitaire_ht'] ?>">
        </td>
        <td class="text-end prix-unitaire"><?= number_format($ligne['prix_achat_unitaire_ht'], 2, ',', ' '); ?></td>
        <td class="text-end fw-bold total-ligne">0.00</td>
    </tr>
<?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-end">
                        <input type="hidden" name="montant_ht_total" id="montant_ht_total" value="0">
                        <input type="hidden" name="montant_tva_total" id="montant_tva_total" value="0">
                        <input type="hidden" name="montant_timbre_total" id="montant_timbre_total" value="0">
                        <input type="hidden" name="montant_ttc_total" id="montant_ttc_total" value="0">

                        <p class="mb-1">Total HT : <strong id="display_total_ht">0.00 DA</strong></p>
                        <p class="mb-1">TVA : <strong id="display_total_tva">0.00 DA</strong></p>
                        <p class="mb-1">Timbre : <strong id="display_total_timbre">0.00 DA</strong></p>
                        <h4 class="mb-0">Total TTC : <strong id="display_total_ttc">0.00 DA</strong></h4>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-creer-avoir');
    // Récupérer les montants de la facture originale depuis les attributs data-*
    const FACTURE_HT = parseFloat(form.dataset.factureHt) || 0;
    const FACTURE_TVA = parseFloat(form.dataset.factureTva) || 0;
    const FACTURE_TIMBRE = parseFloat(form.dataset.factureTimbre) || 0;

    function recalculateTotals() {
        let totalHtAvoir = 0;
        
        document.querySelectorAll('.ligne-avoir').forEach(function(row) {
            const quantiteInput = row.querySelector('.quantite-credit');
            const quantite = parseFloat(quantiteInput.value) || 0;
            const prix = parseFloat(quantiteInput.dataset.prix) || 0;
            
            const totalLigne = quantite * prix;
            row.querySelector('.total-ligne').textContent = totalLigne.toFixed(2);
            totalHtAvoir += totalLigne;
        });

        let totalTvaAvoir = 0;
        let totalTimbreAvoir = 0;
        
        // Calcul proportionnel de la TVA
        if (FACTURE_HT > 0) {
            const ratio = totalHtAvoir / FACTURE_HT;
            totalTvaAvoir = FACTURE_TVA * ratio;
        }

        // Le timbre est crédité UNIQUEMENT si l'avoir couvre 100% du montant HT de la facture
        if (FACTURE_PAIEMENT === 'Especes' && FACTURE_HT > 0 && Math.abs(totalHtAvoir - FACTURE_HT) < 0.01) {
            totalTimbreAvoir = FACTURE_TIMBRE;
        }
        const totalTtcAvoir = totalHtAvoir + totalTvaAvoir + totalTimbreAvoir;

        // Mettre à jour l'affichage
        document.getElementById('display_total_ht').textContent = totalHtAvoir.toFixed(2) + ' DA';
        document.getElementById('display_total_tva').textContent = totalTvaAvoir.toFixed(2) + ' DA';
        document.getElementById('display_total_timbre').textContent = totalTimbreAvoir.toFixed(2) + ' DA';
        document.getElementById('display_total_ttc').textContent = totalTtcAvoir.toFixed(2) + ' DA';

        // Mettre à jour les champs cachés pour l'envoi du formulaire
        document.getElementById('montant_ht_total').value = totalHtAvoir.toFixed(2);
        document.getElementById('montant_tva_total').value = totalTvaAvoir.toFixed(2);
        document.getElementById('montant_timbre_total').value = totalTimbreAvoir.toFixed(2);
        document.getElementById('montant_ttc_total').value = totalTtcAvoir.toFixed(2);
    }

    // Ajouter un écouteur d'événements à tous les champs de quantité
    document.querySelectorAll('.quantite-credit').forEach(function(input) {
        input.addEventListener('input', recalculateTotals);
    });
    document.querySelectorAll('.quantite-credit').forEach(function(input) {
    input.addEventListener('input', function(e) {
        
        // --- BLOC DE VALIDATION AJOUTÉ ---
        const quantiteSaisie = parseInt(e.target.value, 10);
        const quantiteMax = parseInt(e.target.max, 10);

        if (quantiteSaisie > quantiteMax) {
            alert(`Attention : La quantité à créditer (${quantiteSaisie}) ne peut pas dépasser la quantité reçue (${quantiteMax}).`);
            e.target.value = quantiteMax; // Corrige automatiquement la valeur
        }
        // --- FIN DU BLOC DE VALIDATION ---
        
        // On lance le calcul des totaux après la vérification
        recalculateTotals();
    });
});

    // Calculer les totaux une première fois au chargement de la page
    recalculateTotals();
});
</script>
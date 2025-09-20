<?php 
    // On récupère la facture et on calcule le montant restant à payer
    $facture = $data['facture']; 
    $restant_a_payer = $facture['montant_ttc'] - $facture['montant_paye'];
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h2 class="mb-0"><i class="bi bi-cash-coin"></i> <?php echo $data['titre']; ?></h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-info border-0">
                        <p class="mb-1"><strong>Client:</strong> <?php echo htmlspecialchars($facture['nom_raison_sociale']); ?></p>
                        <p class="mb-1"><strong>Total Facture:</strong> <?php echo number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</p>
                        <p class="mb-0"><strong>Restant à payer:</strong> <strong class="fs-5 text-danger"><?php echo number_format($restant_a_payer, 2, ',', ' '); ?> DA</strong></p>
                    </div>

                    <form action="/factures/enregistrerPaiement/<?php echo $facture['id']; ?>" method="post">
                        
                        <div class="mb-3">
                            <label for="montant_versement" class="form-label"><strong>Montant du Versement *</strong></label>
                            <input type="number" name="montant_versement" id="montant_versement" class="form-control form-control-lg" value="<?php echo number_format($restant_a_payer, 2, '.', ''); ?>" step="0.01" max="<?php echo number_format($restant_a_payer, 2, '.', ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="methode_paiement_encaissement" class="form-label">Méthode d'encaissement</label>
                            <select name="methode_paiement_encaissement" class="form-select">
                                <option value="Virement" <?php if($facture['methode_paiement'] == 'Virement') echo 'selected'; ?>>Virement</option>
                                <option value="Especes">Espèces</option>
                                <option value="TPE">TPE</option>
                            </select>
                        </div>

                         <div class="mb-3">
                            <label for="reference_paiement" class="form-label">Référence de paiement (Optionnel)</label>
                            <input type="text" name="reference_paiement" id="reference_paiement" class="form-control" placeholder="N° transaction, chèque...">
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle-fill"></i> Enregistrer le Paiement</button>
                            <a href="/factures/voir/<?php echo $facture['id']; ?>" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


<?php
$facture = $data['facture'];
// LE CALCUL INCLUT MAINTENANT L'AVANCE DE LA COMMANDE
$total_deja_paye = ($facture['montant_paye'] ?? 0) + ($facture['montant_avance'] ?? 0);
$reste_a_payer = $facture['montant_ttc'] - $total_deja_paye;
?>
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h2 class="mb-1"><?= htmlspecialchars($data['titre']); ?></h2>
                    <p class="text-muted mb-0">Facture N° <?= htmlspecialchars($facture['numero_facture']); ?></p>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <p class="mb-1"><strong>Total Facture :</strong> <?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</p>
                      <p class="mb-1"><strong>Déjà Payé (Avance incluse) :</strong> <?= number_format($total_deja_paye, 2, ',', ' '); ?> DA</p> <hr>
                        <p class="mb-0 h5"><strong>Reste à Payer :</strong> <?= number_format($reste_a_payer, 2, ',', ' '); ?> DA</p>
                    </div>

                    <form action="/paiementsfournisseurs/enregistrer/<?= $facture['id']; ?>" method="post">
                        <input type="hidden" name="montant" id="montant_avance" value="<?= number_format($total_deja_paye, 2, ',', ' '); ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="montant" class="form-label">Montant à Payer <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="montant" name="montant" class="form-control" value="<?= $reste_a_payer; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date_paiement" class="form-label">Date du Paiement <span class="text-danger">*</span></label>
                                <input type="date" id="date_paiement" name="date_paiement" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="methode_paiement" class="form-label">Méthode de Paiement</label>
                            <select id="methode_paiement" name="methode_paiement" class="form-select">
                                <option value="Virement">Virement</option>
                                <option value="Chèque">Chèque</option>
                                <option value="Espèces">Espèces</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="reference_paiement" class="form-label">Référence (N° chèque, transaction...)</label>
                            <input type="text" id="reference_paiement" name="reference_paiement" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea id="notes" name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="text-end">
                            <a href="/facturesfournisseurs/voir/<?= $facture['id']; ?>" class="btn btn-secondary">Annuler</a>
                            <button type="submit" class="btn btn-success">Enregistrer le Paiement</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


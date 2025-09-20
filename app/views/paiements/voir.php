
<?php
$facture = $data['facture'];
$paiements = $data['paiements'];
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-collection-fill"></i> <?php echo $data['titre']; ?></h2>
        <div>
            <a href="/paiements" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour au suivi</a>
            <a href="/factures/voir/<?php echo $facture['id']; ?>" class="btn btn-primary"><i class="bi bi-file-earmark-text"></i> Voir la Facture</a>
             <a href="/factures/encaisser/<?php echo $facture['id']; ?>" class="btn btn-sm btn-success" title="Encaisser le paiement"><i class="bi bi-cash-coin"></i> Encaisser</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h4>Récapitulatif de la Facture</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Client:</strong> <?php echo htmlspecialchars($facture['nom_raison_sociale']); ?></p>
                    <p><strong>Date Facture:</strong> <?php echo date('d/m/Y', strtotime($facture['date_facturation'])); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1 h5">Total TTC: <?php echo number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</p>
                    <p class="mb-1 text-success h5">Montant Payé: <?php echo number_format($facture['montant_paye'], 2, ',', ' '); ?> DA</p>
                    <p class="mb-0 text-danger h5">Restant: <?php echo number_format($facture['montant_ttc'] - $facture['montant_paye'], 2, ',', ' '); ?> DA</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-clock-history"></i> Historique des Versements</h4>
        </div>
        <div class="card-body">
            <?php if (empty($paiements)): ?>
                <div class="alert alert-warning">Aucun versement n'a encore été enregistré pour cette facture.</div>
            <?php else: ?>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Date du Paiement</th>
                            <th>Montant Versé</th>
                            <th>Méthode</th>
                            <th>Référence</th>
                            <th>Enregistré par</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($paiements as $paiement): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($paiement['date_paiement'])); ?></td>
                            <td><strong><?php echo number_format($paiement['montant'], 2, ',', ' '); ?> DA</strong></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($paiement['methode_paiement']); ?></span></td>
                            <td><?php echo htmlspecialchars($paiement['reference_paiement'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($paiement['nom_utilisateur'] ?? 'Système'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>


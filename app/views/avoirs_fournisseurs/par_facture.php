<?php
$facture = $data['facture'];
$avoirs = $data['avoirs'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="material-icons me-2">list_alt</i><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">
                Fournisseur: <strong><?= htmlspecialchars($facture['fournisseur_nom']); ?></strong> |
                Total Facture: <strong><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</strong>
            </p>
        </div>
        <a href="/facturesfournisseurs/voir/<?= $facture['id'] ?>" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour à la facture</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Liste des Avoirs Émis</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($avoirs)): ?>
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>N° Avoir</th>
                            <th>Date</th>
                            <th>Raison</th>
                            <th class="text-end">Montant TTC</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            $totalAvoirs = 0;
                            foreach($avoirs as $avoir): 
                            $totalAvoirs += $avoir['montant_ttc'];
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($avoir['numero_avoir']); ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></td>
                            <td><?= htmlspecialchars($avoir['raison'] ?? 'N/A'); ?></td>
                            <td class="text-end text-danger">- <?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</td>
                            <td class="text-center">
                                <a href="/avoirsfournisseurs/voir/<?= $avoir['id']; ?>" class="btn btn-sm btn-outline-primary">Voir les détails</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="3" class="text-end"><strong>Total des Avoirs :</strong></td>
                            <td class="text-end fw-bold">- <?= number_format($totalAvoirs, 2, ',', ' '); ?> DA</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Solde Net de la Facture :</strong></td>
                            <td class="text-end h5 text-success"><?= number_format($facture['montant_ttc'] - $totalAvoirs, 2, ',', ' '); ?> DA</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            <?php else: ?>
                <p class="text-center text-muted">Aucun avoir n'a été enregistré pour cette facture.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
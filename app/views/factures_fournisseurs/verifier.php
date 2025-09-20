<?php
// /app/views/factures_fournisseurs/verifier.php
$facture = $data['facture'];
$commande = $data['commande'];
$lignes_commande = $data['lignes_commande'];
$receptions = $data['receptions'];

// Prépare une variable pour comparer les totaux
$montants_identiques = (abs($facture['montant_ttc'] - $commande['montant_ttc']) < 0.01);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="material-icons me-2">fact_check</i> <?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Comparez les informations ci-dessous, puis approuvez ou marquez la facture en anomalie.</p>
        </div>
        <a href="/facturesfournisseurs" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0">Analyse de Conformité (Commande vs Réceptions)</h4>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Article</th>
                                <th class="text-center">Qté Commandée</th>
                                <th class="text-center">Qté Reçue</th>
                                <th class="text-center">Écart</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes_commande as $ligne): ?>
                                <?php
                                    $ecart = $ligne['quantite_recue'] - $ligne['quantite_commandee'];
                                    $rowClass = '';
                                    if ($ecart < 0) $rowClass = 'table-danger'; // Manquant
                                    if ($ecart > 0) $rowClass = 'table-warning'; // Surplus
                                ?>
                                <tr class="<?= $rowClass; ?>">
                                    <td><?= htmlspecialchars($ligne['designation']); ?></td>
                                    <td class="text-center"><?= $ligne['quantite_commandee']; ?></td>
                                    <td class="text-center fw-bold"><?= $ligne['quantite_recue']; ?></td>
                                    <td class="text-center fw-bold">
                                        <?php if ($ecart != 0): ?>
                                            <?= $ecart > 0 ? '+' : '' ?><?= $ecart; ?>
                                        <?php else: ?>
                                            <i class="material-icons text-success" title="Conforme">check_circle</i>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <small class="text-muted">
                        <span class="badge bg-danger me-1">&nbsp;</span> Ligne avec quantité manquante.
                        <span class="badge bg-warning me-1 ms-2">&nbsp;</span> Ligne avec quantité en surplus.
                    </small>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="mb-0">Détails de la Facture</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>N° Facture :</strong> <?= htmlspecialchars($facture['numero_facture']); ?></li>
                    <li class="list-group-item"><strong>Date :</strong> <?= date('d/m/Y', strtotime($facture['date_facture'])); ?></li>
                    <li class="list-group-item"><strong>Montant TTC Facture :</strong> <strong class="fs-5"><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</strong></li>
                    <li class="list-group-item"><strong>Montant TTC Commande :</strong> <span class="fs-5"><?= number_format($commande['montant_ttc'], 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <strong>Conformité des montants</strong>
                        <?php if ($montants_identiques): ?>
                            <span class="badge bg-success"><i class="material-icons me-1" style="font-size:1em; vertical-align:middle;">check</i> Conforme</span>
                        <?php else: ?>
                            <span class="badge bg-danger"><i class="material-icons me-1" style="font-size:1em; vertical-align:middle;">warning</i> Non Conforme</span>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Document PDF</h5></div>
                <div class="card-body p-0" style="height: 400px;">
                    <iframe src="/facturesfournisseurs/voir_pdf/<?= $facture['id']; ?>" width="100%" height="100%" frameborder="0"></iframe>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4 class="mb-0">Actions de Vérification</h4></div>
                <div class="card-body">
                    <form action="/facturesfournisseurs/changerStatut/<?= $facture['id']; ?>" method="post">
                        <div class="mb-3">
                            <label for="notes_verification" class="form-label">Notes de vérification (optionnel)</label>
                            <textarea id="notes_verification" name="notes" class="form-control" rows="2" placeholder="Ex: Montant différent de la commande, article manquant..."></textarea>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="statut" value="Vérifiée" class="btn btn-success"><i class="material-icons me-1">check_circle</i> Approuver la Facture</button>
                            <button type="submit" name="statut" value="En Anomalie" class="btn btn-danger"><i class="material-icons me-1">warning</i> Marquer en Anomalie</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
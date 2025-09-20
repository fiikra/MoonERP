<?php 
// /app/views/avoirs/voir.php
$avoir = $data['avoir'];
$lignes = $data['lignes'];
$client = $data['client'];
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="material-icons me-2" style="vertical-align:bottom;">assignment_return</i><?= htmlspecialchars($data['titre']); ?></h2>
        <a href="/avoirs" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h4>Informations sur l'Avoir</h4></div>
                <div class="card-body">
                    <p><strong>N° Avoir :</strong> <?= htmlspecialchars($avoir['numero_avoir']); ?></p>
                    <p><strong>Date :</strong> <?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></p>
                    <p><strong>Facture d'origine :</strong> <a href="/factures/voir/<?= $avoir['facture_originale_id']; ?>"><?= htmlspecialchars($avoir['num_fact_orig']); ?></a></p>
                    <p><strong>Créé par :</strong> <?= htmlspecialchars($avoir['utilisateur_nom']); ?></p>
                    <p><strong>Notes :</strong> <?= nl2br(htmlspecialchars($avoir['notes'])); ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h4>Articles Retournés</h4></div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Désignation</th>
                                <th class="text-center">Qté Retournée</th>
                                <th class="text-end">Prix U. HT</th>
                                <th class="text-end">Total Ligne HT</th>
                                <th class="text-center">Remis en stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($lignes as $ligne): ?>
                            <tr>
                                <td><?= htmlspecialchars($ligne['designation']); ?></td>
                                <td class="text-center fw-bold"><?= $ligne['quantite_retournee']; ?></td>
                                <td class="text-end"><?= number_format($ligne['prix_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                                <td class="text-end"><?= number_format($ligne['prix_unitaire_ht'] * $ligne['quantite_retournee'], 2, ',', ' '); ?> DA</td>
                                <td class="text-center">
                                    <span class="badge <?= $ligne['remis_en_stock'] ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?= $ligne['remis_en_stock'] ? 'Oui' : 'Non'; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-end">
                    <p class="mb-1">Total HT : <?= number_format($avoir['montant_ht'], 2, ',', ' '); ?> DA</p>
                    <p class="mb-2">Total TVA : <?= number_format($avoir['montant_tva'], 2, ',', ' '); ?> DA</p>
                    <h4 class="mb-3">Montant Total de l'Avoir : <strong><?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</strong></h4>
                    
                    <?php if ($client && $client['solde_credit'] < 0): ?>
                        <a href="/remboursements/creer/<?= $data['avoir']['id'] ?>" class="btn btn-success">
                            <i class="material-icons me-1">paid</i> Procéder au Remboursement
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
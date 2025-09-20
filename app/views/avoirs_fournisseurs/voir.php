<?php
$avoir = $data['avoir'];
$lignes = $data['lignes'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="material-icons me-2">visibility</i> <?= htmlspecialchars($data['titre']); ?></h2>
        <a href="/avoirsfournisseurs" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour à la liste</a>
         <a href="/avoirsfournisseurs/imprimer/<?= $avoir['id']; ?>" target="_blank" class="btn btn-dark">
            <i class="material-icons me-1">print</i> Imprimer
        </a>
    </div>

    <div class="card">
        <div class="card-header bg-light">
    <div class="row align-items-center">
        <div class="col-md-4">
            <strong>Fournisseur :</strong><br>
            <a href="/tiers/voir/<?= $avoir['fournisseur_id']; ?>"><?= htmlspecialchars($avoir['fournisseur_nom']); ?></a>
        </div>
        <div class="col-md-4">
            <strong>Date de l'avoir :</strong><br>
            <?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?>
        </div>
        <div class="col-md-4">
            <strong>Documents d'origine :</strong><br>
            <ul class="list-unstyled mb-0">
                <li>
                    <i class="material-icons" style="font-size:1em; vertical-align:middle;">description</i>
                    Facture : <a href="/achats/voir/<?= $avoir['commande_id']; ?>#facture-<?= $avoir['facture_id']; ?>"><?= htmlspecialchars($avoir['facture_numero']); ?></a>
                </li>
                <li>
                    <i class="material-icons" style="font-size:1em; vertical-align:middle;">receipt_long</i>
                    Cde : <a href="/achats/voir/<?= $avoir['commande_id']; ?>"><?= htmlspecialchars($avoir['numero_commande']); ?></a>
                </li>
                 <li>
                    <i class="material-icons" style="font-size:1em; vertical-align:middle;">payments</i>
                    Paiement Facture : <strong><?= htmlspecialchars($avoir['facture_methode_paiement']); ?></strong>
                </li>
            </ul>
        </div>
    </div>
</div>
        <div class="card-body">
            <h5 class="card-title">Articles concernés par l'avoir</h5>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Désignation</th>
                            <th class="text-center">Quantité</th>
                            <th class="text-end">P.U. HT</th>
                            <th class="text-end">Total HT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($lignes as $ligne): ?>
                        <tr>
                            <td><?= htmlspecialchars($ligne['designation']); ?></td>
                            <td class="text-center"><?= $ligne['quantite']; ?></td>
                            <td class="text-end"><?= number_format($ligne['prix_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                            <td class="text-end"><?= number_format($ligne['total_ht'], 2, ',', ' '); ?> DA</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <hr>
            <div class="row justify-content-end">
                <div class="col-md-4">
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total HT :</span>
                            <strong><?= number_format($avoir['montant_ht'], 2, ',', ' '); ?> DA</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>TVA :</span>
                            <strong><?= number_format($avoir['montant_tva'], 2, ',', ' '); ?> DA</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total TTC :</span>
                            <strong class="fs-5"><?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</strong>
                        </li>
                    </ul>
                </div>
            </div>
             <?php if(!empty($avoir['raison'])): ?>
                <div class="mt-4">
                    <h6>Raison de l'avoir :</h6>
                    <p class="text-muted fst-italic"><?= nl2br(htmlspecialchars($avoir['raison'])); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
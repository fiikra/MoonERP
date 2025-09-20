<?php
$devis = $data['devis'];
$lignes = $data['lignes'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><span class="material-icons me-2">visibility</span><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Client : <strong><?= htmlspecialchars($devis['nom_raison_sociale']); ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="/devisclients" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour</a>
            <a href="/devisclients/imprimer/<?= $devis['id']; ?>" class="btn btn-dark" target="_blank"><i class="material-icons me-1">print</i> Imprimer</a>
            
            <?php if($devis['statut'] == 'Brouillon'): ?>
                <a href="/devisclients/annuler/<?= $devis['id']; ?>" class="btn btn-warning"><i class="material-icons me-1">cancel</i> Annuler</a>
                <a href="/factures/creerDepuisDevis/<?= $devis['id']; ?>" class="btn btn-success"><i class="material-icons me-1">transform</i> Transformer en Facture</a>
            <?php endif; ?>
            
            <?php if($devis['statut'] == 'Annulé'): ?>
                 <a href="/devisclients/supprimer/<?= $devis['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer définitivement ce devis ?');"><i class="material-icons me-1">delete_forever</i> Supprimer</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h4>Détails du Devis</h4></div>
                <div class="card-body">
                    <p><strong>Client :</strong> <a href="/tiers/voir/<?= $devis['client_id'] ?>"><?= htmlspecialchars($devis['nom_raison_sociale']); ?></a></p>
                    <p><strong>Date :</strong> <?= date('d/m/Y', strtotime($devis['date_devis'])); ?></p>
                    <p><strong>Valide jusqu'au :</strong> <?= $devis['date_validite'] ? date('d/m/Y', strtotime($devis['date_validite'])) : 'N/A'; ?></p>
                    
                    <p><strong>Statut :</strong> 
                        <span class="badge 
                            <?php 
                                switch($devis['statut']) {
                                    case 'Brouillon': echo 'bg-secondary'; break;
                                    case 'Facturé': echo 'bg-success'; break;
                                    case 'Annulé': echo 'bg-warning'; break;
                                    default: echo 'bg-light text-dark';
                                }
                            ?>">
                            <?= htmlspecialchars($devis['statut']); ?>
                        </span>
                    </p>

                    <?php if(!empty($devis['facture_id'])): ?>
                        <div class="alert alert-success mt-3">
                            Devis transformé en <a href="/factures/voir/<?= $devis['facture_id']; ?>" class="alert-link">Facture #<?= $devis['numero_facture']; ?></a>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h4>Articles du Devis</h4></div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Désignation</th>
                                <th class="text-end">Quantité</th>
                                <th class="text-end">P.U. HT</th>
                                <th class="text-end">TVA (%)</th>
                                <th class="text-end">Total HT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($lignes as $ligne): ?>
                                <tr>
                                    <td><?= htmlspecialchars($ligne['designation']); ?></td>
                                    <td class="text-end"><?= $ligne['quantite']; ?></td>
                                    <td class="text-end"><?= number_format($ligne['prix_unitaire_ht'], 2, ',', ' '); ?></td>
                                    <td class="text-end"><?= number_format($ligne['taux_tva'], 2, ',', ' '); ?>%</td>
                                    <td class="text-end fw-bold"><?= number_format($ligne['quantite'] * $ligne['prix_unitaire_ht'], 2, ',', ' '); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-body">
                    <div class="row justify-content-end">
                        <div class="col-md-6">
                            <table class="table">
                                <tbody>
                                    <tr>
                                        <th>Total HT</th>
                                        <td class="text-end"><?= number_format($devis['montant_ht'], 2, ',', ' '); ?> DA</td>
                                    </tr>
                                    <tr>
                                        <th>Remise</th>
                                        <td class="text-end">- <?= number_format($devis['montant_remise'], 2, ',', ' '); ?> DA</td>
                                    </tr>
                                     <tr>
                                        <th>Total TVA</th>
                                        <td class="text-end"><?= number_format($devis['montant_tva'], 2, ',', ' '); ?> DA</td>
                                    </tr>
                                     <tr>
                                        <th>Timbre Fiscal</th>
                                        <td class="text-end"><?= number_format($devis['montant_timbre'], 2, ',', ' '); ?> DA</td>
                                    </tr>
                                    <tr class="table-secondary fs-5">
                                        <th >Total TTC</th>
                                        <td class="text-end fw-bold"><?= number_format($devis['montant_ttc'], 2, ',', ' '); ?> DA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if(!empty($devis['notes'])): ?>
                        <div class="mt-4">
                            <h5>Notes :</h5>
                            <p class="text-muted fst-italic"><?= nl2br(htmlspecialchars($devis['notes'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
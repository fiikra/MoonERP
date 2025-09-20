<?php 
$devis = $data['devis'];
$lignes = $data['lignes'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><span class="material-icons me-2">visibility</span><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Fournisseur : <strong><?= htmlspecialchars($devis['fournisseur_nom']); ?></strong></p>
        </div>
      <div class="d-flex gap-2">
    <a href="/achats/devis" class="btn btn-secondary"> Retour...</a>
    <?php if($devis['statut'] == 'En attente'): ?>
        <a href="/achats/supprimer_devis/<?= $devis['id']; ?>" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce devis ?');">
            <i class="material-icons me-1">delete</i> Supprimer
        </a>
        <a href="/achats/creerDepuisDevis/<?= $devis['id']; ?>" class="btn btn-success btn-lg" ...>
            ... Transformer en Commande
        </a>
    <?php endif; ?>
</div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <div>
                <p class="mb-0"><strong>Date du devis :</strong> <?= date('d/m/Y', strtotime($devis['date_devis'])); ?></p>
                <p class="mb-0"><strong>Valide jusqu'au :</strong> <?= $devis['date_validite'] ? date('d/m/Y', strtotime($devis['date_validite'])) : 'N/A'; ?></p>
            </div>
            <p><strong>Statut :</strong> <span class="badge bg-info text-dark fs-6"><?= htmlspecialchars($devis['statut']); ?></span></p>
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Désignation</th>
                        <th class="text-center">Quantité</th>
                        <th class="text-end">P.U. Achat HT</th>
                        <th class="text-end">Total HT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $ligne): ?>
                    <tr>
                        <td><?= htmlspecialchars($ligne['designation']); ?></td>
                        <td class="text-center"><?= $ligne['quantite']; ?></td>
                        <td class="text-end"><?= number_format($ligne['prix_achat_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                        <td class="text-end fw-bold"><?= number_format($ligne['prix_achat_unitaire_ht'] * $ligne['quantite'], 2, ',', ' '); ?> DA</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total HT</strong></td>
                        <td class="text-end fw-bold fs-5"><?= number_format($devis['montant_ht'], 2, ',', ' '); ?> DA</td>
                    </tr>
                     <tr>
                        <td colspan="3" class="text-end"><strong>Total TTC (estimé)</strong></td>
                        <td class="text-end fw-bold fs-4"><?= number_format($devis['montant_ttc'], 2, ',', ' '); ?> DA</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
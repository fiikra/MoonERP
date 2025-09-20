<?php
// /app/views/factures/voir.php
$facture = $data['facture'];
$lignes = $data['lignes'];
$total_deja_rembourse = $data['total_deja_rembourse'];
$bon_livraison = $data['bon_livraison'] ?? null;
$avoirs_existants = $data['avoirs_existants'] ?? [];
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h2 class="mb-2 mb-md-0"><i class="bi bi-file-earmark-text"></i> <?php echo $data['titre']; ?></h2>
        <div class="d-flex gap-2 flex-wrap">
            <a href="/factures" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
            <a href="/paiements/voir/<?php echo $facture['id']; ?>" class="btn btn-info"><i class="bi bi-cash-stack"></i> Paiements</a>
            <a href="/factures/imprimer/<?php echo $facture['id']; ?>" class="btn btn-primary" target="_blank"><i class="bi bi-printer"></i> Imprimer</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h4><i class="bi bi-info-circle"></i> Informations Générales</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Date:</strong> <?php echo date('d/m/Y H:i', strtotime($facture['date_facturation'])); ?></li>
                    <li class="list-group-item"><strong>Méthode Paiement:</strong> <?php echo htmlspecialchars($facture['methode_paiement']); ?></li>
                    <?php if (!empty($facture['reference_paiement'])): ?>
                        <li class="list-group-item"><strong>Référence:</strong> <?php echo htmlspecialchars($facture['reference_paiement']); ?></li>
                    <?php endif; ?>
                     <?php if (!empty($facture['notes'])): ?>
                        <li class="list-group-item"><strong>Note:</strong> <span class="text-success"><?php echo htmlspecialchars($facture['notes']); ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                     <h4><i class="bi bi-wallet2"></i> Statut du Paiement</h4>
                </div>
                <div class="card-body text-center">
                    <?php
                    $badgeClass = 'bg-warning text-dark';
                    if ($facture['statut_paiement'] == 'Payé') $badgeClass = 'bg-success';
                    if ($facture['statut_paiement'] == 'Partiellement payé') $badgeClass = 'bg-info text-dark';
                    ?>
                    <span class="badge fs-5 <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($facture['statut_paiement']); ?></span>

                     <?php if ($facture['statut_paiement'] != 'Payé'): ?>
                        <a href="/factures/encaisser/<?php echo $facture['id']; ?>" class="btn btn-success d-block mt-3"><i class="bi bi-cash-coin"></i> Enregistrer un versement</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h4><i class="bi bi-person-circle"></i> Informations Client</h4>
                </div>
                <div class="card-body">
                    <?php if ($facture['client_id']): ?>
                        <h5><a href="/tiers/voir/<?php echo $facture['client_id']; ?>"><?php echo htmlspecialchars($facture['nom_raison_sociale']); ?></a></h5>
                        <p class="mb-1"><strong>Adresse:</strong> <?php echo nl2br(htmlspecialchars($facture['adresse'])); ?></p>
                        <p class="mb-0"><strong>NIF:</strong> <?php echo htmlspecialchars($facture['nif']); ?></p>
                    <?php else: ?>
                        <p>Vente au comptoir (Client Anonyme)</p>
                    <?php endif; ?>
                </div>
            </div>
             <?php if ($bon_livraison || !empty($avoirs_existants)): ?>
            <div class="card">
                 <div class="card-header">
                    <h4><i class="bi bi-link-45deg"></i> Documents Liés</h4>
                </div>
                <div class="card-body">
                     <?php if ($bon_livraison): ?>
                        <p><strong>Livraison :</strong> 
                            <a href="/livraisons/voir/<?= $bon_livraison['id'] ?>" class="fw-bold">
                                <?= htmlspecialchars($bon_livraison['numero_bl']) ?>
                            </a>
                             <span class="badge bg-info text-dark ms-2"><?= htmlspecialchars($bon_livraison['statut']) ?></span>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($avoirs_existants)): ?>
                         <strong>Avoir(s) :</strong>
                        <?php foreach ($avoirs_existants as $avoir): ?>
                            <p class="mb-0"><a href="/avoirs/voir/<?= $avoir['id'] ?>"><i class="bi bi-arrow-return-left"></i> <?= htmlspecialchars($avoir['numero_avoir']) ?></a></p>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4><i class="bi bi-box-seam"></i> Articles Facturés</h4>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Désignation</th>
                                <th class="text-center">Qté</th>
                                <th class="text-end">P.U. HT</th>
                                <th class="text-end">Total Ligne HT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes as $ligne): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ligne['designation']); ?></td>
                                    <td class="text-center"><?php echo $ligne['quantite']; ?></td>
                                    <td class="text-end"><?php echo number_format($ligne['prix_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                                    <td class="text-end"><strong><?php echo number_format($ligne['prix_unitaire_ht'] * $ligne['quantite'], 2, ',', ' '); ?> DA</strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-6 d-flex align-items-center">
                           
                             <?php if (Auth::can('avoirs_creer') && $total_deja_rembourse < $facture['montant_ttc']): ?>
                                <a href="/avoirs/creer/<?php echo $facture['id']; ?>" class="btn btn-danger"><i class="bi bi-arrow-return-left"></i> Générer Avoir / Retour</a>
                            <?php elseif ($total_deja_rembourse > 0): ?>
                                <div class="alert alert-success p-2"><i class="bi bi-check-circle-fill"></i> Retour déjà traité.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 text-end">
                            <p class="mb-1">Total HT: <strong><?php echo number_format($facture['montant_ht'], 2, ',', ' '); ?> DA</strong></p>
                            <?php if ($facture['cout_livraison'] > 0): ?>
                                <p class="mb-1">Livraison: <strong><?php echo number_format($facture['cout_livraison'], 2, ',', ' '); ?> DA</strong></p>
                            <?php endif; ?>
                            <?php if ($facture['montant_tva'] > 0): ?>
                                <p class="mb-1">TVA: <strong><?php echo number_format($facture['montant_tva'], 2, ',', ' '); ?> DA</strong></p>
                            <?php endif; ?>
                            <?php if ($facture['montant_timbre'] > 0): ?>
                                <p class="mb-1">Timbre: <strong><?php echo number_format($facture['montant_timbre'], 2, ',', ' '); ?> DA</strong></p>
                            <?php endif; ?>
                            <hr class="my-2">
                            <h4 class="mb-1">Total TTC: <strong><?php echo number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</strong></h4>
                            <h5 class="text-success">Montant Payé: <strong><?php echo number_format($facture['montant_paye'], 2, ',', ' '); ?> DA</strong></h5>
                            <?php if (($facture['montant_ttc'] - $facture['montant_paye']) > 0.01): ?>
                                <h5 class="text-danger">Restant à Payer: <strong><?php echo number_format($facture['montant_ttc'] - $facture['montant_paye'], 2, ',', ' '); ?> DA</strong></h5>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
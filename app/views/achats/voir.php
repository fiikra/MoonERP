<?php
// /app/views/achats/voir.php
$commande = $data['commande'];
$lignes = $data['lignes'];
$receptions = $data['receptions'];
$factures = $data['factures'];
$avoirs = $data['avoirs'];
?>


<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><span class="material-icons me-2" style="vertical-align:bottom;">visibility</span><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Consultez les détails de la commande, son historique et les documents associés.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/achats" class="btn btn-secondary no-print"><i class="material-icons me-1">arrow_back</i> Retour</a>

            <a href="/achats/imprimer/<?= $commande['id']; ?>" target="_blank" class="btn btn-dark no-print">
                <i class="material-icons me-1">print</i> Imprimer le Bon
            </a>

            <?php if ($commande['statut'] == 'Brouillon'): ?>
                <a href="/achats/annuler/<?= $commande['id']; ?>" class="btn btn-warning no-print" onclick="return confirm('Voulez-vous vraiment annuler ce brouillon ?');"><i class="material-icons me-1">cancel</i> Annuler</a>
                <a href="/achats/valider/<?= $commande['id']; ?>" class="btn btn-info no-print"><i class="material-icons me-1">check</i> Valider la Commande</a>

            <?php endif; ?>

            <?php if ($commande['statut'] == 'Annulé'): ?>
                <a href="/achats/supprimer/<?= $commande['id']; ?>" class="btn btn-danger no-print" onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce brouillon ?');"><i class="material-icons me-1">delete_forever</i> Supprimer</a>
            <?php endif; ?>

            <?php if ($commande['statut'] == 'Validé' || $commande['statut'] == 'Reçu Partiellement'): ?>
                <a href="/achats/recevoir/<?= $commande['id']; ?>" class="btn btn-success no-print"><i class="material-icons me-1">inventory</i> Recevoir la Marchandise</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h4><i class="material-icons me-2">business</i> Fournisseur</h4>
                </div>
                <div class="card-body">
                    <p class="mb-0"><strong>Nom :</strong> <a href="/tiers/voir/<?= $commande['fournisseur_id'] ?>"><?= htmlspecialchars($commande['fournisseur_nom']); ?></a></p>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h4><i class="material-icons me-2">receipt_long</i> Détails Financiers</h4>
                </div>
                <div class="card-body">
                    <p><strong>Numéro :</strong> <?= htmlspecialchars($commande['numero_commande']); ?></p>

                    <?php if (!empty($commande['devis_id'])): ?>
                        <p class="mb-2">
                            <span class="material-icons me-1" style="vertical-align: sub; font-size: 1em;">link</span>
                            Basée sur le <a href="/achats/voir_devis/<?= $commande['devis_id']; ?>">Devis #<?= $commande['devis_id']; ?></a>
                        </p>
                    <?php endif; ?>

                    <p><strong>Date :</strong> <?= date('d/m/Y', strtotime($commande['date_commande'])); ?></p>
                    <p><strong>Statut :</strong>
                        <?php
                        $badgeClass = 'bg-secondary';
                        if ($commande['statut'] == 'Reçu') $badgeClass = 'bg-success';
                        if ($commande['statut'] == 'Reçu Partiellement') $badgeClass = 'bg-info text-dark';
                        if ($commande['statut'] == 'Validé') $badgeClass = 'bg-primary';
                        if ($commande['statut'] == 'Brouillon') $badgeClass = 'bg-light text-dark border';
                        if ($commande['statut'] == 'Annulé') $badgeClass = 'bg-danger';
                        ?>
                        <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($commande['statut']); ?></span>
                    </p>
                    <hr>
                    <div class="d-flex justify-content-between"><span>Total HT :</span><span><?= number_format($commande['montant_ht'], 2, ',', ' '); ?> DA</span></div>
                    <div class="d-flex justify-content-between"><span>TVA :</span><span><?= number_format($commande['montant_tva'], 2, ',', ' '); ?> DA</span></div>
                    <div class="d-flex justify-content-between"><span>Timbre :</span><span><?= number_format($commande['montant_timbre'], 2, ',', ' '); ?> DA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between h4 mt-2 mb-0"><span>TOTAL TTC :</span><strong class="text-primary"><?= number_format($commande['montant_ttc'], 2, ',', ' '); ?> DA</strong></div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4><i class="material-icons me-2">inventory_2</i> Articles Commandés</h4>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Désignation</th>
                                <th class="text-end">P.U. Achat HT</th>
                                <th class="text-center">Qté Commandée</th>
                                <th class="text-center">Qté Reçue</th>
                                <th class="text-center">Qté Restante</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes as $ligne): ?>
                                <tr>
                                    <td><?= htmlspecialchars($ligne['designation']); ?></td>
                                    <td class="text-end"><?= number_format($ligne['prix_achat_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                                    <td class="text-center"><?= $ligne['quantite_commandee']; ?></td>
                                    <td class="text-center bg-success bg-opacity-25"><?= $ligne['quantite_recue']; ?></td>
                                    <td class="text-center fw-bold fs-5"><?= $ligne['quantite_commandee'] - $ligne['quantite_recue']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if (!empty($avoirs)): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h4><i class="material-icons me-2">replay_circle_filled</i> Avoirs Fournisseurs Associés</h4>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Un ou plusieurs avoirs ont été émis pour des factures liées à cette commande.</p>
                        <ul class="list-group">
                            <?php foreach ($avoirs as $avoir): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Avoir N°<?= htmlspecialchars($avoir['numero_avoir']); ?></strong>
                                        <small class="d-block text-muted">Date: <?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></small>
                                    </div>
                                    <div>
                                        <strong class="me-3"><?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</strong>
                                        <a href="/avoirsfournisseurs/voir/<?= $avoir['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            Voir les détails
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>


<div class="card mt-4">
      <?php if ($commande['statut'] == 'Validé' || $commande['statut'] =='Reçu' || $commande['statut'] == 'Reçu Partiellement'): ?>
    <div class="card-header"><h4><i class="material-icons me-2">description</i> Factures Fournisseur Associées</h4></div>
    <?php endif; ?>
    <div class="card-body">

        <?php if (!empty($factures)): ?>
            <h5 class="mb-3">Facture Enregistrée</h5>
            <table class="table table-sm table-hover">
                <thead><tr><th>Numéro Facture</th><th>Date</th><th class="text-end">Montant TTC</th><th>Statut</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($factures as $facture): ?>
                    <tr>
                        <td>
                            <a href="/facturesfournisseurs/voir/<?= $facture['id'] ?>"><?= htmlspecialchars($facture['numero_facture']); ?></a>
                            <?php if (isset($facture['avoirs_total']) && $facture['avoirs_total'] > 0): ?>
                                <span class="badge bg-info text-dark ms-2">Avoir Émis</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($facture['date_facture'])); ?></td>
                        <td class="text-end"><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</td>
                        <td><span class="badge bg-warning text-dark"><?= htmlspecialchars($facture['statut']); ?></span></td>
                        <td>
                            <a href="/facturesfournisseurs/voir_pdf/<?= $facture['id']; ?>" target="_blank" class="btn btn-sm btn-outline-danger" title="Voir le PDF"><i class="material-icons" style="font-size: 1.2em;">picture_as_pdf</i></a>
                            <?php if ($facture['montant_ttc'] > ($facture['avoirs_total'] ?? 0)): ?>
                                <a href="/avoirsfournisseurs/creer/<?= $facture['id']; ?>" class="btn btn-sm btn-outline-warning" title="Créer un avoir"><i class="material-icons" style="font-size: 1.2em;">replay</i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            
             <?php if ($commande['statut'] == 'Validé' || $commande['statut'] == 'Reçu Partiellement' || $commande['statut'] == 'Reçu'): ?>
                
            <h5 class="mb-3">Ajouter une nouvelle facture</h5>
            <form action="/facturesfournisseurs/enregistrer/<?= $commande['id']; ?>" method="post" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="date_facture" class="form-label">Date de la Facture <span class="text-danger">*</span></label>
                        <input type="date" id="date_facture" name="date_facture" class="form-control" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3"><label for="montant_ht" class="form-label">Montant HT <span class="text-danger">*</span></label><input type="number" step="0.01" id="montant_ht" name="montant_ht" class="form-control" value="<?= $commande['montant_ht']; ?>" required></div>
                    <div class="col-md-4 mb-3"><label for="montant_tva" class="form-label">Montant TVA <span class="text-danger">*</span></label><input type="number" step="0.01" id="montant_tva" name="montant_tva" class="form-control" value="<?= $commande['montant_tva']; ?>" required></div>
                    <div class="col-md-4 mb-3"><label for="montant_ttc" class="form-label">Montant TTC <span class="text-danger">*</span></label><input type="number" step="0.01" id="montant_ttc" name="montant_ttc" class="form-control" value="<?= $commande['montant_ttc']; ?>" required></div>
                </div>
                <div class="mb-3"><label for="date_echeance" class="form-label">Date d'Échéance du Paiement</label><input type="date" id="date_echeance" name="date_echeance" class="form-control"></div>
                <div class="mb-3"><label for="facture_pdf" class="form-label">Fichier PDF de la facture <span class="text-danger">*</span></label><input type="file" id="facture_pdf" name="facture_pdf" class="form-control" accept=".pdf" required></div>
                <div class="text-end"><button type="submit" class="btn btn-primary"><i class="material-icons me-1">upload_file</i> Enregistrer la Facture</button></div>
            </form>
            <?php endif; ?>
                
            <?php endif; ?>
        

    </div>
</div>
            

            <?php if (!empty($receptions)): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h4><i class="material-icons me-2">history</i> Historique des Réceptions</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date de Réception</th>
                                    <th>Référence Livraison</th>
                                    <th>Reçu par</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($receptions as $reception): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($reception['date_reception'])); ?></td>
                                        <td><?= htmlspecialchars($reception['reference_livraison']); ?></td>
                                        <td><?= htmlspecialchars($reception['utilisateur_nom']); ?></td>
                                        <td><?= htmlspecialchars($reception['notes']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
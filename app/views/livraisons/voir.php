<?php
$bl = $data['bl'];
$lignes = $data['lignes'];
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-box-seam"></i> <?php echo $data['titre']; ?></h2>
        <a href="/livraisons" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour au tableau de bord</a>
          <a href="/livraisons/imprimerBL/<?= $data['bl']['id']; ?>" class="btn btn-primary" target="_blank">
                <i class="bi bi-printer"></i> Imprimer le BL
            </a>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h4><i class="bi bi-info-circle-fill"></i> Récapitulatif</h4></div>
                <div class="card-body">
                    <p><strong>Statut :</strong> 
                        <?php
                            $status_class = 'bg-secondary';
                            if ($bl['statut'] == 'En préparation') {
                                $status_class = 'bg-warning';
                                $status='En préparation';
                            }
                            if ($bl['statut'] == 'Prêt à livrer') {
                                $status_class = 'bg-danger';
                                $status='Prêt à livrer';
                            } $status_class = 'bg-info text-dark';
                            if ($bl['livreur_nom']!= null) {
                                $status_class = 'bg-primary';
                                $status='en cours de livraison';
                            }
                            if ($bl['statut'] == 'Livré') {
                                $status_class = 'bg-success';
                                $status='Livré';
                            }
                            
                            if ($bl['statut'] == 'Annulé') {
                                $status_class = 'bg-danger';
                                $status='Annulé';
                            }
                        ?>
                        <span class="badge fs-6 <?= $status_class ?>"><?= htmlspecialchars($status) ?></span>
                    </p>
                    <p><strong>Date de création :</strong> <?= date('d/m/Y H:i', strtotime($bl['date_livraison'])) ?></p>
                    <p><strong>Livreur :</strong> <?= htmlspecialchars($bl['livreur_nom']) ?></p>
                    <p><strong>Préparé par :</strong> <?= htmlspecialchars($bl['magasinier_nom']) ?></p>
                    <?php if (Auth::can('livraisons_gerer') && $bl['statut'] == 'Prêt à livrer' && $bl['livreur_id'] == null ):?>
                        <p class="text-warning"><strong>Attention :</strong> il faut assigner un  liverer.</p>
                     <a href="/livraisons/assigner/<?= $facture['id']; ?>" class="btn btn-success btn-lg w-100"><i class="bi bi-alert-circle-fill"></i> Assigner</a>
                     <?php endif; ?>
                     <?php if (Auth::can('livraisons_gerer') && $bl['statut'] == 'En préparation'&& $bl['livreur_id'] == null ):?>
                        <p class="text-warning"><strong>Attention :</strong> Pret à livrer a domicile .</p>
                     <a href="/livraisons/preparer/<?= $facture['id']; ?>" class="btn btn-danger btn-lg w-100"><i class="bi bi-alert-circle-fill"></i> Preparer</a>
                     <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h4><i class="bi bi-person-fill"></i> Client et Facture</h4></div>
                <div class="card-body">
                    <p><strong>Client :</strong> <?= htmlspecialchars($bl['client_nom']) ?></p>
                    <p><strong>Adresse de livraison :</strong> <?= nl2br(htmlspecialchars($bl['adresse_livraison'])) ?></p>
                      <p><strong>Coût de la livraison :</strong> <span class="badge bg-dark fs-6"><?= number_format($data['bl']['cout_livraison'], 2, ',', ' '); ?> DA</span></p>
            
                    <p><strong>Facture associée :</strong> 
                        <a href="/factures/voir/<?= $bl['facture_id'] ?>"><?= htmlspecialchars($bl['numero_facture']) ?></a>
                    </p>
                </div>
            </div>

            <?php if (Auth::can('livraisons_gerer') && ($bl['statut'] == 'En préparation' || $bl['statut'] == 'En cours de livraison' || $bl['statut'] == 'Prêt à livrer')): ?> <div class="card border-warning">
                <div class="card-header bg-warning text-dark"><h4><i class="bi bi-exclamation-triangle-fill"></i> Actions Requises</h4></div>
                <div class="card-body text-center d-grid gap-2">
                    <form action="/livraisons/marquerCommeLivre/<?= $bl['id'] ?>" method="post" onsubmit="return confirm('Confirmez-vous que cette livraison a été effectuée ?');">
                        <button type="submit" class="btn btn-success btn-lg w-100"><i class="bi bi-check-circle-fill"></i> Marquer comme "Livré"</button>
                    </form>
                    <form action="/livraisons/annuler/<?= $bl['id'] ?>" method="post" onsubmit="return confirm('ATTENTION : Annuler cette livraison remettra les articles en stock. Êtes-vous sûr ?');">
                        <button type="submit" class="btn btn-danger btn-lg w-100"><i class="bi bi-x-circle-fill"></i> Annuler la Livraison</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h4><i class="bi bi-list-check"></i> Articles à Livrer</h4></div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th class="text-end">Quantité Livrée</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td><?= htmlspecialchars($ligne['designation']) ?></td>
                                <td class="text-end"><strong><?= $ligne['quantite_livree'] ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header">
            <h2 class="mb-0"><i class="bi bi-truck"></i> <?php echo $data['titre']; ?></h2>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs" id="livraisonsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="attente-tab" data-bs-toggle="tab" data-bs-target="#attente" type="button" role="tab">
                        En Attente <span class="badge bg-warning text-dark"><?= count($data['bons_en_attente']) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="termine-tab" data-bs-toggle="tab" data-bs-target="#termine" type="button" role="tab">
                        Historique
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="livraisonsTabContent">
                <div class="tab-pane fade show active" id="attente" role="tabpanel">
                    <div class="table-responsive mt-3">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>N° BL</th>
                                    <th>Client</th>
                                    <th>Livreur</th>
                                    <th>Statut BL</th>
                                    <th>Statut Paiement</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data['bons_en_attente'])): ?>
                                    <tr><td colspan="6" class="text-center py-4">Aucune livraison en attente.</td></tr>
                                <?php else: ?>
                                    <?php foreach($data['bons_en_attente'] as $bl): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($bl['numero_bl']) ?></strong></td>
                                        <td><?= htmlspecialchars($bl['client_nom']) ?></td>
                                        <td><?= htmlspecialchars($bl['livreur_nom'] ?? 'Non assigné') ?></td>
                                        <td><span class="badge bg-info <?= $status_class ?>">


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
                                            <?= htmlspecialchars($status) ?>
                                        
                                        
                                        
                                        </span></td>
                                        <td>
                                            <?php
                                                $paymentBadge = $bl['statut_paiement'] == 'Payé' ? 'bg-success' : 'bg-danger';
                                            ?>
                                            <span class="badge <?= $paymentBadge ?>"><?= htmlspecialchars($bl['statut_paiement']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="/livraisons/voir/<?= $bl['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Voir</a>
                                            </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="termine" role="tabpanel">
                     <div class="table-responsive mt-3">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr><th>N° BL</th><th>Client</th><th>Livreur</th><th>Statut BL</th><th>Statut Paiement</th><th class="text-end">Actions</th></tr>
                            </thead>
                           <tbody>
                                <?php foreach($data['bons_termines'] as $bl): ?>
                                    <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


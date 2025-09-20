<?php 
$livreur = $data['livreur']; 
$livraisons = $data['livraisons'];

// Calcul des indicateurs
$total_valeur_livree = 0;
$nombre_livraisons = count($livraisons);
foreach($livraisons as $bl) {
    $total_valeur_livree += $bl['valeur_facture'];
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-person-vcard"></i> <?php echo $data['titre']; ?></h2>
        <a href="/livreurs" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h4><i class="bi bi-person-badge"></i> Informations</h4></div>
                <div class="card-body">
                    <p><strong>Téléphone :</strong> <?php echo htmlspecialchars($livreur['telephone'] ?? 'Non renseigné'); ?></p>
                    <p><strong>Statut :</strong> 
                        <?php if ($livreur['est_actif']): ?>
                            <span class="badge bg-success">Actif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactif</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h4><i class="bi bi-graph-up"></i> Indicateurs (Période Filtrée)</h4></div>
                <div class="card-body">
                    <div class="d-flex justify-content-around text-center">
                        <div>
                            <h5><i class="bi bi-box-seam-fill text-primary"></i> Livraisons</h5>
                            <p class="fs-4 fw-bold mb-0"><?php echo $nombre_livraisons; ?></p>
                        </div>
                        <div>
                            <h5><i class="bi bi-cash-stack text-success"></i> Valeur Livrée</h5>
                            <p class="fs-4 fw-bold mb-0"><?php echo number_format($total_valeur_livree, 2, ',', ' '); ?> DA</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-clock-history"></i> Historique des Livraisons</h4>
                </div>
                <div class="card-body">
                    <form method="get" action="/livreurs/voir/<?php echo $livreur['id']; ?>" class="row g-3 align-items-center bg-light p-3 rounded mb-3">
                        <div class="col-auto">
                            <label for="date_debut" class="form-label">Du:</label>
                            <input type="date" name="date_debut" id="date_debut" class="form-control" value="<?php echo $data['date_debut']; ?>">
                        </div>
                        <div class="col-auto">
                            <label for="date_fin" class="form-label">Au:</label>
                            <input type="date" name="date_fin" id="date_fin" class="form-control" value="<?php echo $data['date_fin']; ?>">
                        </div>
                        <div class="col-auto align-self-end">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill"></i> Filtrer</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="livraisonsTable" class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>N° BL</th>
                                    <th>Client</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th class="text-end">Valeur</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($livraisons as $bl): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($bl['numero_bl']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($bl['client_nom']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($bl['date_livraison'])); ?></td>
                                    <td>
                                         <?php
                                            $status_class = 'bg-secondary';
                                            if ($bl['statut'] == 'En préparation' || $bl['statut'] == 'En cours de livraison') $status_class = 'bg-info text-dark';
                                            if ($bl['statut'] == 'Livré') $status_class = 'bg-success';
                                            if ($bl['statut'] == 'Annulé') $status_class = 'bg-danger';
                                        ?>
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars($bl['statut']) ?></span>
                                    </td>
                                    <td class="text-end"><?php echo number_format($bl['valeur_facture'], 2, ',', ' '); ?> DA</td>
                                    <td class="text-center">
                                        <a href="/livraisons/voir/<?php echo $bl['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails du BL">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#livraisonsTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 2, "desc" ]], // Trier par date par défaut
        "responsive": true
    });
});
</script>


<?php // /app/views/livraisons/historique.php ?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header">
            <h2><i class="bi bi-clock-history"></i> <?= htmlspecialchars($data['titre']); ?></h2>
        </div>

        <div class="card-body border-bottom">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="searchFilter" class="form-label">Rechercher</label>
                    <input type="text" id="searchFilter" class="form-control" placeholder="N° BL, N° Facture, Client...">
                </div>
                <div class="col-md-3">
                    <label for="livreurFilter" class="form-label">Livreur</label>
                    <select id="livreurFilter" class="form-select">
                        <option value="">Tous les livreurs</option>
                        <?php foreach($data['livreurs'] as $livreur): ?>
                            <option value="<?= htmlspecialchars($livreur['nom_complet']); ?>"><?= htmlspecialchars($livreur['nom_complet']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="statusFilter" class="form-label">Statut</label>
                    <select id="statusFilter" class="form-select">
                        <option value="">Tous</option>
                        <option value="En préparation">En préparation</option>
                        <option value="Prêt à livrer">Prêt à livrer</option>
                        <option value="En transit">En transit</option>
                        <option value="Livré">Livré</option>
                        <option value="Annulé">Annulé</option>
                    </select>
                </div>
                <div class="col-md-4">
                     <label class="form-label">Filtrer par date</label>
                     <div class="input-group">
                        <input type="date" id="startDate" class="form-control">
                        <input type="date" id="endDate" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="historiqueTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>N° BL</th>
                            <th>Facture</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Livreur</th>
                            <th>Statut</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['bons_livraison'] as $bl): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($bl['numero_bl']); ?></strong></td>
                            <td><a href="/factures/voir/<?= $bl['facture_id']; ?>"><?= htmlspecialchars($bl['numero_facture']); ?></a></td>
                            <td><?= htmlspecialchars($bl['client_nom']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($bl['date_livraison'])); ?></td>
                            <td><?= htmlspecialchars($bl['livreur_nom']); ?></td>
                            <td>
                                <?php $badgeClass = 'bg-secondary';
                                if ($bl['statut'] == 'Livré') $badgeClass = 'bg-success';
                                if ($bl['statut'] == 'Annulé') $badgeClass = 'bg-danger';
                                if (in_array($bl['statut'], ['En transit', 'Prêt à livrer'])) $badgeClass = 'bg-info text-dark';
                                if ($bl['statut'] == 'En préparation') $badgeClass = 'bg-warning text-dark'; ?>
                                <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($bl['statut']); ?></span>
                            </td>
                            <td class="text-center">
                                <a href="/livraisons/voir/<?= $bl['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir le détail"><i class="bi bi-eye-fill"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>
<script>
$(document).ready(function() {
    var table = $('#historiqueTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 3, "desc" ]],
        "responsive": true,
        "dom": 'lrtip'
    });

    // Application des filtres
    $('#searchFilter').on('keyup', function(){ table.search(this.value).draw(); });
    $('#livreurFilter').on('change', function(){ table.column(4).search(this.value).draw(); });
    $('#statusFilter').on('change', function(){ table.column(5).search(this.value).draw(); });

    // Filtre par date
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        let min = $('#startDate').val(), max = $('#endDate').val(), dateStr = data[3].split(' ')[0];
        if (!dateStr) return true;
        let date = new Date(dateStr.split('/').reverse().join('-'));
        return (min === "" || new Date(min) <= date) && (max === "" || new Date(max) >= date);
    });
    $('#startDate, #endDate').on('change', function() { table.draw(); });
});
</script>
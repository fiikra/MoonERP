<?php // /app/views/achats/index.php ?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h2 class="mb-2 mb-md-0"><span class="material-icons me-2" style="vertical-align:bottom;">shopping_cart</span> <?= htmlspecialchars($data['titre']); ?></h2>
            <a href="/achats/creer" class="btn btn-primary"><span class="material-icons me-1">add_circle</span> Nouvelle Commande</a>
        </div>

        <div class="card-body border-bottom">
            <h5 class="card-title mb-3"><span class="material-icons me-1" style="vertical-align:bottom;">filter_alt</span> Filtres</h5>
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="searchFilter" class="form-label">Rechercher</label>
                    <input type="text" id="searchFilter" class="form-control" placeholder="N° Commande, Fournisseur...">
                </div>
                <div class="col-md-3">
                    <label for="statusFilter" class="form-label">Statut de la Commande</label>
                    <select id="statusFilter" class="form-select">
                        <option value="">Tous</option>
                        <option value="Brouillon">Brouillon</option>
                        <option value="Validé">Validé</option>
                        <option value="Reçu Partiellement">Reçu Partiellement</option>
                        <option value="Reçu">Reçu</option>
                        <option value="Annulé">Annulé</option>
                    </select>
                </div>
                <div class="col-md-4">
                     <label class="form-label">Filtrer par date</label>
                     <div class="input-group">
                        <input type="date" id="startDate" class="form-control" title="Date de début">
                        <input type="date" id="endDate" class="form-control" title="Date de fin">
                    </div>
                </div>
                <div class="col-md-1">
                    <button id="resetFilters" class="btn btn-secondary w-100" title="Réinitialiser les filtres">Reset</button>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="commandesTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>N° Commande</th>
                            <th>Fournisseur</th>
                            <th>Date</th>
                            <th class="text-end">Montant HT</th>
                            <th class="text-center">Statut</th>
                            <th class="text-center no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['commandes'] as $cmd): ?>
                        <tr>
                            <td><strong><a href="/achats/voir/<?= $cmd['id']; ?>"><?= htmlspecialchars($cmd['numero_commande']); ?></a></strong></td>
                            <td><a href="/tiers/voir/<?= $cmd['fournisseur_id']; ?>"><?= htmlspecialchars($cmd['fournisseur_nom']); ?></a></td>
                            <td><?= date('d/m/Y', strtotime($cmd['date_commande'])); ?></td>
                            <td class="text-end fw-bold"><?= number_format($cmd['montant_ht'], 2, ',', ' '); ?> DA</td>
                            <td class="text-center">
                                <?php 
                                    $badgeClass = 'bg-secondary';
                                    if ($cmd['statut'] == 'Reçu') $badgeClass = 'bg-success';
                                    if ($cmd['statut'] == 'Reçu Partiellement') $badgeClass = 'bg-info text-dark';
                                    if ($cmd['statut'] == 'Validé') $badgeClass = 'bg-primary';
                                    if ($cmd['statut'] == 'Brouillon') $badgeClass = 'bg-light text-dark border';
                                    if ($cmd['statut'] == 'Annulé') $badgeClass = 'bg-danger';
                                ?>
                                <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($cmd['statut']); ?></span>
                            </td>
                            <td class="text-center">
                                <a href="/achats/voir/<?= $cmd['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir"><span class="material-icons">visibility</span></a>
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
<script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.bootstrap5.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.html5.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.print.js"></script>

<script>
$(document).ready(function() {
    
    // Filtre par date
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        let min = $('#startDate').val(), max = $('#endDate').val(), dateStr = data[2]; // Index 2 pour la colonne Date
        if (!dateStr) return false;
        let date = new Date(dateStr.split('/').reverse().join('-'));
        return (min === "" || new Date(min) <= date) && (max === "" || new Date(max) >= date);
    });

    var table = $('#commandesTable').DataTable({
        language: { url: "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        order: [[ 2, "desc" ]], // Trier par date par défaut
        responsive: true,
        dom: "<'row'<'col-sm-12 col-md-6 mb-2'l><'col-sm-12 col-md-6 mb-2'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                title: 'Liste des Commandes Fournisseurs - <?= date("d-m-Y"); ?>',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                title: 'Liste des Commandes Fournisseurs - <?= date("d-m-Y"); ?>',
                orientation: 'landscape',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer"></i> Imprimer',
                className: 'btn btn-info btn-sm',
                title: 'Liste des Commandes Fournisseurs',
                exportOptions: { columns: ':not(.no-export)' }
            }
        ]
    });

    // Événements pour les filtres
    $('#searchFilter').on('keyup', function() { table.search(this.value).draw(); });
    $('#statusFilter').on('change', function() {
        let searchTerm = this.value ? '^' + this.value + '$' : '';
        table.column(4).search(searchTerm, true, false).draw(); // Index 4 pour la colonne Statut
    });
    $('#startDate, #endDate').on('change', function() { table.draw(); });
    $('#resetFilters').on('click', function() {
        $('#searchFilter, #startDate, #endDate').val('');
        $('#statusFilter').val('');
        table.column(4).search('');
        table.search('').draw();
    });
});
</script>
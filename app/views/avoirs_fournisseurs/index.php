<?php // /app/views/avoirs_fournisseurs/index.php ?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h2 class="mb-2 mb-md-0"><i class="material-icons me-2">replay_circle_filled</i> <?= htmlspecialchars($data['titre']); ?></h2>
            </div>

        <div class="card-body border-bottom">
            <h5 class="card-title mb-3"><span class="material-icons me-1" style="vertical-align:bottom;">filter_alt</span> Filtres</h5>
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="searchFilter" class="form-label">Rechercher</label>
                    <input type="text" id="searchFilter" class="form-control" placeholder="N° Avoir, Fournisseur, N° Facture...">
                </div>
                <div class="col-md-5">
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
                <table id="avoirsTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>N° Avoir</th>
                            <th>Fournisseur</th>
                            <th>Date Avoir</th>
                            <th>Facture Originale</th>
                            <th class="text-end">Montant TTC</th>
                            <th class="text-center no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['avoirs'] as $avoir): ?>
                        <tr>
                            <td><strong><a href="/avoirsfournisseurs/voir/<?= $avoir['id']; ?>"><?= htmlspecialchars($avoir['numero_avoir']); ?></a></strong></td>
                            <td><a href="/tiers/voir/<?= $avoir['fournisseur_id']; ?>"><?= htmlspecialchars($avoir['fournisseur_nom']); ?></a></td>
                            <td><?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></td>
                            <td><a href="/facturesfournisseurs/voir/<?= $avoir['facture_id']; ?>"><?= htmlspecialchars($avoir['facture_numero']); ?></a></td>
                            <td class="text-end fw-bold text-danger">- <?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</td>
                            <td class="text-center">
                                <a href="/avoirsfournisseurs/voir/<?= $avoir['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails"><span class="material-icons">visibility</span></a>
                                <a href="/avoirsfournisseurs/imprimer/<?= $avoir['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Imprimer" target="_blank"><span class="material-icons">print</span></a>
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
        let min = $('#startDate').val(), max = $('#endDate').val(), dateStr = data[2]; // Index 2 pour la colonne Date Avoir
        if (!dateStr) return false;
        let date = new Date(dateStr.split('/').reverse().join('-'));
        return (min === "" || new Date(min) <= date) && (max === "" || new Date(max) >= date);
    });

    var table = $('#avoirsTable').DataTable({
        language: { url: "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        order: [[ 2, "desc" ]], // Trier par date d'avoir par défaut
        responsive: true,
        dom: "<'row'<'col-sm-12 col-md-6 mb-2'l><'col-sm-12 col-md-6 mb-2'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                title: 'Liste des Avoirs Fournisseurs - <?= date("d-m-Y"); ?>',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                title: 'Liste des Avoirs Fournisseurs - <?= date("d-m-Y"); ?>',
                orientation: 'landscape',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer"></i> Imprimer',
                className: 'btn btn-info btn-sm',
                title: 'Liste des Avoirs Fournisseurs',
                exportOptions: { columns: ':not(.no-export)' }
            }
        ]
    });

    // Événements pour les filtres
    $('#searchFilter').on('keyup', function() { table.search(this.value).draw(); });
    $('#startDate, #endDate').on('change', function() { table.draw(); });
    $('#resetFilters').on('click', function() {
        $('#searchFilter, #startDate, #endDate').val('');
        table.search('').draw();
    });
});
</script>
<?php
// /app/views/factures_fournisseurs/index.php
?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h2 class="mb-2 mb-md-0"><span class="material-icons me-2" style="vertical-align:bottom;">receipt_long</span> <?= htmlspecialchars($data['titre']); ?></h2>
            </div>

        <div class="card-body border-bottom">
            <h5 class="card-title mb-3"><span class="material-icons me-1" style="vertical-align:bottom;">filter_alt</span> Filtres</h5>
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="searchFilter" class="form-label">Rechercher</label>
                    <input type="text" id="searchFilter" class="form-control" placeholder="N° Facture, Fournisseur, N° Cde...">
                </div>
                <div class="col-md-3">
                    <label for="statusFilter" class="form-label">Statut</label>
                    <select id="statusFilter" class="form-select">
                        <option value="">Tous</option>
                        <option value="Non Vérifiée">Non Vérifiée</option>
                        <option value="Vérifiée">Vérifiée</option>
                        <option value="En Anomalie">En Anomalie</option>
                        <option value="Payée">Payée</option>
                    </select>
                </div>
                <div class="col-md-4">
                     <label class="form-label">Filtrer par date de facture</label>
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
                <table id="facturesFournisseursTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>N° Facture</th>
                            <th>Fournisseur</th>
                            <th>N° Commande</th>
                            <th>Date Facture</th>
                            <th class="text-end">Montant TTC</th>
                            <th class="text-center">Statut</th>
                            <th class="text-center">Liens</th>
                            <th class="text-center no-export">Actions</th>
                        </tr>
                    </thead>
                   <tbody>
    <?php foreach($data['factures'] as $facture): ?>
    <tr data-liens="<?= !empty($facture['avoir_id']) ? 'has-avoir' : '' ?>">
        <td><strong><a href="/facturesfournisseurs/voir/<?= $facture['id']; ?>"><?= htmlspecialchars($facture['numero_facture']); ?></a></strong></td>
        <td><a href="/tiers/voir/<?= $facture['fournisseur_id']; ?>"><?= htmlspecialchars($facture['fournisseur_nom']); ?></a></td>
        <td><a href="/achats/voir/<?= $facture['commande_id']; ?>"><?= htmlspecialchars($facture['numero_commande']); ?></a></td>
        <td><?= date('d/m/Y', strtotime($facture['date_facture'])); ?></td>
        <td class="text-end fw-bold"><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</td>
        <td class="text-center">
            <?php 
                $badgeClass = 'bg-secondary';
                if ($facture['statut'] == 'Vérifiée') $badgeClass = 'bg-success';
                if ($facture['statut'] == 'Non Vérifiée') $badgeClass = 'bg-warning text-dark';
                if ($facture['statut'] == 'En Anomalie') $badgeClass = 'bg-danger';
                if ($facture['statut'] == 'Payée') $badgeClass = 'bg-primary';
                if ($facture['statut'] == 'Payée Partiellement') $badgeClass = 'bg-info text-dark';
            ?>
            <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($facture['statut']); ?></span>
        </td>
        <td class="text-center">
             <?php if (isset($facture['avoirs_total']) && $facture['avoirs_total'] > 0): ?>
                <a href="/avoirsfournisseurs/voir/<?= $facture['avoir_id']; ?>" title="Voir l'avoir"><span class="badge bg-info text-dark">Avoir Émis</span></a>
            <?php else: ?>
                <span class="d-none">Aucun</span>
            <?php endif; ?>
        </td>
        <td class="text-center">
            <a href="/facturesfournisseurs/voir/<?= $facture['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails"><span class="material-icons">visibility</span></a>
            
            <?php if (($facture['statut'] == 'Vérifiée' || $facture['statut'] == 'Payée Partiellement') && $facture['montant_paye'] < $facture['montant_ttc']): ?>
                <a href="/paiementsfournisseurs/creer/<?= $facture['id']; ?>" class="btn btn-sm btn-success" title="Enregistrer un paiement">
                    <i class="material-icons">payment</i>
                </a>
            <?php endif; ?>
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
        let min = $('#startDate').val(), max = $('#endDate').val(), dateStr = data[3]; // Index 3 pour la colonne Date Facture
        if (!dateStr) return false;
        let date = new Date(dateStr.split('/').reverse().join('-'));
        return (min === "" || new Date(min) <= date) && (max === "" || new Date(max) >= date);
    });

    var table = $('#facturesFournisseursTable').DataTable({
        language: { url: "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        order: [[ 3, "desc" ]], // Trier par date par défaut
        responsive: true,
        dom: "<'row'<'col-sm-12 col-md-6 mb-2'l><'col-sm-12 col-md-6 mb-2'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                title: 'Liste des Factures Fournisseurs - <?= date("d-m-Y"); ?>',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                title: 'Liste des Factures Fournisseurs - <?= date("d-m-Y"); ?>',
                orientation: 'landscape',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer"></i> Imprimer',
                className: 'btn btn-info btn-sm',
                title: 'Liste des Factures Fournisseurs',
                exportOptions: { columns: ':not(.no-export)' }
            }
        ]
    });

    // Événements pour les filtres
    $('#searchFilter').on('keyup', function() { table.search(this.value).draw(); });
    $('#statusFilter').on('change', function() {
        let searchTerm = this.value ? '^' + this.value + '$' : '';
        table.column(5).search(searchTerm, true, false).draw(); // Index 5 pour la colonne Statut
    });
    $('#startDate, #endDate').on('change', function() { table.draw(); });
    $('#resetFilters').on('click', function() {
        $('#searchFilter, #startDate, #endDate, #statusFilter').val('');
        table.column(5).search('');
        table.search('').draw();
    });
});
</script>
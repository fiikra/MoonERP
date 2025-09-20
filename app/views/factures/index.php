<?php
// /app/views/factures/index.php
?>


<?php
// /app/views/factures/index.php (or tickets.php)
?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h2 class="mb-2 mb-md-0"><span class="material-icons me-2" style="vertical-align:bottom;">receipt_long</span> <?php echo $data['titre']; ?></h2>
            <?php if($data['titre'] == 'Liste des Factures'): ?>
                <a href="/factures/creer" class="btn btn-primary"><span class="material-icons me-1">add_circle</span> Créer une facture</a>
            <?php else: ?>
                <a href="/pos" class="btn btn-primary"><span class="material-icons me-1">point_of_sale</span> Nouvelle Vente POS</a>
            <?php endif; ?>
        </div>

        <div class="card-body border-bottom">
            <h5 class="card-title mb-3"><span class="material-icons me-1" style="vertical-align:bottom;">filter_alt</span> Filtres</h5>
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="searchFilter" class="form-label">Rechercher</label>
                    <input type="text" id="searchFilter" class="form-control" placeholder="Numéro, client...">
                </div>
                <div class="col-md-2">
                    <label for="statusFilter" class="form-label">Statut Paiement</label>
                    <select id="statusFilter" class="form-select">
                        <option value="">Tous</option>
                        <option value="Payé">Payé</option>
                        <option value="Partiellement payé">Partiellement payé</option>
                        <option value="En attente">En attente</option>
                        <option value="Annulé">Annulé</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="lienFilter" class="form-label">Liens</label>
                    <select id="lienFilter" class="form-select">
                        <option value="">Tous</option>
                        <option value="avec-livraison">Avec Livraison</option>
                        <option value="avec-avoir">Avec Avoir</option>
                        <option value="avec-livraison-et-avoir">Avec Livraison ET Avoir</option>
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
                <table id="facturesTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>Numéro</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Montant TTC</th>
                            <th>Statut</th>
                            <th class="text-center">Liens</th>
                            <th class="text-center no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['factures'] as $facture): ?>
                        <?php
                            $lienData = '';
                            if (!empty($facture['bl_id'])) { $lienData .= ' has-livraison'; }
                            if (!empty($facture['avoir_id'])) { $lienData .= ' has-avoir'; }
                        ?>
                        <tr data-liens="<?php echo trim($lienData); ?>">
                            <td><strong><?php echo htmlspecialchars($facture['numero_facture']); ?></strong></td>
                            <td>
                                <?php if ($facture['client_id']): ?>
                                    <a href="/tiers/voir/<?php echo $facture['client_id']; ?>"><?php echo htmlspecialchars($facture['nom_raison_sociale']); ?></a>
                                <?php else: ?>
                                    <?php echo 'Vente au comptoir'; ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($facture['date_facturation'])); ?></td>
                            <td><?php echo number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</td>
                            <td>
                                <?php $badgeClass = 'bg-warning text-dark'; if ($facture['statut_paiement'] == 'Payé') $badgeClass = 'bg-success'; if ($facture['statut_paiement'] == 'Annulé') $badgeClass = 'bg-danger'; if ($facture['statut_paiement'] == 'Partiellement payé') $badgeClass = 'bg-info text-dark'; ?>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($facture['statut_paiement']); ?></span>
                            </td>
                            <td class="text-center">
                                <span class="d-none">
                                    <?php
                                        $exportText = [];
                                        if (!empty($facture['bl_id'])) { $exportText[] = 'Livraison'; }
                                        if (!empty($facture['avoir_id'])) { $exportText[] = 'Avoir'; }
                                        echo implode(' + ', $exportText);
                                    ?>
                                </span>
                                <?php if (!empty($facture['bl_id'])): ?>
                                    <a href="/livraisons/voir/<?php echo $facture['bl_id']; ?>" class="text-primary" title="Voir le Bon de Livraison"><span class="material-icons">local_shipping</span></a>
                                <?php endif; ?>
                                <?php if (!empty($facture['avoir_id'])): ?>
                                    <a href="/avoirs/voir/<?php echo $facture['avoir_id']; ?>" class="text-warning" title="Voir l'Avoir"><span class="material-icons">assignment_return</span></a>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="/factures/voir/<?php echo $facture['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir"><span class="material-icons">visibility</span></a>
                                <a href="/factures/imprimer/<?php echo $facture['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Imprimer" target="_blank"><span class="material-icons">print</span></a>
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
    
    // --- FILTRES PERSONNALISÉS ---
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        let min = $('#startDate').val(), max = $('#endDate').val(), dateStr = data[2];
        if (!dateStr) return false;
        let date = new Date(dateStr.split('/').reverse().join('-'));
        return (min === "" || new Date(min) <= date) && (max === "" || new Date(max) >= date);
    });
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        let filter = $('#lienFilter').val();
        if (filter === '') return true;
        let rowNode = settings.aoData[dataIndex].nTr;
        let liens = $(rowNode).data('liens') || '';
        if (filter === 'avec-livraison-et-avoir') return liens.includes('has-livraison') && liens.includes('has-avoir');
        if (filter === 'avec-livraison') return liens.includes('has-livraison');
        if (filter === 'avec-avoir') return liens.includes('has-avoir');
        return false;
    });

    // --- INITIALISATION DE DATATABLES ---
    var table = $('#facturesTable').DataTable({
        language: { url: "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        order: [[ 2, "desc" ]],
        responsive: true,
        // CORRECTION FINALE: Utilisation d'un 'dom' standard qui inclut les boutons ('B').
        // DataTables placera automatiquement les boutons dans un conteneur stylisé par Bootstrap.
        // 'l' = sélecteur de longueur, 'B' = boutons, 'f' = champ de recherche, 't' = table, 'i' = info, 'p' = pagination.
        dom: "<'row'<'col-sm-12 col-md-6 mb-2'l><'col-sm-12 col-md-6 mb-2'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                title: 'Liste des Factures - <?php echo date("d-m-Y"); ?>',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                title: 'Liste des Factures - <?php echo date("d-m-Y"); ?>',
                orientation: 'landscape',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer"></i> Imprimer',
                className: 'btn btn-info btn-sm',
                title: 'Liste des Factures',
                exportOptions: { columns: ':not(.no-export)' }
            }
        ]
    });

    // --- GESTION DES ÉVÉNEMENTS DES FILTRES ---
    $('#searchFilter').on('keyup', function() { table.search(this.value).draw(); });
    $('#statusFilter').on('change', function() { let searchTerm = this.value ? '^' + this.value + '$' : ''; table.column(4).search(searchTerm, true, false).draw(); });
    $('#lienFilter, #startDate, #endDate').on('change', function() { table.draw(); });
    $('#resetFilters').on('click', function() {
        $('#searchFilter, #startDate, #endDate').val('');
        $('#statusFilter, #lienFilter').val('');
        table.column(4).search('');
        table.search('').draw();
    });
});
</script>
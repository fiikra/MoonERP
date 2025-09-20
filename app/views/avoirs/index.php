<?php // /app/views/avoirs/index.php ?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><span class="material-icons me-2">assignment_return</span> <?= htmlspecialchars($data['titre']); ?></h2>
            </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="avoirsTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>N° Avoir</th>
                            <th>Facture d'Origine</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th class="text-end">Montant TTC</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['avoirs'] as $avoir): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($avoir['numero_avoir']); ?></strong></td>
                            <td><a href="/factures/voir/<?= $avoir['facture_originale_id']; ?>"><?= htmlspecialchars($avoir['num_fact_orig']); ?></a></td>
                            <td><?= htmlspecialchars($avoir['client_nom']); ?></td>
                            <td><?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></td>
                            <td class="text-end"><?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</td>
                            <td class="text-center">
                                <a href="/avoirs/voir/<?= $avoir['id']; ?>" class="btn btn-sm btn-primary">Voir Détails</a>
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
    $('#avoirsTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 3, "desc" ]],
        "responsive": true
    });
});
</script>
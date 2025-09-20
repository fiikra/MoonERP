<?php 
$tiers = $data['tiers'];
$operations = $data['operations'];
?>
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0"><i class="bi bi-clock-history"></i> <?php echo $data['titre']; ?></h2>
        <a href="/tiers/voir/<?= $tiers['id'] ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour aux détails</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Relevé de Compte</h4>
        </div>
        <div class="card-body">
            <table id="operationsTable" class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Type d'Opération</th>
                        <th>Document</th>
                        <th class="text-end">Débit</th>
                        <th class="text-end">Crédit</th>
                        <th class="text-end">Solde</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($operations as $op): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($op['date'])) ?></td>
                        <td><?= htmlspecialchars($op['type']) ?></td>
                        <td><?= htmlspecialchars($op['document']) ?></td>
                        <td class="text-end text-danger"><?= $op['debit'] > 0 ? number_format($op['debit'], 2, ',', ' ') . ' DA' : '—' ?></td>
                        <td class="text-end text-success"><?= $op['credit'] > 0 ? number_format($op['credit'], 2, ',', ' ') . ' DA' : '—' ?></td>
                        <td class="text-end fw-bold"><?= number_format($op['solde'], 2, ',', ' ') ?> DA</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="5" class="text-end fw-bold fs-5">Solde Final</td>
                        <td class="text-end fw-bold fs-5"><?= isset($op) ? number_format($op['solde'], 2, ',', ' ') : '0,00' ?> DA</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#operationsTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 0, "asc" ]], // Trier par date
        "pageLength": 25
    });
});
</script>

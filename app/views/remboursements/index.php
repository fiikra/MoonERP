<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header">
            <h2 class="mb-0"><i class="bi bi-cash-stack"></i> <?php echo $data['titre']; ?></h2>
        </div>
        <div class="card-body">
            <table id="remboursementsTable" class="table table-striped table-hover" style="width:100%">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Montant</th>
                        <th>Méthode</th>
                        <th>Avoir Lié</th>
                        <th>Facture Originale</th>
                        <th>Effectué par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data['remboursements'] as $r): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($r['date_remboursement'])) ?></td>
                        <td><a href="/tiers/voir/<?= $r['client_id'] ?>"><?= htmlspecialchars($r['client_nom']) ?></a></td>
                        <td><strong class="text-danger"><?= number_format($r['montant'], 2, ',', ' ') ?> DA</strong></td>
                        <td><?= htmlspecialchars($r['methode_remboursement']) ?></td>
                        <td><a href="/avoirs/voir/<?= $r['avoir_id'] ?>"><?= htmlspecialchars($r['numero_avoir']) ?></a></td>
                        <td><?= htmlspecialchars($r['numero_facture_originale']) ?></td>
                        <td><?= htmlspecialchars($r['utilisateur_nom']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#remboursementsTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 0, "desc" ]]
    });
});
</script>


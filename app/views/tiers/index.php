<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><i class="bi bi-people-fill"></i> <?php echo $data['titre']; ?></h2>
            <a href="/tiers/creer" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Créer un Tiers</a>
        </div>
        <div class="card-body">
            <div class="btn-group mb-3" role="group">
                <button type="button" class="btn btn-outline-secondary filter-btn active" data-type="">Voir Tout</button>
                <button type="button" class="btn btn-outline-secondary filter-btn" data-type="Client">Clients</button>
                <button type="button" class="btn btn-outline-secondary filter-btn" data-type="Fournisseur">Fournisseurs</button>
            </div>

            <table id="tiersTable" class="table table-striped table-hover" style="width:100%">
                <thead class="table-dark">
                    <tr>
                        <th>Nom / Raison Sociale</th>
                        <th>Type</th>
                        <th>Téléphone</th>
                        <th>Solde Crédit</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data['tiers'] as $t): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($t['nom_raison_sociale']); ?></strong></td>
                        <td>
                            <?php $badgeClass = $t['type'] == 'Client' ? 'bg-success' : 'bg-warning text-dark'; ?>
                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $t['type']; ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($t['telephone'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($t['type'] == 'Client' || 'Fournisseur' && $t['solde_credit'] > 0): ?>
                                <strong class="text-danger"><?php echo number_format($t['solde_credit'], 2, ',', ' '); ?> DA</strong>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="/tiers/voir/<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails"><i class="bi bi-eye"></i></a>
                            <a href="/tiers/modifier/<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-warning" title="Modifier"><i class="bi bi-pencil-fill"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const table = $('#tiersTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 0, "asc" ]]
    });

    $('.filter-btn').on('click', function() {
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        // On filtre la 2ème colonne (index 1) qui contient le type
        table.column(1).search($(this).data('type')).draw();
    });
});
</script>


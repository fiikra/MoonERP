<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><i class="bi bi-people-fill"></i> <?php echo $data['titre']; ?></h2>
            <a href="/livreurs/creer" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Ajouter un Livreur</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="livreursTable" class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Nom Complet</th>
                            <th>Téléphone</th>
                            <th>Statut</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data['livreurs'] as $livreur): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($livreur['nom_complet']); ?></strong></td>
                            <td><?php echo htmlspecialchars($livreur['telephone'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($livreur['est_actif']): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="/livreurs/voir/<?php echo $livreur['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails et l'historique"><i class="bi bi-eye"></i></a>
                                <a href="/livreurs/modifier/<?php echo $livreur['id']; ?>" class="btn btn-sm btn-outline-warning" title="Modifier"><i class="bi bi-pencil-fill"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#livreursTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 0, "asc" ]] // Trier par nom par défaut
    });
});
</script>


<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><?= htmlspecialchars($data['titre']); ?></h2>
        <a href="/emplacements/creer" class="btn btn-primary">
            <i class="material-icons me-1">add</i> Créer un Emplacement
        </a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-items-center mb-0">
                <thead>
                    <tr>
                        <th>Nom de l'emplacement</th>
                        <th>Adresse</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th> </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['emplacements'] as $emp): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($emp['nom']); ?></strong></td>
                        <td><?= htmlspecialchars($emp['adresse']); ?></td>
                        <td>
                            <span class="badge bg-<?= $emp['est_actif'] ? 'success' : 'secondary'; ?>">
                                <?= $emp['est_actif'] ? 'Actif' : 'Inactif'; ?>
                            </span>
                        </td>
                        <td class="text-end"> <a href="/emplacements/voir/<?= $emp['id']; ?>" class="btn btn-sm btn-info">Détails</a>
                            <a href="/emplacements/modifier/<?= $emp['id']; ?>" class="btn btn-sm btn-warning">Modifier</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
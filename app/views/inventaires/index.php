<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-clipboard-check"></i> Gestion des Inventaires</h2>
        <a href="/inventaires/creer" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouvel Inventaire
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Emplacement</th>
                            <th>Statut</th>
                            <th>Responsable</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['inventaires'])): ?>
                            <tr><td colspan="7" class="text-center">Aucun inventaire trouvé.</td></tr>
                        <?php else: ?>
                            <?php foreach ($data['inventaires'] as $inv): ?>
                                <tr>
                                    <td>#<?= $inv['id'] ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($inv['date_creation'])) ?></td>
                                    <td><?= htmlspecialchars($inv['type']) ?></td>
                                    <td><?= htmlspecialchars($inv['emplacement']) ?></td>
                                    <td>
                                        <span class="badge status-<?= strtolower($inv['statut']) ?>">
                                            <?= htmlspecialchars($inv['statut']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($inv['utilisateur_nom']) ?></td>
                                    <td class="text-end">
                                        <?php if ($inv['statut'] == 'En cours'): ?>
                                            <a href="/inventaires/compter/<?= $inv['id'] ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-play-circle"></i> Continuer
                                            </a>
                                        <?php else: ?>
                                            <a href="/inventaires/voir/<?= $inv['id'] ?>" class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i> Consulter
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.badge { font-size: 0.9rem; padding: 0.4em 0.7em; }
.status-brouillon, .status-en-cours { background-color: #ffc107; color: #000; }
.status-validé { background-color: #28a745; color: #fff; }
.status-annulé { background-color: #dc3545; color: #fff; }
</style>

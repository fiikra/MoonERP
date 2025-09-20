<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-tags"></i> Gestion des Catégories</h2>
        <a href="/categories/creer" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouvelle Catégorie
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nom de la catégorie</th>
                            <th>Code</th>
                            <th>Couleur</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['categories'])): ?>
                            <tr>
                                <td colspan="5" class="text-center">Aucune catégorie trouvée.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($data['categories'] as $category): ?>
                                <tr>
                                    <td><?= $category['id'] ?></td>
                                    <td>
                                        <span class="badge" style="background-color:<?= htmlspecialchars($category['couleur']) ?>; font-size: 0.9rem; color: white;">
                                            <?= htmlspecialchars($category['nom']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="font-monospace text-muted"><?= htmlspecialchars($category['code']) ?></span>
                                    </td>
                                    <td>
                                        <span class="color-preview" style="background-color:<?= htmlspecialchars($category['couleur']) ?>"></span>
                                        <?= htmlspecialchars($category['couleur']) ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="/categories/modifier/<?= $category['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i> Modifier
                                        </a>
                                        <a href="/categories/supprimer/<?= $category['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')">
                                            <i class="bi bi-trash"></i> Supprimer
                                        </a>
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
    .color-preview {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-right: 5px;
        vertical-align: middle;
    }
</style>

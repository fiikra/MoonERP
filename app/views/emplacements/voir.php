<?php 
$emplacement = $data['emplacement'];
$articles_en_stock = $data['articles_en_stock'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-0"><?= htmlspecialchars($emplacement['nom']); ?></h2>
            <p class="text-muted"><?= htmlspecialchars($emplacement['adresse']); ?></p>
        </div>
        <a href="/emplacements" class="btn btn-secondary">Retour à la liste</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Articles actuellement dans cet emplacement</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-items-center mb-0">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Désignation</th>
                        <th class="text-end">Quantité en Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($articles_en_stock)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Aucun article en stock dans cet emplacement.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($articles_en_stock as $article): ?>
                        <tr>
                            <td><?= htmlspecialchars($article['reference']); ?></td>
                            <td>
                                <a href="/articles/voir/<?= $article['id']; ?>">
                                    <?= htmlspecialchars($article['designation']); ?>
                                </a>
                            </td>
                            <td class="text-end fw-bold fs-5"><?= $article['quantite']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
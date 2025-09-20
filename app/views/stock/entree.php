<?php 
// /app/views/stock/entree.php

$article = $data['article'];
$errors = $data['errors'] ?? [];
$post_data = $data['post_data'] ?? [];
?>

<h2><?= $data['titre']; ?> pour : <?= htmlspecialchars($article['designation']); ?></h2>
<p>
    Stock actuel total : <strong><?= $article['stock_actuel']; ?></strong>
</p>

<form action="/stock/entree/<?= $article['id']; ?>" method="post" style="max-width: 500px;" class="card p-3">
    
    <?php if (get_param('gestion_multi_stock') == '1'): ?>
    <div class="mb-3">
        <label for="emplacement_id" class="form-label">Emplacement de Destination*</label>
        <select id="emplacement_id" name="emplacement_id" class="form-select <?= isset($errors['emplacement']) ? 'is-invalid' : ''; ?>" required>
            <option value="">-- Sélectionner un emplacement --</option>
            <?php foreach($data['emplacements'] as $emp): ?>
            <option value="<?= $emp['id']; ?>" <?= ($post_data['emplacement_id'] ?? '') == $emp['id'] ? 'selected' : ''; ?>>
                <?= htmlspecialchars($emp['nom']); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if(isset($errors['emplacement'])): ?><div class="invalid-feedback"><?= $errors['emplacement']; ?></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label for="quantite" class="form-label">Quantité à ajouter*</label>
        <input type="number" id="quantite" name="quantite" class="form-control" value="<?= htmlspecialchars($post_data['quantite'] ?? ''); ?>" min="1" required>
    </div>

    <div class="mb-3">
        <label for="notes" class="form-label">Référence Document (BL, Facture, etc.)*</label>
        <input type="text" id="notes" name="notes" class="form-control <?= isset($errors['notes']) ? 'is-invalid' : ''; ?>" value="<?= htmlspecialchars($post_data['notes'] ?? ''); ?>" required>
        <?php if(isset($errors['notes'])): ?><div class="invalid-feedback"><?= $errors['notes']; ?></div><?php endif; ?>
    </div>

    <div class="text-end">
        <a href="/articles/voir/<?= $article['id']; ?>" class="btn btn-secondary">Annuler</a>
        <button type="submit" class="btn btn-primary">Enregistrer l'Entrée</button>
    </div>
</form>
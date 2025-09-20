<?php $emplacement = $data['emplacement']; ?>
<div class="container-fluid py-4">
    <h2><?= htmlspecialchars($data['titre']); ?></h2>
    <div class="card">
        <div class="card-body">
            <form action="/emplacements/modifier/<?= $emplacement['id']; ?>" method="post">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom de l'emplacement*</label>
                    <input type="text" id="nom" name="nom" class="form-control" value="<?= htmlspecialchars($emplacement['nom']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse / Description</label>
                    <textarea id="adresse" name="adresse" class="form-control" rows="3"><?= htmlspecialchars($emplacement['adresse']); ?></textarea>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="est_actif" name="est_actif" value="1" <?= $emplacement['est_actif'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="est_actif">Emplacement Actif</label>
                </div>
                <div class="text-end">
                    <a href="/emplacements" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>
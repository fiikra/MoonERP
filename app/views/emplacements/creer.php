<div class="container-fluid py-4">
    <h2><?= htmlspecialchars($data['titre']); ?></h2>
    <div class="card">
        <div class="card-body">
            <form action="/emplacements/creer" method="post">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom de l'emplacement*</label>
                    <input type="text" id="nom" name="nom" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse / Description</label>
                    <textarea id="adresse" name="adresse" class="form-control" rows="3"></textarea>
                </div>
                <div class="text-end">
                    <a href="/emplacements" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
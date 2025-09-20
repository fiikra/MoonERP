<?php $livreur = $data['livreur']; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h2><i class="bi bi-pencil-square"></i> <?php echo $data['titre']; ?></h2>
                </div>
                <div class="card-body">
                    <form action="/livreurs/modifier/<?php echo $livreur['id']; ?>" method="post">
                        <div class="mb-3">
                            <label for="nom_complet" class="form-label">Nom Complet *</label>
                            <input type="text" id="nom_complet" name="nom_complet" class="form-control" value="<?php echo htmlspecialchars($livreur['nom_complet']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="telephone" class="form-label">Téléphone</label>
                            <input type="text" id="telephone" name="telephone" class="form-control" value="<?php echo htmlspecialchars($livreur['telephone']); ?>">
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="est_actif" name="est_actif" value="1" <?php echo $livreur['est_actif'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="est_actif">Livreur Actif</label>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="/livreurs" class="btn btn-secondary">Annuler</a>
                            <button type="submit" class="btn btn-primary">Enregistrer les Modifications</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

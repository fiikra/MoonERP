<?php
$avoir = $data['avoir'];
$client = $data['client'];
$credit_disponible = $data['credit_disponible'];
?>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h2><?php echo $data['titre']; ?></h2></div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <p class="mb-1"><strong>Client:</strong> <?= htmlspecialchars($client['nom_raison_sociale']) ?></p>
                        <p class="mb-0"><strong>Crédit disponible à rembourser:</strong> <strong class="fs-5 text-success"><?= number_format($credit_disponible, 2, ',', ' ') ?> DA</strong></p>
                    </div>

                    <form action="/remboursements/enregistrer/<?= $avoir['id'] ?>" method="post">
                        <div class="mb-3">
                            <label for="montant" class="form-label">Montant à rembourser *</label>
                            <input type="number" name="montant" class="form-control" value="<?= $credit_disponible ?>" max="<?= $credit_disponible ?>" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="methode_remboursement" class="form-label">Méthode de remboursement</label>
                            <select name="methode_remboursement" class="form-select">
                                <option value="Especes">Espèces</option>
                                <option value="Virement">Virement</option>
                            </select>
                        </div>
                         <div class="mb-3">
                            <label for="reference" class="form-label">Référence (si virement)</label>
                            <input type="text" name="reference" class="form-control">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">Confirmer le Remboursement</button>
                            <a href="/avoirs/voir/<?= $avoir['id'] ?>" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

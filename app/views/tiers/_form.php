<?php
// /app/views/tiers/_form.php
// Ce fichier est un partiel, il ne s'affiche jamais seul.
$tiers = $data['tiers'] ?? []; // Gère le cas où $tiers n'existe pas (création)
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0">Informations Principales</h5></div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="nom_raison_sociale" class="form-label">Nom / Raison Sociale <span class="text-danger">*</span></label>
                    <input type="text" id="nom_raison_sociale" name="nom_raison_sociale" class="form-control" 
                           value="<?= htmlspecialchars($tiers['nom_raison_sociale'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="type" class="form-label">Type de tiers <span class="text-danger">*</span></label>
                    <select id="type" name="type" class="form-select" required>
                        <option value="Client" <?= (isset($tiers['type']) && $tiers['type'] == 'Client') ? 'selected' : '' ?>>Client</option>
                        <option value="Fournisseur" <?= (isset($tiers['type']) && $tiers['type'] == 'Fournisseur') ? 'selected' : '' ?>>Fournisseur</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea id="adresse" name="adresse" class="form-control" rows="3"><?= htmlspecialchars($tiers['adresse'] ?? '') ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" class="form-control" value="<?= htmlspecialchars($tiers['telephone'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($tiers['email'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="mb-0">Informations Fiscales</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nif" class="form-label">NIF</label>
                        <input type="text" id="nif" name="nif" class="form-control" value="<?= htmlspecialchars($tiers['nif'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="rc" class="form-label">RC</label>
                        <input type="text" id="rc" name="rc" class="form-control" value="<?= htmlspecialchars($tiers['rc'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="nis" class="form-label">NIS</label>
                        <input type="text" id="nis" name="nis" class="form-control" value="<?= htmlspecialchars($tiers['nis'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="art" class="form-label">ART</label>
                        <input type="text" id="art" name="art" class="form-control" value="<?= htmlspecialchars($tiers['art'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Conditions Commerciales</h5></div>
            <div class="card-body">
                <div id="fournisseur-fields" class="mb-3">
                    <label for="conditions_paiement" class="form-label">Conditions de Paiement</label>
                    <input type="text" id="conditions_paiement" name="conditions_paiement" class="form-control" 
                           placeholder="Ex: 30 jours nets"
                           value="<?= htmlspecialchars($tiers['conditions_paiement'] ?? '') ?>">
                </div>

                <div id="client-fields">
                    <div class="mb-3">
                        <label for="groupe_remise" class="form-label">Groupe de Remise</label>
                        <input type="text" id="groupe_remise" name="groupe_remise" class="form-control" value="<?= htmlspecialchars($tiers['groupe_remise'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="points_fidelite" class="form-label">Points de Fidélité</label>
                        <input type="number" id="points_fidelite" name="points_fidelite" class="form-control" value="<?= htmlspecialchars($tiers['points_fidelite'] ?? '0') ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
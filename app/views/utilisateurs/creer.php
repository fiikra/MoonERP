<h2><?php echo $data['titre']; ?></h2>
<form action="<?php echo BASE_URL; ?>/utilisateurs/creer" method="post">
    <div class="form-group"><label>Nom Complet *</label><input type="text" name="nom_complet" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
    <div class="form-group"><label>Mot de passe *</label><input type="password" name="mot_de_passe" required></div>
    <div class="form-group">
        <label>Rôle *</label>
        <select name="role_id" required>
            <?php foreach ($data['roles'] as $role): ?>
                <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['nom_role']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="est_actif" value="1" id="est_actif" checked>
    <label class="form-check-label" for="est_actif">
        Utilisateur Actif
    </label>
</div>

<?php if (get_param('gestion_multi_stock') == '1'): ?>
<fieldset class="mt-4">
    <legend>Emplacements de Stock Autorisés</legend>
    <p class="text-muted">Cochez les emplacements que ce nouvel utilisateur sera autorisé à gérer.</p>
    
    <?php if (!empty($data['tous_les_emplacements'])): ?>
        <?php foreach ($data['tous_les_emplacements'] as $emp): ?>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="emplacements[]" value="<?= $emp['id']; ?>" id="emp_<?= $emp['id']; ?>">
            <label class="form-check-label" for="emp_<?= $emp['id']; ?>">
                <?= htmlspecialchars($emp['nom']); ?>
            </label>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="text-muted">Aucun emplacement de stock n'a été créé.</p>
    <?php endif; ?>
</fieldset>
<?php endif; ?>

<div class="text-end mt-4">
    <a href="/utilisateurs" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-primary">Créer l'Utilisateur</button>
</div>
</form>
<style>.form-group{max-width:500px; margin-bottom:1rem;} label{display:block;margin-bottom:5px;} input,select{width:100%;padding:8px;}</style>
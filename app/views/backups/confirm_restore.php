<h2><i class="bi bi-exclamation-triangle-fill text-danger"></i> Confirmer la Restauration</h2>

<div class="alert alert-danger">
    <h3>ACTION IRRÉVERSIBLE</h3>
    <p>Vous êtes sur le point de restaurer la sauvegarde : <strong><?php echo htmlspecialchars($data['backup_file']); ?></strong>.</p>
    <p>Cette action va **ÉCRASER ET REMPLACER** la base de données et les fichiers actuels avec le contenu de cette sauvegarde. Toutes les données créées après la date de cette sauvegarde seront **DÉFINITIVEMENT PERDUES**.</p>
</div>

<div class="module-section">
    <p>Pour confirmer que vous comprenez les risques, veuillez taper la phrase exacte <strong class="text-danger">EFFACER MES DONNEES</strong> dans le champ ci-dessous.</p>
    <form action="<?php url('backups/lancerRestauration'); ?>" method="POST">
        <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($data['backup_file']); ?>">
        <input type="hidden" name="is_local" value="<?php echo $data['is_local'] ? 'true' : 'false'; ?>">
        <div class="form-group">
            <input type="text" id="confirmation_text" class="form-control" autocomplete="off">
        </div>
        <button type="submit" id="restore_button" class="btn btn-danger btn-lg mt-3" disabled>
            <i class="bi bi-arrow-counterclockwise"></i> Lancer la Restauration
        </button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmationInput = document.getElementById('confirmation_text');
    const restoreButton = document.getElementById('restore_button');
    const requiredText = 'EFFACER MES DONNEES';

    confirmationInput.addEventListener('keyup', function() {
        if (confirmationInput.value === requiredText) {
            restoreButton.disabled = false;
        } else {
            restoreButton.disabled = true;
        }
    });
});
</script>
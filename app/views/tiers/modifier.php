<?php
// /app/views/tiers/modifier.php
$tiers = $data['tiers'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="bi bi-pencil-square me-2"></i><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Mettez à jour les informations de "<?= htmlspecialchars($tiers['nom_raison_sociale']) ?>".</p>
        </div>
    </div>

    <form action="/tiers/modifier/<?= $tiers['id'] ?>" method="post">
        <?php require_once '../htdocs/app/views/tiers/_form.php'; ?>

        <div class="mt-4 text-end">
            <a href="/tiers/voir/<?= $tiers['id'] ?>" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle-fill me-1"></i> Enregistrer les Modifications</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('type');
    const clientFields = document.getElementById('client-fields');
    const fournisseurFields = document.getElementById('fournisseur-fields');

    function toggleFields() {
        if (typeSelect.value === 'Client') {
            clientFields.style.display = 'block';
            fournisseurFields.style.display = 'none';
        } else { // Fournisseur
            clientFields.style.display = 'none';
            fournisseurFields.style.display = 'block';
        }
    }

    // Appeler au chargement de la page
    toggleFields();

    // Écouter les changements
    typeSelect.addEventListener('change', toggleFields);
});
</script>
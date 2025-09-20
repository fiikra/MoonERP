<?php $inventaire = $data['inventaire']; ?>
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-pencil-square"></i> <?= htmlspecialchars($data['titre']) ?></h2>
        <form action="/inventaires/valider/<?= $inventaire['details']['id'] ?>" method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir valider cet inventaire ? Les stocks seront ajustés de manière définitive.')">
            <button type="submit" class="btn btn-success btn-lg">
                <i class="bi bi-check-circle-fill"></i> Valider l'inventaire
            </button>
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Article</th>
                            <th class="text-center">Qté Théorique</th>
                            <th style="width: 150px;">Qté Physique</th>
                            <th class="text-center">Écart</th>
                            <th>Observation</th>
                            <th style="width: 120px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventaire['lignes'] as $ligne): ?>
                            <tr id="ligne-<?= $ligne['id'] ?>">
                                <td><?= htmlspecialchars($ligne['designation']) ?></td>
                                <td class="text-center"><?= $ligne['quantite_theorique'] ?></td>
                                <td>
                                    <input type="number" class="form-control quantite-physique" data-ligne-id="<?= $ligne['id'] ?>" value="<?= $ligne['quantite_physique'] ?>">
                                </td>
                                <td class="text-center ecart">
                                    <?php 
                                        if (is_null($ligne['quantite_physique'])) echo '-';
                                        else echo $ligne['ecart'];
                                    ?>
                                </td>
                                <td>
                                    <input type="text" class="form-control observation" data-ligne-id="<?= $ligne['id'] ?>" value="<?= htmlspecialchars($ligne['observation']) ?>" placeholder="Ex: Cassé, périmé...">
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-primary save-btn" data-ligne-id="<?= $ligne['id'] ?>">
                                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                        <i class="bi bi-save"></i> Enregistrer
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('.quantite-physique, .observation');
    const saveButtons = document.querySelectorAll('.save-btn');

    // Function to calculate and display the gap
    function updateEcart(ligneId) {
        const row = document.getElementById('ligne-' + ligneId);
        const qteTheorique = parseInt(row.cells[1].textContent);
        const qtePhysiqueInput = row.querySelector('.quantite-physique');
        const qtePhysique = qtePhysiqueInput.value === '' ? null : parseInt(qtePhysiqueInput.value);
        const ecartCell = row.querySelector('.ecart');

        if (qtePhysique !== null) {
            const ecart = qtePhysique - qteTheorique;
            ecartCell.textContent = ecart;
            ecartCell.style.color = ecart > 0 ? 'green' : (ecart < 0 ? 'red' : 'inherit');
            ecartCell.style.fontWeight = ecart !== 0 ? 'bold' : 'normal';
        } else {
            ecartCell.textContent = '-';
            ecartCell.style.color = 'inherit';
            ecartCell.style.fontWeight = 'normal';
        }
    }

    // Function to save a line via AJAX
    async function saveLigne(ligneId) {
        const row = document.getElementById('ligne-' + ligneId);
        const button = row.querySelector('.save-btn');
        const spinner = button.querySelector('.spinner-border');
        const icon = button.querySelector('i');

        const data = {
            ligne_id: ligneId,
            quantite: row.querySelector('.quantite-physique').value,
            observation: row.querySelector('.observation').value
        };

        // Show spinner
        spinner.classList.remove('d-none');
        icon.classList.add('d-none');
        button.disabled = true;

        try {
            const response = await fetch('/inventaires/sauvegarderLigne', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            
            if (result.success) {
                row.classList.add('table-success');
                setTimeout(() => row.classList.remove('table-success'), 2000);
            } else {
                alert('Erreur: ' + result.message);
            }
        } catch (error) {
            alert('Erreur de connexion.');
        } finally {
            // Hide spinner
            spinner.classList.add('d-none');
            icon.classList.remove('d-none');
            button.disabled = false;
        }
    }

    // Add event listeners
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            updateEcart(this.dataset.ligneId);
        });
        // Save on Enter key press
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveLigne(this.dataset.ligneId);
            }
        });
    });

    saveButtons.forEach(button => {
        button.addEventListener('click', function() {
            saveLigne(this.dataset.ligneId);
        });
    });
});
</script>

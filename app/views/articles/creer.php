<?php

// /app/views/articles/creer.php

// Define variables for repopulating form on validation error
$reference = $data['reference'] ?? '';
$designation = $data['designation'] ?? '';
$code_barre = $data['code_barre'] ?? '';
$marque = $data['marque'] ?? '';
$categorie_id = $data['categorie_id'] ?? null;
$fournisseur_id = $data['fournisseur_id'] ?? null;
$description = $data['description'] ?? '';
$prix_achat_ht = $data['prix_achat_ht'] ?? '';
$prix_vente_ht = $data['prix_vente_ht'] ?? '';
$prix_promo_ht = $data['prix_promo_ht'] ?? '';
$tva_taux = $data['tva_taux'] ?? get_param('taux_tva_defaut');
$est_taxable = $data['est_taxable'] ?? 1;
$stock_alerte = $data['stock_alerte'] ?? get_param('stock_alerte_defaut');
$stock_maximum = $data['stock_maximum'] ?? '';
$lieu_stockage = $data['lieu_stockage'] ?? '';
$est_stocke = $data['est_stocke'] ?? 1;
$suivi_lot_serie = $data['suivi_lot_serie'] ?? 0;
$est_perissable = $data['est_perissable'] ?? 0;
$notes = $data['notes'] ?? '';

$categories = $data['categories'] ?? [];
$fournisseurs = $data['fournisseurs'] ?? [];
?>

<div class="article-form-container">
    <h2 class="form-title"><?php echo htmlspecialchars($data['titre']); ?></h2>
    
    <form action="/articles/creer" method="post" class="article-form" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="form-column">
                <fieldset class="form-section">
                    <legend class="section-title">Informations de base</legend>
                    
                    <div class="form-group">
                        <label class="form-label">Référence*</label>
                        <div class="radio-group">
                            <label><input type="radio" name="reference_mode" value="auto" checked> Automatique</label>
                            <label><input type="radio" name="reference_mode" value="manual"> Manuelle</label>
                        </div>
                        <input type="text" id="reference" name="reference" class="form-input" disabled>
                        <?php if(isset($errors['reference'])): ?><p class="error-message"><?= $errors['reference'] ?></p><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Code-barres</label>
                         <div class="radio-group">
                            <label><input type="radio" name="code_barre_mode" value="manual" checked> Manuel</label>
                            <label><input type="radio" name="code_barre_mode" value="auto"> Automatique (Interne)</label>
                        </div>
                        <input type="text" id="code_barre" name="code_barre" class="form-input" placeholder="Scanner ou saisir le code-barres">
                    </div>

                    <div class="form-group">
                        <label for="designation" class="form-label">Nom de l’article*</label>
                        <input type="text" id="designation" name="designation" required class="form-input">
                        <?php if(isset($errors['designation'])): ?><p class="error-message"><?= $errors['designation'] ?></p><?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="categorie_id" class="form-label">Catégorie* (pour réf. auto)</label>
                        <select id="categorie_id" name="categorie_id" class="form-select">
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nom']) ?> (<?= htmlspecialchars($cat['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                         <?php if(isset($errors['categorie_id'])): ?><p class="error-message"><?= $errors['categorie_id'] ?></p><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="marque" class="form-label">Marque</label>
                        <input type="text" id="marque" name="marque" class="form-input">
                    </div>

                    <div class="form-group">
                        <label for="fournisseur_id" class="form-label">Fournisseur principal</label>
                        <select id="fournisseur_id" name="fournisseur_id" class="form-select">
                            <option value="">-- Aucun --</option>
                            <?php foreach ($fournisseurs as $fournisseur): ?>
                                <option value="<?= $fournisseur['id'] ?>"><?= htmlspecialchars($fournisseur['nom_raison_sociale']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </fieldset>
            </div>
            
            <div class="form-column">
                 <fieldset class="form-section">
                    <legend class="section-title">Informations commerciales</legend>
                    <div class="form-group">
                        <label for="prix_achat_ht" class="form-label">Prix d'Achat (HT)*</label>
                        <input type="number" step="0.01" id="prix_achat_ht" name="prix_achat_ht" required class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="prix_vente_ht" class="form-label">Prix de Vente (HT)*</label>
                        <input type="number" step="0.01" id="prix_vente_ht" name="prix_vente_ht" required class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="prix_promo_ht" class="form-label">Prix Promo (HT)</label>
                        <input type="number" step="0.01" id="prix_promo_ht" name="prix_promo_ht" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="tva_taux" class="form-label">Taux de TVA</label>
                        <input type="number" step="0.01" id="tva_taux" name="tva_taux" class="form-input" placeholder="Ex: 19 pour 19%">
                    </div>
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="est_taxable" name="est_taxable" value="1" checked class="form-checkbox">
                        <label for="est_taxable" class="checkbox-label">Applicable à la taxe</label>
                    </div>
                </fieldset>
            </div>
            
            <div class="form-column">
                <fieldset class="form-section">
                    <legend class="section-title">Informations de stock</legend>
                    <div class="form-group">
                        <label for="stock_alerte" class="form-label">Stock minimum (alerte)</label>
                        <input type="number" id="stock_alerte" name="stock_alerte" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="stock_maximum" class="form-label">Stock maximum</label>
                        <input type="number" id="stock_maximum" name="stock_maximum" class="form-input">
                    </div>
                   <div class="form-group">
    <label for="lieu_stockage" class="form-label">Emplacement de Stock Principal</label>
    <select id="lieu_stockage" name="lieu_stockage" class="form-select">
        <option value="">-- Non spécifié --</option>
        <?php foreach ($data['emplacements'] as $emp): ?>
            <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['nom']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="est_stocke" name="est_stocke" value="1" checked class="form-checkbox">
                        <label for="est_stocke" class="checkbox-label">Gérer le stock</label>
                    </div>
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="suivi_lot_serie" name="suivi_lot_serie" value="1" class="form-checkbox">
                        <label for="suivi_lot_serie" class="checkbox-label">Suivi Lot/Série</label>
                    </div>
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="est_perissable" name="est_perissable" value="1" class="form-checkbox">
                        <label for="est_perissable" class="checkbox-label">Périssable</label>
                    </div>
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="est_bloque_a_la_vente" name="est_bloque_a_la_vente" value="1" class="form-checkbox">
                        <label for="est_bloque_a_la_vente" class="checkbox-label text-danger">Bloquer à la vente</label>
                    </div>
                    </fieldset>
            </div>
        </div>

        <fieldset class="form-section">
             <legend class="section-title">Description, Média et Notes</legend>
             <div class="form-grid">
                <div class="form-column">
                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-textarea"></textarea>
                    </div>
                     <div class="form-group">
                        <label for="notes" class="form-label">Notes (interne)</label>
                        <textarea id="notes" name="notes" class="form-textarea"></textarea>
                    </div>
                </div>
                <div class="form-column">
                     <div class="form-group">
                        <label for="image" class="form-label">Photo de l'article</label>
                        <input type="file" id="image" name="image" class="form-file">
                    </div>
                </div>
             </div>
        </fieldset>
        
        <div class="form-actions">
            <button type="submit" class="btn primary-btn">Enregistrer l'article</button>
        </div>
    </form>
</div>

<style>
/* Styles modernes et responsives */
.article-form-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
}
.form-title {
    color: #2c3e50;
    margin-bottom: 2rem;
    font-weight: 600;
    font-size: 1.8rem;
}
.article-form {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 2rem;
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}
.form-column {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.form-label {
    font-weight: 500;
    color: #34495e;
    font-size: 0.95rem;
}
.form-input, .form-select, .form-textarea {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.3s;
    width: 100%;
    box-sizing: border-box;
}
.form-textarea {
    min-height: 100px;
    resize: vertical;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
    border-color: #3498db;
    outline: none;
    box-shadow: 0 0 0 2px rgba(52,152,219,0.2);
}
.form-file {
    padding: 0.5rem 0;
}
.form-hint {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-top: 0.25rem;
}
.checkbox-group {
    flex-direction: row;
    align-items: center;
    gap: 0.75rem;
}
.form-checkbox {
    width: 1.2em;
    height: 1.2em;
}
.checkbox-label {
    margin-bottom: 0;
    font-weight: normal;
}
.form-section {
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1rem; /* Adjusted from 2rem */
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.section-title {
    color: #2c3e50;
    font-weight: 500;
    padding: 0 0.5rem;
    margin: -2.5rem 0 0 0; /* Pulls legend up */
    background: #fff;
    width: fit-content;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 2rem;
}
.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    font-size: 1rem;
}
.primary-btn {
    background-color: #3498db;
    color: white;
}
.primary-btn:hover {
    background-color: #2980b9;
}
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    .article-form-container {
        padding: 1rem;
    }
    .form-actions {
        justify-content: center;
    }
}

.radio-group { display: flex; gap: 1rem; margin-bottom: 0.5rem; }
.radio-group label { display: flex; align-items: center; gap: 0.3rem; font-weight: normal; }
.error-message { color: #e74c3c; font-size: 0.85rem; margin-top: 0.25rem; }

.article-form-container{max-width:1200px;margin:0 auto;padding:2rem;font-family:'Segoe UI',Roboto,'Helvetica Neue',sans-serif}.form-title{color:#2c3e50;margin-bottom:2rem;font-weight:600;font-size:1.8rem}.article-form{background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1);padding:2rem}.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:2rem}.form-column{display:flex;flex-direction:column;gap:1.5rem}.form-group{display:flex;flex-direction:column;gap:.5rem}.form-label{font-weight:500;color:#34495e;font-size:.95rem}.form-input,.form-select,.form-textarea{padding:.75rem;border:1px solid #ddd;border-radius:6px;font-size:1rem;transition:border-color .3s;width:100%;box-sizing:border-box}.form-textarea{min-height:100px;resize:vertical}.form-input:focus,.form-select:focus,.form-textarea:focus{border-color:#3498db;outline:0;box-shadow:0 0 0 2px rgba(52,152,219,.2)}.form-file{padding:.5rem 0}.form-hint{font-size:.85rem;color:#7f8c8d;margin-top:.25rem}.checkbox-group{flex-direction:row;align-items:center;gap:.75rem}.form-checkbox{width:1.2em;height:1.2em}.checkbox-label{margin-bottom:0;font-weight:400}.form-section{border:1px solid #eee;border-radius:8px;padding:1.5rem;margin-bottom:1rem;display:flex;flex-direction:column;gap:1.5rem}.section-title{color:#2c3e50;font-weight:500;padding:0 .5rem;margin:-2.5rem 0 0 0;background:#fff;width:fit-content}.form-actions{display:flex;justify-content:flex-end;margin-top:2rem}.btn{padding:.75rem 1.5rem;border-radius:6px;font-weight:500;cursor:pointer;transition:all .3s;border:none;font-size:1rem}.primary-btn{background-color:#3498db;color:#fff}.primary-btn:hover{background-color:#2980b9}.radio-group{display:flex;gap:1rem;margin-bottom:.5rem}.radio-group label{display:flex;align-items:center;gap:.3rem;font-weight:400}.error-message{color:#e74c3c;font-size:.85rem;margin-top:.25rem}

</style>
<!-- JAVASCRIPT TO MANAGE INPUTS -->
<!-- JAVASCRIPT TO MANAGE INPUTS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get all necessary form elements
    const refRadios = document.querySelectorAll('input[name="reference_mode"]');
    const refInput = document.getElementById('reference');
    const codeRadios = document.querySelectorAll('input[name="code_barre_mode"]');
    const codeInput = document.getElementById('code_barre');
    const categorieSelect = document.getElementById('categorie_id');

    /**
     * Handles the logic for the Reference input field.
     * It makes the field readonly and fetches a new reference if in "auto" mode.
     */
    async function handleReferenceModeChange() {
        const selectedMode = document.querySelector('input[name="reference_mode"]:checked').value;
        
        if (selectedMode === 'auto') {
            refInput.readOnly = true;
            refInput.placeholder = 'Sélectionnez une catégorie...';
            
            const selectedCategoryId = categorieSelect.value;
            if (selectedCategoryId) {
                refInput.placeholder = 'Génération en cours...';
                try {
                    // Fetch the new reference from our API endpoint
                    const response = await fetch(`/articles/api_generer_reference?categorie_id=${selectedCategoryId}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        refInput.value = data.reference;
                    } else {
                        refInput.placeholder = 'Erreur de génération';
                        console.error(data.message);
                    }
                } catch (error) {
                    refInput.placeholder = 'Erreur de communication';
                    console.error('Fetch error:', error);
                }
            } else {
                refInput.value = ''; // Clear value if no category is selected
            }
        } else {
            // Manual mode: make the field editable
            refInput.readOnly = false;
            refInput.placeholder = 'Saisir la référence manuellement';
            refInput.value = '';
        }
    }

    /**
     * Handles the logic for the Barcode input field.
     */
    async function handleBarcodeModeChange() {
        const selectedMode = document.querySelector('input[name="code_barre_mode"]:checked').value;

        if (selectedMode === 'auto') {
            codeInput.readOnly = true;
            codeInput.placeholder = 'Génération en cours...';
            try {
                // Fetch the new barcode from our API endpoint
                const response = await fetch('/articles/api_generer_code_barre');
                const data = await response.json();

                if (data.success) {
                    codeInput.value = data.code_barre;
                } else {
                    codeInput.placeholder = 'Erreur de génération';
                    console.error(data.message);
                }
            } catch (error) {
                codeInput.placeholder = 'Erreur de communication';
                console.error('Fetch error:', error);
            }
        } else {
            // Manual mode: make the field editable
            codeInput.readOnly = false;
            codeInput.value = '';
            codeInput.placeholder = 'Scanner ou saisir le code-barres';
        }
    }

    // Attach event listeners
    refRadios.forEach(radio => radio.addEventListener('change', handleReferenceModeChange));
    codeRadios.forEach(radio => radio.addEventListener('change', handleBarcodeModeChange));
    
    // CRITICAL: Also listen for changes on the category dropdown to update the reference
    categorieSelect.addEventListener('change', handleReferenceModeChange);

    // Initial check on page load to set the correct states
    handleReferenceModeChange();
    handleBarcodeModeChange();
});
</script>
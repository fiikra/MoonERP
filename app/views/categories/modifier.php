<?php $categorie = $data['categorie']; ?>

<div class="article-form-container">
    <h2 class="form-title"><?php echo htmlspecialchars($data['titre']); ?></h2>
    
    <form action="/categories/modifier/<?php echo $categorie['id']; ?>" method="post" class="article-form">
        <div class="form-column" style="max-width: 600px; margin: auto;">
            <fieldset class="form-section">
                <legend class="section-title">Détails de la catégorie</legend>
                
                <div class="form-group">
                    <label for="nom" class="form-label">Nom de la catégorie*</label>
                    <input type="text" id="nom" name="nom" required class="form-input" value="<?php echo htmlspecialchars($categorie['nom']); ?>">
                </div>

                <div class="form-group">
                    <label for="code" class="form-label">Code*</label>
                    <input type="text" id="code" name="code" required class="form-input" value="<?php echo htmlspecialchars($categorie['code']); ?>" placeholder="Ex: BS, ELEC, CONS">
                    <p class="form-hint">Code court (max 10 caractères) pour la génération de références.</p>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-textarea"><?php echo htmlspecialchars($categorie['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="couleur" class="form-label">Couleur</label>
                    <input type="color" id="couleur" name="couleur" value="<?php echo htmlspecialchars($categorie['couleur']); ?>" class="form-control form-control-color">
                </div>

            </fieldset>
        </div>
        
        <div class="form-actions" style="max-width: 600px; margin: auto;">
            <a href="/categories" class="btn secondary-btn">Annuler</a>
            <button type="submit" class="btn primary-btn">Enregistrer</button>
        </div>
    </form>
</div>

<!-- Re-using the same CSS from the articles form -->
<style>
.article-form-container{max-width:1200px;margin:0 auto;padding:2rem;font-family:'Segoe UI',Roboto,'Helvetica Neue',sans-serif}.form-title{color:#2c3e50;margin-bottom:2rem;font-weight:600;font-size:1.8rem}.article-form{background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1);padding:2rem}.form-column{display:flex;flex-direction:column;gap:1.5rem}.form-group{display:flex;flex-direction:column;gap:.5rem}.form-label{font-weight:500;color:#34495e;font-size:.95rem}.form-input,.form-select,.form-textarea{padding:.75rem;border:1px solid #ddd;border-radius:6px;font-size:1rem;transition:border-color .3s;width:100%;box-sizing:border-box}.form-textarea{min-height:100px;resize:vertical}.form-input:focus,.form-select:focus,.form-textarea:focus{border-color:#3498db;outline:0;box-shadow:0 0 0 2px rgba(52,152,219,.2)}.form-hint{font-size:.85rem;color:#7f8c8d;margin-top:.25rem}.form-section{border:1px solid #eee;border-radius:8px;padding:1.5rem;margin-bottom:1rem;display:flex;flex-direction:column;gap:1.5rem}.section-title{color:#2c3e50;font-weight:500;padding:0 .5rem;margin:-2.5rem 0 0 0;background:#fff;width:fit-content}.form-actions{display:flex;justify-content:flex-end;margin-top:2rem;gap:1rem}.btn{padding:.75rem 1.5rem;border-radius:6px;font-weight:500;cursor:pointer;transition:all .3s;border:none;font-size:1rem;text-decoration:none}.primary-btn{background-color:#3498db;color:#fff}.primary-btn:hover{background-color:#2980b9}.secondary-btn{background-color:#ecf0f1;color:#2c3e50}.secondary-btn:hover{background-color:#bdc3c7}
</style>

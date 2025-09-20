<div class="article-form-container">
    <h2 class="form-title"><?php echo htmlspecialchars($data['titre']); ?></h2>
    
    <form action="/inventaires/creer" method="post" class="article-form">
        <div class="form-column" style="max-width: 600px; margin: auto;">
            <fieldset class="form-section">
                <legend class="section-title">Paramètres de l'inventaire</legend>
                
                <div class="form-group">
                    <label for="type" class="form-label">Type d'inventaire*</label>
                    <select id="type" name="type" class="form-select" required>
                        <option value="Total">Total (tous les articles)</option>
                        <option value="Partiel" disabled>Partiel (bientôt disponible)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="emplacement" class="form-label">Magasin / Entrepôt</label>
                    <input type="text" id="emplacement" name="emplacement" class="form-input" placeholder="Ex: Dépôt principal, Magasin Alger">
                </div>
                
                <div class="form-group">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" class="form-textarea" placeholder="Remarques générales sur cet inventaire..."></textarea>
                </div>
            </fieldset>
        </div>
        
        <div class="form-actions" style="max-width: 600px; margin: auto;">
            <a href="/inventaires" class="btn secondary-btn">Annuler</a>
            <button type="submit" class="btn primary-btn">Démarrer le comptage</button>
        </div>
    </form>
</div>

<!-- Re-using the same CSS from the articles form -->
<style>
.article-form-container{max-width:1200px;margin:0 auto;padding:2rem;font-family:'Segoe UI',Roboto,'Helvetica Neue',sans-serif}.form-title{color:#2c3e50;margin-bottom:2rem;font-weight:600;font-size:1.8rem}.article-form{background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1);padding:2rem}.form-column{display:flex;flex-direction:column;gap:1.5rem}.form-group{display:flex;flex-direction:column;gap:.5rem}.form-label{font-weight:500;color:#34495e;font-size:.95rem}.form-input,.form-select,.form-textarea{padding:.75rem;border:1px solid #ddd;border-radius:6px;font-size:1rem;transition:border-color .3s;width:100%;box-sizing:border-box}.form-textarea{min-height:100px;resize:vertical}.form-input:focus,.form-select:focus,.form-textarea:focus{border-color:#3498db;outline:0;box-shadow:0 0 0 2px rgba(52,152,219,.2)}.form-hint{font-size:.85rem;color:#7f8c8d;margin-top:.25rem}.form-section{border:1px solid #eee;border-radius:8px;padding:1.5rem;margin-bottom:1rem;display:flex;flex-direction:column;gap:1.5rem}.section-title{color:#2c3e50;font-weight:500;padding:0 .5rem;margin:-2.5rem 0 0 0;background:#fff;width:fit-content}.form-actions{display:flex;justify-content:flex-end;margin-top:2rem;gap:1rem}.btn{padding:.75rem 1.5rem;border-radius:6px;font-weight:500;cursor:pointer;transition:all .3s;border:none;font-size:1rem;text-decoration:none}.primary-btn{background-color:#28a745;color:#fff}.primary-btn:hover{background-color:#218838}.secondary-btn{background-color:#ecf0f1;color:#2c3e50}.secondary-btn:hover{background-color:#bdc3c7}
</style>

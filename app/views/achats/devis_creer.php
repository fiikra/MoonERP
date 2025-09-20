<?php // /app/views/achats/devis_creer.php ?>

<div class="container-fluid py-4" id="devis-app" data-taux-tva-defaut="<?= htmlspecialchars($data['taux_tva_defaut']) ?>">
    <form id="form-creer-devis" novalidate>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><span class="material-icons me-2">post_add</span> <?= htmlspecialchars($data['titre']); ?></h2>
            <button type="submit" class="btn btn-success btn-lg"><i class="material-icons me-1">save</i> Enregistrer le Devis</button>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <input type="text" id="article-search-input" class="form-control form-control-lg" placeholder="Rechercher un article par nom ou code...">
                        <div id="article-search-results" class="list-group mt-1 position-absolute" style="z-index:1000; width: calc(100% - 2rem);"></div>
                    </div>
                </div>
                <div class="card">
                     <div class="card-header"><h4>Détails du Devis</h4></div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Article</th>
                                    <th style="width: 120px;">Quantité</th>
                                    <th class="text-end" style="width: 150px;">P.U. Achat HT</th>
                                    <th class="text-end">Total HT</th>
                                    <th class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="lignes-devis">
                                <tr id="placeholder-ligne-vide"><td colspan="5" class="text-center p-5 text-muted">Aucun article ajouté.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h4><i class="material-icons me-2">business</i> Fournisseur</h4></div>
                    <div class="card-body">
                        <input type="text" id="fournisseur-search-input" class="form-control" placeholder="Rechercher un fournisseur..." required>
                        <div id="fournisseur-search-results" class="list-group mt-1 position-absolute" style="z-index:1000; width: calc(100% - 2rem);"></div>
                        <div id="selected-fournisseur-info" class="mt-2" style="display:none;"></div>
                    </div>
                </div>
                <div class="card">
                     <div class="card-header"><h4><i class="material-icons me-2">today</i> Dates & Résumé</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="date_devis" class="form-label">Date du Devis</label>
                            <input type="date" id="date_devis" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="date_validite" class="form-label">Valide Jusqu'au</label>
                            <input type="date" id="date_validite" class="form-control">
                        </div>
                        
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="est-taxable-switch">
                            <label class="form-check-label" for="est-taxable-switch"><strong>Appliquer la TVA</strong></label>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between"><span>Total HT</span><span id="total-ht">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Total TVA</span><span id="total-tva">0.00 DA</span></div>
                        <div class="d-flex justify-content-between h4 mt-2"><span>TOTAL TTC</span><span id="total-ttc" class="fw-bolder">0.00 DA</span></div>
                        </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

const DevisApp = {
    // --- ÉTAT DE L'APPLICATION ---
    state: {
        lignes: [],
        fournisseur: null,
        notes: '',
        date_devis: document.getElementById('date_devis').value,
        date_validite: document.getElementById('date_validite').value,
        est_taxable: false, // État pour la TVA
    },

    // --- INITIALISATION ---
    init() {
        // Récupérer le taux de TVA depuis l'attribut data-*
        this.taux_tva_defaut = parseFloat(document.getElementById('devis-app').dataset.tauxTvaDefaut) || 19;
        this.bindElements();
        this.bindEvents();
        this.updateTotals();
    },
    
    bindElements() {
        this.elements = {
            appContainer: document.getElementById('devis-app'),
            form: document.getElementById('form-creer-devis'),
            articleSearchInput: document.getElementById('article-search-input'),
            articleSearchResults: document.getElementById('article-search-results'),
            lignesTbody: document.getElementById('lignes-devis'),
            placeholderLigne: document.getElementById('placeholder-ligne-vide'),
            fournisseurSearchInput: document.getElementById('fournisseur-search-input'),
            fournisseurSearchResults: document.getElementById('fournisseur-search-results'),
            selectedFournisseurInfo: document.getElementById('selected-fournisseur-info'),
            dateDevisInput: document.getElementById('date_devis'),
            dateValiditeInput: document.getElementById('date_validite'),
            estTaxableSwitch: document.getElementById('est-taxable-switch'),
            totalHt: document.getElementById('total-ht'),
            totalTva: document.getElementById('total-tva'),
            totalTtc: document.getElementById('total-ttc'),
        };
    },

    bindEvents() {
        this.elements.articleSearchInput.addEventListener('keyup', e => this.searchArticles(e.target.value));
        this.elements.fournisseurSearchInput.addEventListener('keyup', e => this.searchFournisseurs(e.target.value));
        this.elements.lignesTbody.addEventListener('input', e => {
            if (e.target.classList.contains('qte-input') || e.target.classList.contains('prix-input')) {
                this.updateLigne(e.target.dataset.id, e.target.closest('tr'));
            }
        });
        this.elements.lignesTbody.addEventListener('click', e => { 
            const btn = e.target.closest('.btn-remove-ligne'); 
            if (btn) this.removeLigne(btn.dataset.id); 
        });
        this.elements.dateDevisInput.addEventListener('change', e => this.state.date_devis = e.target.value);
        this.elements.dateValiditeInput.addEventListener('change', e => this.state.date_validite = e.target.value);
        this.elements.estTaxableSwitch.addEventListener('change', e => {
            this.state.est_taxable = e.target.checked;
            this.updateTotals();
        });
        this.elements.form.addEventListener('submit', e => this.handleSubmit(e));
    },
    
    // --- LOGIQUE MÉTIER ---
    async searchArticles(query) {
        if (query.length < 2) { this.elements.articleSearchResults.innerHTML = ''; return; }
        try {
            const response = await fetch(`/achats/api_search_articles?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            if (data.success) {
                let resultsHtml = data.articles.map(a => `<a href="#" class="list-group-item list-group-item-action" data-article='${JSON.stringify(a)}'><strong>${a.designation}</strong> <br><small>Prix Achat: ${a.prix_achat_ht} DA</small></a>`).join('');
                this.elements.articleSearchResults.innerHTML = resultsHtml;
                this.elements.articleSearchResults.querySelectorAll('a').forEach(item => {
                    item.addEventListener('click', e => { e.preventDefault(); this.addLigne(JSON.parse(e.currentTarget.dataset.article)); this.elements.articleSearchInput.value = ''; this.elements.articleSearchResults.innerHTML = ''; });
                });
            }
        } catch(e) { console.error("Erreur de recherche d'articles:", e); }
    },
    async searchFournisseurs(query) {
        if (query.length < 1) { this.elements.fournisseurSearchResults.innerHTML = ''; return; }
        try {
            const response = await fetch(`/achats/api_search_fournisseurs?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            if (data.success) {
                this.elements.fournisseurSearchResults.innerHTML = data.fournisseurs.map(f => `<a href="#" class="list-group-item list-group-item-action" data-fournisseur='${JSON.stringify(f)}'>${f.nom_raison_sociale}</a>`).join('');
                this.elements.fournisseurSearchResults.querySelectorAll('a').forEach(item => {
                    item.addEventListener('click', e => { e.preventDefault(); this.selectFournisseur(JSON.parse(e.currentTarget.dataset.fournisseur)); this.elements.fournisseurSearchResults.innerHTML = ''; });
                });
            }
        } catch(e) { console.error("Erreur de recherche de fournisseurs:", e); }
    },
    selectFournisseur(fournisseur) {
        this.state.fournisseur = fournisseur;
        this.elements.selectedFournisseurInfo.innerHTML = `<div class="alert alert-success p-2 d-flex justify-content-between align-items-center"><span><strong>${fournisseur.nom_raison_sociale}</strong></span><button type="button" class="btn-close" id="remove-fournisseur-btn"></button></div>`;
        this.elements.selectedFournisseurInfo.style.display = 'block';
        this.elements.fournisseurSearchInput.style.display = 'none';
        document.getElementById('remove-fournisseur-btn').addEventListener('click', () => this.resetFournisseur());
    },
    resetFournisseur() {
        this.state.fournisseur = null;
        this.elements.selectedFournisseurInfo.style.display = 'none';
        this.elements.fournisseurSearchInput.style.display = 'block';
        this.elements.fournisseurSearchInput.value = '';
    },
    addLigne(article) {
        const existing = this.state.lignes.find(l => l.id === article.id);
        if(existing) { existing.quantite++; } else { this.state.lignes.push({ id: article.id, designation: article.designation, quantite: 1, prix_achat: parseFloat(article.prix_achat_ht || 0) }); }
        this.render();
        this.updateTotals();
    },
    removeLigne(articleId) {
        this.state.lignes = this.state.lignes.filter(l => l.id != articleId);
        this.render();
        this.updateTotals();
    },
    updateLigne(articleId, rowElement) {
        const ligne = this.state.lignes.find(l => l.id == articleId);
        if (ligne) {
            const qte = parseInt(rowElement.querySelector('.qte-input').value) || 1;
            const prix = parseFloat(rowElement.querySelector('.prix-input').value.replace(',', '.')) || 0;
            ligne.quantite = qte;
            ligne.prix_achat = prix;
            rowElement.querySelector('.total-ligne-ht').textContent = (qte * prix).toFixed(2);
            this.updateTotals();
        }
    },
    
    // --- RENDU ET CALCULS ---
    render() {
        if (this.state.lignes.length === 0) {
            this.elements.lignesTbody.innerHTML = '';
            this.elements.lignesTbody.appendChild(this.elements.placeholderLigne);
            this.elements.placeholderLigne.style.display = 'table-row';
        } else {
            this.elements.placeholderLigne.style.display = 'none';
            this.elements.lignesTbody.innerHTML = this.state.lignes.map(ligne => `<tr data-ligne-id="${ligne.id}"><td>${ligne.designation}</td><td><input type="number" class="form-control qte-input" data-id="${ligne.id}" value="${ligne.quantite}" min="1"></td><td><input type="text" inputmode="decimal" class="form-control text-end prix-input" data-id="${ligne.id}" value="${parseFloat(ligne.prix_achat || 0).toFixed(2)}"></td><td class="text-end fw-bold"><span class="total-ligne-ht">${(ligne.quantite * (ligne.prix_achat || 0)).toFixed(2)}</span> DA</td><td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove-ligne" data-id="${ligne.id}"><i class="material-icons">close</i></button></td></tr>`).join('');
        }
    },
    updateTotals() {
        let totalHt = this.state.lignes.reduce((sum, l) => sum + ((l.prix_achat || 0) * l.quantite), 0);
        let tva = 0;
        if (this.state.est_taxable) {
            tva = totalHt * (this.taux_tva_defaut / 100);
        }
        let totalTtc = totalHt + tva;
        this.elements.totalHt.textContent = totalHt.toFixed(2) + ' DA';
        this.elements.totalTva.textContent = tva.toFixed(2) + ' DA';
        this.elements.totalTtc.textContent = totalTtc.toFixed(2) + ' DA';
    },
    
    // --- SOUMISSION DU FORMULAIRE ---
    async handleSubmit(e) {
        e.preventDefault();
        if(!this.state.fournisseur) { alert("Veuillez sélectionner un fournisseur."); return; }
        if(this.state.lignes.length === 0) { alert("Veuillez ajouter au moins un article au devis."); return; }
        
        const btn = this.elements.form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Enregistrement...';
        const dataToSend = {
            fournisseur_id: this.state.fournisseur.id,
            lignes: this.state.lignes,
            date_devis: this.state.date_devis,
            date_validite: this.state.date_validite,
            est_taxable: this.state.est_taxable,
            notes: this.state.notes
        };
        
         try {
            const response = await fetch('/achats/enregistrer_devis', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify(dataToSend)
            });
            const result = await response.json();
            if (result.success) {
                window.location.href = `/achats/voir_devis/${result.devis_id}`;
            } else {
                alert('Erreur: ' + (result.message || 'Une erreur est survenue.'));
                btn.disabled = false;
                btn.innerHTML = '<i class="material-icons me-1">save</i> Enregistrer le Devis';
            }
        } catch(err) {
            console.error("Erreur de soumission:", err);
            alert('Erreur de connexion avec le serveur.');
            btn.disabled = false;
            btn.innerHTML = '<i class="material-icons me-1">save</i> Enregistrer le Devis';
        }
    }
};

DevisApp.init();

});
</script>
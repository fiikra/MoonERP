<?php
// /app/views/devis_clients/creer.php
$taux_tva_defaut = $data['parametres']['taux_tva_defaut'] ?? 19;
?>
<div class="container-fluid py-4" id="devis-app" data-taux-tva-defaut="<?= htmlspecialchars($taux_tva_defaut) ?>">
    <form id="form-creer-devis" novalidate>
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h2 class="mb-0"><i class="bi bi-file-earmark-plus"></i> <?= htmlspecialchars($data['titre']); ?></h2>
            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Enregistrer le Devis</button>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" id="article-search-input" class="form-control form-control-lg" placeholder="Rechercher un article par nom ou code...">
                        </div>
                        <div id="article-search-results" class="list-group position-absolute" style="z-index:1000; width: calc(100% - 42px);"></div>
                    </div>
                </div>

                <div class="card">
                     <div class="card-header"><h4><i class="bi bi-box-seam"></i> Articles du devis</h4></div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Article</th>
                                    <th style="width: 120px;">Quantité</th>
                                    <th class="text-end">P.U. HT</th>
                                    <th class="text-end">Total HT</th>
                                    <th class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="lignes-devis">
                                <tr id="placeholder-ligne-vide">
                                    <td colspan="5" class="text-center p-5 text-muted">
                                        <i class="bi bi-cart3 fs-1"></i>
                                        <p class="mt-2">Aucun article n'a encore été ajouté.</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h4><i class="bi bi-person-circle"></i> Client</h4></div>
                    <div class="card-body">
                        <div id="selected-client-info" style="display:none;"></div>
                        <div id="client-search-container">
                            <input type="text" id="client-search-input" class="form-control" placeholder="Rechercher un client...">
                            <div id="client-search-results" class="list-group mt-1 position-absolute" style="z-index:1000; width: calc(100% - 2rem);"></div>
                        </div>
                    </div>
                </div>

                <div class="card sticky-top" style="top: 1rem;">
                     <div class="card-header"><h4><i class="bi bi-calculator-fill"></i> Résumé du Devis</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                             <label for="date_validite" class="form-label">Valide jusqu'au</label>
                             <input type="date" id="date_validite" class="form-control">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Sous-Total HT</span><span id="total-ht">0.00 DA</span></div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span>Remise (DA)</span>
                            <input type="number" id="remise-input" value="0.00" step="0.01" min="0" class="form-control form-control-sm text-end" style="width:100px;">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold"><span>Total HT remisé</span><span id="total-ht-remise">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>TVA</span><span id="total-tva">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Timbre Fiscal</span><span id="total-timbre">0.00 DA</span></div>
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
    state: {
        lignes: [],
        client: null,
        remise: 0,
        date_validite: ''
    },

    init() {
        this.taux_tva_defaut = parseFloat(document.getElementById('devis-app').dataset.tauxTvaDefaut) || 19;
        this.bindElements();
        this.bindEvents();
    },
    
    bindElements() {
        this.elements = {
            articleSearchInput: document.getElementById('article-search-input'),
            articleSearchResults: document.getElementById('article-search-results'),
            lignesTbody: document.getElementById('lignes-devis'),
            placeholderLigne: document.getElementById('placeholder-ligne-vide'),
            clientSearchInput: document.getElementById('client-search-input'),
            clientSearchResults: document.getElementById('client-search-results'),
            selectedClientInfo: document.getElementById('selected-client-info'),
            clientSearchContainer: document.getElementById('client-search-container'),
            dateValiditeInput: document.getElementById('date_validite'),
            totalHt: document.getElementById('total-ht'),
            remiseInput: document.getElementById('remise-input'),
            totalHtRemise: document.getElementById('total-ht-remise'),
            totalTva: document.getElementById('total-tva'),
            totalTimbre: document.getElementById('total-timbre'),
            totalTtc: document.getElementById('total-ttc'),
            form: document.getElementById('form-creer-devis')
        };
    },

    bindEvents() {
        this.elements.articleSearchInput.addEventListener('keyup', (e) => this.searchArticles(e.target.value));
        this.elements.clientSearchInput.addEventListener('keyup', (e) => this.searchClients(e.target.value));
        this.elements.lignesTbody.addEventListener('input', (e) => {
            if (e.target.classList.contains('qte-input')) this.updateQuantity(e.target.dataset.id, e.target.value);
        });
        this.elements.lignesTbody.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-remove-ligne');
            if (btn) this.removeLigne(btn.dataset.id);
        });
        this.elements.remiseInput.addEventListener('input', (e) => {
            this.state.remise = parseFloat(e.target.value) || 0;
            this.updateTotals();
        });
        this.elements.dateValiditeInput.addEventListener('change', e => {
            this.state.date_validite = e.target.value;
        });
        this.elements.form.addEventListener('submit', (e) => this.handleSubmit(e));
    },

    calculerDroitDeTimbreJS(montant) {
        // La logique de calcul du timbre, à adapter selon vos règles
        if (montant < 5000) return 0;
        let timbre = Math.ceil(montant / 1000) * 10;
        return Math.max(timbre, 40);
    },
    
    async searchArticles(query) {
        if (query.length < 2) { this.elements.articleSearchResults.innerHTML = ''; return; }
        const response = await fetch(`/factures/api_search_articles?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        if (data.success) {
            let html = data.articles.map(article => `<a href="#" class="list-group-item list-group-item-action" data-article='${JSON.stringify(article)}'><strong>${article.designation}</strong><br><small>Prix: ${article.prix_vente_ht} DA</small></a>`).join('');
            this.elements.articleSearchResults.innerHTML = html;
            this.elements.articleSearchResults.querySelectorAll('a').forEach(item => {
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.addLigne(JSON.parse(e.currentTarget.dataset.article));
                    this.elements.articleSearchInput.value = '';
                    this.elements.articleSearchResults.innerHTML = '';
                });
            });
        }
    },
    
    async searchClients(query) {
        if (query.length < 1) { this.elements.clientSearchResults.innerHTML = ''; return; }
        const response = await fetch(`/factures/api_search_clients?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        if (data.success) {
            let html = data.clients.map(client => `<a href="#" class="list-group-item list-group-item-action" data-client='${JSON.stringify(client)}'>${client.nom_raison_sociale}</a>`).join('');
            this.elements.clientSearchResults.innerHTML = html;
            this.elements.clientSearchResults.querySelectorAll('a').forEach(item => {
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.selectClient(JSON.parse(e.currentTarget.dataset.client));
                });
            });
        }
    },
    
    selectClient(clientData) {
        this.state.client = clientData;
        this.elements.selectedClientInfo.innerHTML = `<div class="alert alert-success d-flex justify-content-between align-items-center p-2"><span><i class="bi bi-person-check-fill"></i> ${this.state.client.nom_raison_sociale}</span><button type="button" class="btn-close" id="remove-client-btn"></button></div>`;
        this.elements.selectedClientInfo.style.display = 'block';
        this.elements.clientSearchContainer.style.display = 'none';
        document.getElementById('remove-client-btn').addEventListener('click', () => this.resetClient());
    },
    
    resetClient() {
        this.state.client = null;
        this.elements.selectedClientInfo.style.display = 'none';
        this.elements.clientSearchContainer.style.display = 'block';
        this.elements.clientSearchInput.value = '';
        this.elements.clientSearchResults.innerHTML = '';
    },

    addLigne(article) {
        const existingLigne = this.state.lignes.find(l => l.id === article.id);
        if (existingLigne) {
            existingLigne.quantite++;
        } else {
            this.state.lignes.push({ ...article, quantite: 1 });
        }
        this.render();
    },

    removeLigne(articleId) {
        this.state.lignes = this.state.lignes.filter(l => l.id != articleId);
        this.render();
    },

    updateQuantity(articleId, qte) {
        const ligne = this.state.lignes.find(l => l.id == articleId);
        if (ligne) ligne.quantite = parseInt(qte) || 1;
        this.updateTotals();
    },

    render() {
        if (this.state.lignes.length === 0) {
            this.elements.lignesTbody.innerHTML = '';
            this.elements.lignesTbody.appendChild(this.elements.placeholderLigne);
            this.elements.placeholderLigne.style.display = 'table-row';
        } else {
            this.elements.placeholderLigne.style.display = 'none';
            this.elements.lignesTbody.innerHTML = this.state.lignes.map(ligne => `
                <tr>
                    <td>${ligne.designation}</td>
                    <td><input type="number" class="form-control form-control-sm text-center qte-input" data-id="${ligne.id}" value="${ligne.quantite}" min="1"></td>
                    <td class="text-end">${parseFloat(ligne.prix_vente_ht).toFixed(2)}</td>
                    <td class="text-end fw-bold">${(ligne.quantite * ligne.prix_vente_ht).toFixed(2)}</td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove-ligne" data-id="${ligne.id}"><i class="bi bi-trash-fill"></i></button></td>
                </tr>
            `).join('');
        }
        this.updateTotals();
    },

    updateTotals() {
        let sousTotalHt = this.state.lignes.reduce((sum, l) => sum + (l.prix_vente_ht * l.quantite), 0);
        let totalHtRemise = sousTotalHt - this.state.remise;
        let tva = totalHtRemise * (this.taux_tva_defaut / 100);
        let totalAvantTimbre = totalHtRemise + tva;
        // Pour un devis, on peut décider d'estimer le timbre si le paiement *potentiel* est en espèces.
        // Ici, nous l'incluons pour une estimation complète.
        let timbre = this.calculerDroitDeTimbreJS(totalAvantTimbre);
        let totalTtc = totalAvantTimbre + timbre;

        this.elements.totalHt.textContent = sousTotalHt.toFixed(2) + ' DA';
        this.elements.totalHtRemise.textContent = totalHtRemise.toFixed(2) + ' DA';
        this.elements.totalTva.textContent = tva.toFixed(2) + ' DA';
        this.elements.totalTimbre.textContent = timbre.toFixed(2) + ' DA';
        this.elements.totalTtc.textContent = totalTtc.toFixed(2) + ' DA';
    },
    
    async handleSubmit(e) {
        e.preventDefault();
        if(!this.state.client) { alert("Veuillez sélectionner un client."); return; }
        if(this.state.lignes.length === 0) { alert("Veuillez ajouter au moins un article."); return; }
        
        const btn = this.elements.form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Enregistrement...';
        
        const dataToSend = {
            client_id: this.state.client.id,
            lignes: this.state.lignes.map(l => ({
                article_id: l.id, designation: l.designation, quantite: l.quantite,
                prix_unitaire_ht: l.prix_vente_ht, taux_tva: l.tva_taux
            })),
            remise: this.state.remise,
            date_validite: this.state.date_validite,
            notes: '' // Ajouter un champ notes si besoin
        };
        
        try {
            const response = await fetch('/devisclients/enregistrer', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify(dataToSend)
            });
            const result = await response.json();
            if (result.success) {
                window.location.href = `/devisclients/voir/${result.devis_id}`;
            } else {
                alert('Erreur: ' + (result.message || 'Une erreur est survenue.'));
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer le Devis';
            }
        } catch(err) {
            alert('Erreur de connexion.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer le Devis';
        }
    }
};

DevisApp.init();
});
</script>
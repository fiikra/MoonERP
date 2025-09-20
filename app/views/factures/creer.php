<?php
// /app/views/factures/creer.php
$taux_tva_defaut = $data['parametres']['taux_tva_defaut'] ?? 19;
$data_devis = $data['data_devis'] ?? null; // Récupère les données du devis s'il existe
?>
<div class="container-fluid py-4" id="facture-app" data-taux-tva-defaut="<?= htmlspecialchars($taux_tva_defaut) ?>">
    
    <form id="form-creer-facture" novalidate>
        
        <?php if ($data_devis): ?>
            <input type="hidden" id="devis_id" value="<?= htmlspecialchars($data_devis['devis']['id']); ?>">
            <script id="devis-data" type="application/json"><?= json_encode($data_devis); ?></script>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h2 class="mb-0"><i class="bi bi-file-earmark-plus"></i> <?= htmlspecialchars($data['titre']); ?></h2>
            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Enregistrer la Facture</button>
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
                     <div class="card-header"><h4><i class="bi bi-box-seam"></i> Articles de la facture</h4></div>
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
                            <tbody id="lignes-facture">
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
                     <div class="card-header"><h4><i class="bi bi-calculator-fill"></i> Résumé & Paiement</h4></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span>Sous-Total HT</span><span id="total-ht">0.00 DA</span></div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span>Remise (DA)</span>
                            <input type="number" id="remise-input" value="0.00" step="0.01" min="0" class="form-control form-control-sm text-end" style="width:100px;">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold"><span>Total HT remisé</span><span id="total-ht-remise">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>TVA</span><span id="total-tva">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Livraison</span><span id="total-livraison">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Timbre Fiscal</span><span id="total-timbre">0.00 DA</span></div>
                        <div class="d-flex justify-content-between h4 mt-2"><span>TOTAL TTC</span><span id="total-ttc" class="fw-bolder">0.00 DA</span></div>
                        
                        <div id="credit-usage-container" class="alert alert-info mt-3 p-2" style="display: none;">
                             <div class="form-check form-switch d-flex justify-content-between align-items-center">
                                <label class="form-check-label" for="use-credit-checkbox">Utiliser crédit</label>
                                <input class="form-check-input" type="checkbox" id="use-credit-checkbox" style="font-size: 1.25rem;">
                            </div>
                            <div class="text-end fw-bold">Disponible: <strong id="available-credit">0.00 DA</strong></div>
                        </div>

                        <div class="d-flex justify-content-between h5 text-danger mt-2"><span>RESTE À PAYER</span><span id="reste-a-payer" class="fw-bolder">0.00 DA</span></div>
                        
                        <hr>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="livraison-switch">
                            <label class="form-check-label" for="livraison-switch"><strong>Ajouter une livraison</strong></label>
                        </div>
                        <div id="livraison-cost-container" class="input-group mb-3" style="display: none;">
                            <span class="input-group-text">Frais (DA)</span>
                            <input type="number" id="livraison-cost-input" value="0.00" step="0.01" min="0" class="form-control text-end">
                        </div>
                        
                        <div class="form-group mb-2">
                            <label class="form-label fw-bold">Méthode de Paiement</label>
                            <select id="methode_paiement" class="form-select">
                                <option value="Especes" selected>Espèces</option>
                                <option value="Paiement a la livraison">Paiement à la livraison</option>
                                <option value="Credit">À Crédit</option>
                                <option value="TPE">TPE</option>
                                <option value="Virement">Virement</option>
                            </select>
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label fw-bold">Montant Payé</label>
                            <input type="number" id="montant_paye" value="0.00" step="0.01" min="0" class="form-control">
                        </div>
                         <div id="champ-reference" class="form-group" style="display:none;">
                            <label class="form-label fw-bold">Référence</label>
                            <input type="text" id="reference_paiement" class="form-control" placeholder="N° transaction, chèque...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
const FactureApp = {
    state: {
        lignes: [], client: null, remise: 0, avec_livraison: false, cout_livraison: 0,
        methode_paiement: 'Especes', montant_paye: 0, reference_paiement: '',
        credit_utilise: 0, utiliser_credit: false
    },

    init() {
        this.taux_tva_defaut = parseFloat(document.getElementById('facture-app').dataset.tauxTvaDefaut) || 19;
        this.bindElements();
        this.bindEvents();
        this.prepopulateFromDevis();
        this.updateMethodePaiement(this.state.methode_paiement);
    },
    
    bindElements() {
        this.elements = {
            articleSearchInput: document.getElementById('article-search-input'),
            articleSearchResults: document.getElementById('article-search-results'),
            lignesTbody: document.getElementById('lignes-facture'),
            placeholderLigne: document.getElementById('placeholder-ligne-vide'),
            clientSearchInput: document.getElementById('client-search-input'),
            clientSearchResults: document.getElementById('client-search-results'),
            selectedClientInfo: document.getElementById('selected-client-info'),
            clientSearchContainer: document.getElementById('client-search-container'),
            totalHt: document.getElementById('total-ht'),
            remiseInput: document.getElementById('remise-input'),
            totalHtRemise: document.getElementById('total-ht-remise'),
            totalTva: document.getElementById('total-tva'),
            totalTimbre: document.getElementById('total-timbre'),
            totalTtc: document.getElementById('total-ttc'),
            creditContainer: document.getElementById('credit-usage-container'),
            availableCredit: document.getElementById('available-credit'),
            useCreditCheckbox: document.getElementById('use-credit-checkbox'),
            resteAPayer: document.getElementById('reste-a-payer'),
            methodePaiement: document.getElementById('methode_paiement'),
            montantPayeInput: document.getElementById('montant_paye'),
            champReference: document.getElementById('champ-reference'),
            referencePaiement: document.getElementById('reference_paiement'),
            form: document.getElementById('form-creer-facture'),
            livraisonSwitch: document.getElementById('livraison-switch'),
            livraisonCostContainer: document.getElementById('livraison-cost-container'),
            livraisonCostInput: document.getElementById('livraison-cost-input'),
            totalLivraison: document.getElementById('total-livraison')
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
        this.elements.remiseInput.addEventListener('input', (e) => this.updateRemise(e.target.value));
        this.elements.useCreditCheckbox.addEventListener('change', (e) => {
            this.state.utiliser_credit = e.target.checked;
            this.updateTotals();
        });
        this.elements.methodePaiement.addEventListener('change', (e) => this.updateMethodePaiement(e.target.value));
        this.elements.montantPayeInput.addEventListener('input', (e) => {
            this.state.montant_paye = parseFloat(e.target.value) || 0;
        });
        this.elements.form.addEventListener('submit', (e) => this.handleSubmit(e));
        this.elements.livraisonSwitch.addEventListener('change', (e) => {
            this.state.avec_livraison = e.target.checked;
            this.elements.livraisonCostContainer.style.display = this.state.avec_livraison ? 'flex' : 'none';
            if (!this.state.avec_livraison) {
                this.elements.livraisonCostInput.value = '0.00';
                this.state.cout_livraison = 0;
            }
            this.updateTotals();
        });
        this.elements.livraisonCostInput.addEventListener('input', (e) => {
            this.state.cout_livraison = parseFloat(e.target.value) || 0;
            this.updateTotals();
        });
    },

    calculerDroitDeTimbreJS(montant) {
        if (montant < 5000) return 0;
        let timbre = Math.ceil(montant / 1000) * 10;
        return Math.max(timbre, 40);
    },
    
    async searchArticles(query) {
        if (query.length < 2) { this.elements.articleSearchResults.innerHTML = ''; return; }
        const response = await fetch(`/factures/api_search_articles?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        if (data.success) {
            let html = data.articles.map(article => `<a href="#" class="list-group-item list-group-item-action" data-article='${JSON.stringify(article)}'><strong>${article.designation}</strong><br><small>${article.code_barre || ''} - Prix: ${article.prix_vente_ht} DA</small></a>`).join('');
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
    
    async selectClient(clientData) {
        const response = await fetch(`/factures/api_get_client_details/${clientData.id}`);
        const data = await response.json();
        if(data.success) {
            this.state.client = data.client;
            this.elements.selectedClientInfo.innerHTML = `<div class="alert alert-success d-flex justify-content-between align-items-center p-2"><span><i class="bi bi-person-check-fill"></i> ${this.state.client.nom_raison_sociale}</span><button type="button" class="btn-close" id="remove-client-btn"></button></div>`;
            this.elements.selectedClientInfo.style.display = 'block';
            this.elements.clientSearchContainer.style.display = 'none';
            document.getElementById('remove-client-btn').addEventListener('click', () => this.resetClient());
            if (this.state.client.solde_credit > 0) { // Le crédit est une valeur positive
                this.elements.availableCredit.textContent = `${this.state.client.solde_credit.toFixed(2)} DA`;
                this.elements.creditContainer.style.display = 'block';
            }
            this.updateTotals();
        }
    },
    
    resetClient() {
        this.state.client = null; this.state.utiliser_credit = false;
        this.elements.useCreditCheckbox.checked = false;
        this.elements.creditContainer.style.display = 'none';
        this.elements.selectedClientInfo.style.display = 'none';
        this.elements.clientSearchContainer.style.display = 'block';
        this.elements.clientSearchInput.value = '';
        this.elements.clientSearchResults.innerHTML = '';
        this.updateTotals();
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
    
    updateRemise(val) {
        this.state.remise = parseFloat(val) || 0;
        this.updateTotals();
    },

    updateMethodePaiement(methode) {
        this.state.methode_paiement = methode;
        this.elements.methodePaiement.value = methode;
        this.elements.champReference.style.display = (methode === 'TPE' || methode === 'Virement') ? 'block' : 'none';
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
        let totalAvantTimbre = totalHtRemise + tva + this.state.cout_livraison;
        let timbre = (this.state.methode_paiement === 'Especes') ? this.calculerDroitDeTimbreJS(totalAvantTimbre) : 0;
        let totalTtc = totalAvantTimbre + timbre;
        let creditDispo = (this.state.client && this.state.client.solde_credit > 0) ? this.state.client.solde_credit : 0;
        this.state.credit_utilise = this.state.utiliser_credit ? Math.min(totalTtc, creditDispo) : 0;
        let resteAPayer = totalTtc - this.state.credit_utilise;

        this.elements.totalHt.textContent = sousTotalHt.toFixed(2) + ' DA';
        this.elements.totalHtRemise.textContent = totalHtRemise.toFixed(2) + ' DA';
        this.elements.totalTva.textContent = tva.toFixed(2) + ' DA';
        this.elements.totalLivraison.textContent = this.state.cout_livraison.toFixed(2) + ' DA';
        this.elements.totalTimbre.textContent = timbre.toFixed(2) + ' DA';
        this.elements.totalTtc.textContent = totalTtc.toFixed(2) + ' DA';
        this.elements.resteAPayer.textContent = resteAPayer.toFixed(2) + ' DA';
        
        if(this.state.methode_paiement === 'Credit' || this.state.methode_paiement === 'Paiement a la livraison') {
            this.elements.montantPayeInput.value = "0.00";
            this.state.montant_paye = 0;
        } else {
            this.elements.montantPayeInput.value = resteAPayer.toFixed(2);
            this.state.montant_paye = resteAPayer;
        }
    },
    
    prepopulateFromDevis() {
        const devisDataElement = document.getElementById('devis-data');
        if (!devisDataElement) return;
        try {
            const data = JSON.parse(devisDataElement.textContent);
            if (data.devis && data.devis.client_id) {
                this.selectClient({ id: data.devis.client_id, nom_raison_sociale: data.devis.nom_raison_sociale });
            }
            if (data.lignes && data.lignes.length > 0) {
                this.state.lignes = data.lignes.map(l => ({
                    id: l.article_id, designation: l.designation, quantite: parseInt(l.quantite),
                    prix_vente_ht: parseFloat(l.prix_unitaire_ht), tva_taux: parseFloat(l.taux_tva), prix_achat_ht: parseFloat(l.cout_unitaire_ht) || 0
                }));
            }
            this.state.remise = parseFloat(data.devis.montant_remise) || 0;
            this.elements.remiseInput.value = this.state.remise.toFixed(2);
            this.render();
        } catch (e) { console.error("Erreur de pré-remplissage:", e); }
    },
    
    async handleSubmit(e) {
        e.preventDefault();
        if(!this.state.client && this.state.methode_paiement !== 'Especes') { alert("Veuillez sélectionner un client pour ce type de paiement."); return; }
        if(this.state.lignes.length === 0) { alert("Veuillez ajouter au moins un article."); return; }
        
        const btn = this.elements.form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Enregistrement...';
        
        const devisIdElement = document.getElementById('devis_id');
        const devis_id = devisIdElement ? devisIdElement.value : null;

        this.state.reference_paiement = this.elements.referencePaiement.value;
        const dataToSend = {
            devis_id: devis_id,
            client_id: this.state.client ? this.state.client.id : null,
            lignes: this.state.lignes.map(l => ({
                article_id: l.id, designation: l.designation, quantite: l.quantite,
                prix_unitaire_ht: l.prix_vente_ht, cout_unitaire_ht: l.prix_achat_ht, taux_tva: l.tva_taux
            })),
            remise: this.state.remise,
            credit_utilise: this.state.credit_utilise,
            methode_paiement: this.state.methode_paiement,
            montant_paye: this.state.montant_paye,
            reference_paiement: this.state.reference_paiement,
            cout_livraison: this.state.cout_livraison,
            avec_livraison: this.state.avec_livraison,
            notes: ''
        };
        
        try {
            const response = await fetch('/factures/enregistrer', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify(dataToSend)
            });
            const result = await response.json();
            if (result.success) {
                window.location.href = `/factures/voir/${result.facture_id}`;
            } else {
                alert('Erreur: ' + (result.message || 'Une erreur inconnue est survenue.'));
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer la Facture';
            }
        } catch(err) {
            alert('Erreur de connexion. Veuillez réessayer.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer la Facture';
        }
    }
};

FactureApp.init();
});
</script>
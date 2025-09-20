<?php 
// /app/views/achats/creer.php
$taux_tva_achat_defaut = $data['parametres']['taux_tva_defaut_achat'] ?? 19;
?>
<div class="container-fluid py-4" id="commande-app" data-taux-tva-achat-defaut="<?= htmlspecialchars($taux_tva_achat_defaut) ?>">
    <form id="form-creer-commande" novalidate>
         <?php // AJOUTEZ CE BLOC PHP
    if (!empty($data['data_devis'])): ?>
        <script id="devis-data" type="application/json">
            <?= json_encode($data['data_devis']); ?>
        </script>
    <?php endif; ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><span class="material-icons me-2">add_shopping_cart</span> <?= htmlspecialchars($data['titre']); ?></h2>
            <button type="submit" class="btn btn-success btn-lg"><i class="material-icons me-1">save</i> Enregistrer</button>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <input type="text" id="article-search-input" class="form-control form-control-lg" placeholder="Rechercher un article par nom ou code...">
                        <div id="article-search-results" class="list-group position-absolute" style="z-index:1000; width: calc(100% - 2rem);"></div>
                    </div>
                </div>
                <div class="card">
                     <div class="card-header"><h4>Détails de la Commande</h4></div>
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
                            <tbody id="lignes-commande">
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
                        <div id="selected-fournisseur-info" style="display:none;"></div>
                        <div id="fournisseur-search-container">
                            <input type="text" id="fournisseur-search-input" class="form-control" placeholder="Rechercher un fournisseur..." required>
                            <div id="fournisseur-search-results" class="list-group mt-1 position-absolute" style="z-index:1000; width: calc(100% - 2rem);"></div>
                        </div>
                    </div>
                </div>
                <div class="card sticky-top" style="top: 1rem;">
                     <div class="card-header"><h4><i class="material-icons me-2">receipt</i> Résumé & Paiement</h4></div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="est-taxable-switch">
                            <label class="form-check-label" for="est-taxable-switch"><strong>Appliquer la TVA</strong></label>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Total HT</span><span id="total-ht">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Total TVA</span><span id="total-tva">0.00 DA</span></div>
                        <div class="d-flex justify-content-between"><span>Timbre Fiscal</span><span id="total-timbre">0.00 DA</span></div>
                        <div class="d-flex justify-content-between h4 mt-2"><span>TOTAL TTC</span><span id="total-ttc" class="fw-bolder">0.00 DA</span></div>
                        
                        <div id="credit-usage-container" class="alert alert-info mt-3 p-2" style="display: none;">
                             <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="use-credit-checkbox"><label for="use-credit-checkbox">Utiliser crédit fournisseur</label></div>
                            <div class="text-end">Crédit: <strong id="available-credit">0.00 DA</strong></div>
                        </div>

                        <div class="d-flex justify-content-between h5 text-success mt-2"><span>RESTE À PAYER</span><span id="reste-a-payer" class="fw-bolder">0.00 DA</span></div>
                        <hr>
                        <div class="form-group mb-2">
                            <label class="form-label fw-bold">Méthode de Paiement</label>
                            <select id="methode_paiement" class="form-select">
                                <option value="A Terme">À Terme</option>
                                <option value="Especes">Espèces</option>
                                <option value="Virement">Virement</option>
                            </select>
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label fw-bold">Montant Payé (Avance)</label>
                            <input type="number" id="montant_paye" value="0.00" class="form-control">
                        </div>
                         <div id="champ-reference" class="form-group" style="display:none;">
                            <label class="form-label fw-bold">Référence</label>
                            <input type="text" id="reference_paiement" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
const CommandeApp = {
    // --- ÉTAT DE L'APPLICATION ---
    state: {
        lignes: [],
        fournisseur: null,
        est_taxable: false,
        methode_paiement: 'A Terme',
        montant_paye: 0,
        reference_paiement: '',
        credit_utilise: 0,
        utiliser_credit: false
    },

    // --- INITIALISATION ---
    init() {
        this.taux_tva_defaut = parseFloat(document.getElementById('commande-app').dataset.tauxTvaAchatDefaut) || 19;
        this.bindElements();
        this.bindEvents();
        this.prepopulateFromDevis(); // NOUVEL APPEL DE FONCTION
        this.updateTotals(); // Calcul initial
    },

     // AJOUTEZ CETTE NOUVELLE MÉTHODE DANS L'OBJET CommandeApp
    prepopulateFromDevis() {
        const devisDataElement = document.getElementById('devis-data');
        if (!devisDataElement) return; // Si pas de données, on ne fait rien

        const devisData = JSON.parse(devisDataElement.textContent);

        // 1. Pré-remplir le fournisseur
        if (devisData.fournisseur) {
            this.selectFournisseur(devisData.fournisseur);
        }

        // 2. Pré-remplir les lignes d'articles
        if (devisData.lignes && devisData.lignes.length > 0) {
            this.state.lignes = devisData.lignes; // Pas besoin de mapper, la structure est déjà bonne
            this.render(); // Redessiner le tableau
        }
        
        // 3. Pré-remplir la case TVA
        if (devisData.est_taxable) {
            this.state.est_taxable = true;
            this.elements.estTaxableSwitch.checked = true;
        }

        // 4. Pré-remplir le champ "notes" s'il existe (à ajouter au HTML si besoin)
        // if (devisData.notes && this.elements.notesTextarea) {
        //     this.elements.notesTextarea.value = devisData.notes;
        // }
    },

    
    bindElements() {
        this.elements = {
            articleSearchInput: document.getElementById('article-search-input'), articleSearchResults: document.getElementById('article-search-results'),
            lignesTbody: document.getElementById('lignes-commande'), placeholderLigne: document.getElementById('placeholder-ligne-vide'),
            fournisseurSearchInput: document.getElementById('fournisseur-search-input'), fournisseurSearchResults: document.getElementById('fournisseur-search-results'),
            selectedFournisseurInfo: document.getElementById('selected-fournisseur-info'), fournisseurSearchContainer: document.getElementById('fournisseur-search-container'),
            estTaxableSwitch: document.getElementById('est-taxable-switch'), totalHt: document.getElementById('total-ht'),
            totalTva: document.getElementById('total-tva'), totalTimbre: document.getElementById('total-timbre'), totalTtc: document.getElementById('total-ttc'),
            creditContainer: document.getElementById('credit-usage-container'), availableCredit: document.getElementById('available-credit'),
            useCreditCheckbox: document.getElementById('use-credit-checkbox'), resteAPayer: document.getElementById('reste-a-payer'),
            methodePaiement: document.getElementById('methode_paiement'), montantPayeInput: document.getElementById('montant_paye'),
            champReference: document.getElementById('champ-reference'), referencePaiement: document.getElementById('reference_paiement'),
            form: document.getElementById('form-creer-commande')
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
        this.elements.lignesTbody.addEventListener('click', e => { const btn = e.target.closest('.btn-remove-ligne'); if (btn) this.removeLigne(btn.dataset.id); });
        this.elements.estTaxableSwitch.addEventListener('change', e => { this.state.est_taxable = e.target.checked; this.updateTotals(); });
        this.elements.useCreditCheckbox.addEventListener('change', e => { this.state.utiliser_credit = e.target.checked; this.updateTotals(); });
        this.elements.methodePaiement.addEventListener('change', e => this.updateMethodePaiement(e.target.value));
        this.elements.montantPayeInput.addEventListener('input', e => { this.state.montant_paye = parseFloat(e.target.value) || 0; });
        this.elements.form.addEventListener('submit', e => this.handleSubmit(e));
    },
    
    // --- LOGIQUE MÉTIER ---
    
    calculerDroitDeTimbreJS(montant) {
        if (montant <= 300) return 0.00;
        const tranches = Math.ceil(montant / 100); let droit = 0;
        if (montant > 300 && montant <= 30000) droit = tranches * 1;
        else if (montant > 30000 && montant <= 100000) droit = tranches * 1.5;
        else droit = tranches * 2;
        if (droit > 0 && droit < 5) return 5.00;
        return Math.round(droit * 100) / 100;
    },

    async searchArticles(query) {
        if (query.length < 2) { this.elements.articleSearchResults.innerHTML = ''; return; }
        try {
            const response = await fetch(`/achats/api_search_articles?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            if (data.success) {
                this.elements.articleSearchResults.innerHTML = data.articles.map(a => `<a href="#" class="list-group-item list-group-item-action" data-article='${JSON.stringify(a)}'>${a.designation}</a>`).join('');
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
    
     // MODIFIÉ: Gère l'affichage du crédit fournisseur
    selectFournisseur(fournisseur) {
        this.state.fournisseur = fournisseur;
        this.elements.selectedFournisseurInfo.innerHTML = `<div class="alert alert-success p-2 d-flex justify-content-between align-items-center">
            <span>Fournisseur: <strong>${fournisseur.nom_raison_sociale}</strong></span>
            <button type="button" class="btn-close" id="remove-fournisseur-btn"></button>
        </div>`;
        this.elements.selectedFournisseurInfo.style.display = 'block';
        this.elements.fournisseurSearchContainer.style.display = 'none';
        document.getElementById('remove-fournisseur-btn').addEventListener('click', () => this.resetFournisseur());

        // Un crédit fournisseur est un solde POSITIF (l'entreprise nous doit de l'argent)
        if (this.state.fournisseur.solde_credit > 0) {
            this.elements.availableCredit.textContent = `${parseFloat(this.state.fournisseur.solde_credit).toFixed(2)} DA`;
            this.elements.creditContainer.style.display = 'block';
        }
    },

    resetFournisseur() {
        this.state.fournisseur = null;
        this.state.utiliser_credit = false;
        this.elements.useCreditCheckbox.checked = false;
        this.elements.creditContainer.style.display = 'none';
        this.elements.selectedFournisseurInfo.style.display = 'none';
        this.elements.fournisseurSearchContainer.style.display = 'block';
        this.elements.fournisseurSearchInput.value = '';
        this.updateTotals();
    },

    addLigne(article) {
        const existing = this.state.lignes.find(l => l.id === article.id);
        if(existing) {
            existing.quantite++;
        } else {
            this.state.lignes.push({ id: article.id, designation: article.designation, quantite: 1, prix_achat: parseFloat(article.prix_achat_ht || 0) });
        }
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
            const totalLigneElement = rowElement.querySelector('.total-ligne-ht');
            if (totalLigneElement) {
                totalLigneElement.textContent = (qte * prix).toFixed(2);
            }
            this.updateTotals();
        }
    },
    
    updateMethodePaiement(methode) {
        this.state.methode_paiement = methode;
        this.elements.champReference.style.display = (methode === 'Virement') ? 'block' : 'none';
        this.updateTotals();
    },

    // --- RENDU ET CALCULS ---
    render() {
        if (this.state.lignes.length === 0) {
            this.elements.lignesTbody.innerHTML = '';
            this.elements.lignesTbody.appendChild(this.elements.placeholderLigne);
            this.elements.placeholderLigne.style.display = 'table-row';
        } else {
            this.elements.placeholderLigne.style.display = 'none';
            this.elements.lignesTbody.innerHTML = this.state.lignes.map(ligne => `
                <tr data-ligne-id="${ligne.id}">
                    <td>${ligne.designation}</td>
                    <td><input type="number" class="form-control qte-input" data-id="${ligne.id}" value="${ligne.quantite}" min="1"></td>
                    <td class="text-end"><input type="text" inputmode="decimal" class="form-control text-end prix-input" data-id="${ligne.id}" value="${parseFloat(ligne.prix_achat || 0).toFixed(2)}"></td>
                    <td class="text-end fw-bold"><span class="total-ligne-ht">${(ligne.quantite * (ligne.prix_achat || 0)).toFixed(2)}</span> DA</td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove-ligne" data-id="${ligne.id}"><i class="material-icons">close</i></button></td>
                </tr>
            `).join('');
        }
    },
   updateTotals() {
        let sousTotalHt = this.state.lignes.reduce((sum, l) => sum + ((l.prix_achat || 0) * l.quantite), 0);
        let tva = this.state.est_taxable ? sousTotalHt * (this.taux_tva_defaut / 100) : 0;
        let totalAvantTimbre = sousTotalHt + tva;
        let timbre = (this.state.methode_paiement === 'Especes' && typeof this.calculerDroitDeTimbreJS === 'function') ? this.calculerDroitDeTimbreJS(totalAvantTimbre) : 0;
        let totalTtc = totalAvantTimbre + timbre;
        
        let creditDispo = (this.state.fournisseur && this.state.fournisseur.solde_credit > 0) ? parseFloat(this.state.fournisseur.solde_credit) : 0;
        this.state.credit_utilise = this.state.utiliser_credit ? Math.min(totalTtc, creditDispo) : 0;
        
        let resteAPayer = totalTtc - this.state.credit_utilise;

        this.elements.totalHt.textContent = sousTotalHt.toFixed(2) + ' DA';
        this.elements.totalTva.textContent = tva.toFixed(2) + ' DA';
        this.elements.totalTimbre.textContent = timbre.toFixed(2) + ' DA';
        this.elements.totalTtc.textContent = totalTtc.toFixed(2) + ' DA';
        this.elements.resteAPayer.textContent = resteAPayer.toFixed(2) + ' DA';
    },
    
    // --- SOUMISSION DU FORMULAIRE ---
   async handleSubmit(e) {
        e.preventDefault();
        if(!this.state.fournisseur) { alert("Veuillez sélectionner un fournisseur."); return; }
        if(this.state.lignes.length === 0) { alert("Veuillez ajouter au moins un article."); return; }
        
        const btn = this.elements.form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Enregistrement...';

        const dataToSend = {
            fournisseur_id: this.state.fournisseur.id,
            lignes: this.state.lignes.map(l => ({ id: l.id, designation: l.designation, quantite: l.quantite, prix_achat: l.prix_achat })),
            est_taxable: this.state.est_taxable,
            credit_utilise: this.state.credit_utilise,
            methode_paiement: this.state.methode_paiement,
            montant_paye: this.state.montant_paye,
            reference_paiement: this.elements.referencePaiement.value,
            notes: ''
        };
        
         try {
            const response = await fetch('/achats/enregistrer', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify(dataToSend)
            });
            const result = await response.json();
            if (result.success) {
                window.location.href = `/achats/voir/${result.commande_id}`;
            } else {
                alert('Erreur: ' + (result.message || 'Une erreur est survenue.'));
                btn.disabled = false;
                btn.innerHTML = '<i class="material-icons me-1">save</i> Enregistrer';
            }
        } catch(err) {
            console.error("Submit Error:", err);
            alert('Erreur de connexion.');
            btn.disabled = false;
            btn.innerHTML = '<i class="material-icons me-1">save</i> Enregistrer';
        }
    
    }
};
CommandeApp.init();
});
</script>
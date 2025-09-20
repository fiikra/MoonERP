<div id="transfertApp" class="container-fluid py-4">
    <h2>Effectuer un Transfert de Stock</h2>
    
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">De l'emplacement (Source)</label>
                    <select v-model="source_id" class="form-select">
                        <option v-for="emp in emplacements" :value="emp.id">{{ emp.nom }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Vers l'emplacement (Destination)</label>
                    <select v-model="dest_id" class="form-select">
                         <option v-for="emp in filteredDestinations" :value="emp.id">{{ emp.nom }}</option>
                    </select>
                </div>
            </div>
            
            <hr class="my-4">

            <div class="mb-3">
                <label class="form-label">Rechercher un article</label>
                <input type="text" v-model="searchQuery" @input="searchArticles" class="form-control" placeholder="Taper le nom ou la référence...">
                <ul v-if="searchResults.length" class="list-group">
                    <li v-for="art in searchResults" @click="addArticle(art)" class="list-group-item list-group-item-action">{{ art.designation }} (Réf: {{ art.reference }})</li>
                </ul>
            </div>

            <table class="table">
                <thead><tr><th>Article</th><th>Quantité</th><th>Action</th></tr></thead>
                <tbody>
                    <tr v-for="(line, index) in lignes">
                        <td>{{ line.designation }}</td>
                        <td><input type="number" v-model.number="line.quantite" class="form-control" min="1"></td>
                        <td><button @click="removeArticle(index)" class="btn btn-danger btn-sm">X</button></td>
                    </tr>
                </tbody>
            </table>

            <div class="text-end">
                <button @click="submitTransfert" class="btn btn-primary btn-lg" :disabled="!canSubmit">Enregistrer le Transfert</button>
            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/vue@3"></script>
<script>
Vue.createApp({
    data() {
        return {
            emplacements: <?= json_encode($data['emplacements'] ?? []) ?>,
            source_id: null,
            dest_id: null,
            searchQuery: '',
            searchResults: [],
            lignes: [],
            searchTimeout: null // Pour le debounce
        }
    },
    mounted() {
        const urlParams = new URLSearchParams(window.location.search);
        const articleId = urlParams.get('article_id');
        const articleDesignation = urlParams.get('article_designation');

        if (articleId && articleDesignation) {
            this.addArticle({ id: articleId, designation: articleDesignation });
        }
    },
    computed: {
        filteredDestinations() {
            return this.emplacements.filter(e => e.id !== this.source_id);
        },
        canSubmit() {
            return this.source_id && this.dest_id && this.lignes.length > 0 && this.lignes.every(l => l.quantite > 0);
        }
    },
    methods: {
        // --- MÉTHODE DE RECHERCHE MISE À JOUR ---
        searchArticles() {
            // Annuler la recherche précédente pour éviter les requêtes inutiles
            clearTimeout(this.searchTimeout);

            if (this.searchQuery.length < 2) {
                this.searchResults = [];
                return;
            }

            // Lancer la recherche après 300ms d'inactivité
            this.searchTimeout = setTimeout(async () => {
                try {
                    const response = await fetch(`/stock/api_rechercher_articles?q=${encodeURIComponent(this.searchQuery)}`);
                    const data = await response.json();
                    this.searchResults = data.articles;
                } catch (error) {
                    console.error("Erreur lors de la recherche:", error);
                }
            }, 300);
        },
        
        addArticle(article) {
            const existing = this.lignes.find(line => line.id === article.id);
            if (!existing) {
                this.lignes.push({
                    id: article.id,
                    designation: article.designation,
                    quantite: 1
                });
            }
            this.searchQuery = '';
            this.searchResults = [];
        },
        removeArticle(index) {
            this.lignes.splice(index, 1);
        },
        async submitTransfert() {
            if (!this.canSubmit) return;
            
            try {
                const response = await fetch('/stock/enregistrerTransfert', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        emplacement_source_id: this.source_id,
                        emplacement_dest_id: this.dest_id,
                        lignes: this.lignes,
                        notes: '' // Ajouter un champ de notes si nécessaire
                    })
                });
                const data = await response.json();
                if (response.ok) {
                    alert('Transfert enregistré avec succès !');
                    // Optionnel : rediriger ou imprimer le bon de transfert
                    // window.location.href = '/stock/imprimerTransfert/' + data.transfert_id;
                    window.location.reload(); // Recharger la page
                } else {
                    throw new Error(data.message || 'Une erreur est survenue.');
                }
            } catch (error) {
                alert('Erreur: ' + error.message);
            }
        }
    }
}).mount('#transfertApp');
</script>
<?php $stats = $data['stats']; ?>

<div class="container-fluid py-4">
    <div class="row">
          <div class="row mt-4">
         <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Accès Rapides</h6>
                </div>
                <div class="card-body">
                    <?php if (Auth::can('pos_utiliser')): ?><a href="/pos" class="btn btn-lg btn-primary m-1"><i class="bi bi-cart-plus-fill me-2"></i>Nouvelle Vente (POS)</a><?php endif; ?>
                    <?php if (Auth::can('factures_creer')): ?><a href="/factures/creer" class="btn btn-light m-1">Nouvelle Facture</a><?php endif; ?>
                    <?php if (Auth::can('articles_gerer')): ?><a href="/articles/creer" class="btn btn-light m-1">Nouvel Article</a><?php endif; ?>
                    <?php if (Auth::can('tiers_gerer')): ?><a href="/tiers/creer" class="btn btn-light m-1">Nouveau Client</a><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
            <h4 class="mb-3">Situation Financière Globale</h4>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">CA du Jour</p>
                            <h5 class="font-weight-bolder mb-0"><?= number_format($stats['ca_jour'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle">
                            <i class="bi bi-cash-coin text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Ventes du Jour</p>
                            <h5 class="font-weight-bolder mb-0"><?= $stats['ventes_jour'] ?></h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-danger shadow-danger text-center rounded-circle">
                            <i class="bi bi-receipt text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Bénéfice du Jour</p>
                            <h5 class="font-weight-bolder mb-0"><?= number_format($stats['benefice_jour'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle">
                            <i class="bi bi-graph-up-arrow text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Livraisons en Attente</p>
                            <h5 class="font-weight-bolder mb-0"><?= $stats['livraisons_attente'] ?></h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-warning shadow-warning text-center rounded-circle">
                            <i class="bi bi-truck text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
   

    <div class="row mt-4">
        
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Dettes Clients (Créances)</p>
                            <h5 class="font-weight-bolder mb-0 text-danger"><?= number_format($stats['dette_clients'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-danger shadow-danger text-center rounded-circle">
                            <i class="bi bi-arrow-up-right-circle-fill text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Crédits Clients (Avoirs)</p>
                            <h5 class="font-weight-bolder mb-0 text-success"><?= number_format($stats['credit_clients'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle">
                           <i class="bi bi-arrow-down-left-circle-fill text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                     <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Dettes Fournisseurs</p>
                            <h5 class="font-weight-bolder mb-0 text-danger"><?= number_format($stats['dette_fournisseurs'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-warning shadow-warning text-center rounded-circle">
                           <i class="bi bi-building-down text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Crédits Fournisseurs</p>
                            <h5 class="font-weight-bolder mb-0 text-success"><?= number_format($stats['credit_fournisseurs'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-info shadow-info text-center rounded-circle">
                           <i class="bi bi-building-up text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">CA du Mois</p>
                            <h5 class="font-weight-bolder mb-0"><?= number_format($stats['ca_mois'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle">
                            <i class="bi bi-calendar-month text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Ventes du Mois</p>
                            <h5 class="font-weight-bolder mb-0"><?= $stats['ventes_mois'] ?></h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-danger shadow-danger text-center rounded-circle">
                             <i class="bi bi-bar-chart-line-fill text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Bénéfice du Mois</p>
                            <h5 class="font-weight-bolder mb-0"><?= number_format($stats['benefice_mois'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle">
                            <i class="bi bi-reception-4 text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8"><div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Dette Clients Totale</p>
                            <h5 class="font-weight-bolder mb-0"><?= number_format($stats['dette_clients'], 2, ',', ' ') ?> DA</h5>
                        </div></div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-warning shadow-warning text-center rounded-circle">
                           <i class="bi bi-person-exclamation text-lg opacity-10"></i>
                        </div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

  
</div>
<?php $stats = $data['stats']; ?>

<div class="container-fluid py-4">
    <div class="row">
        </div>

    <div class="row mt-4">
        <div class="col-lg-7 mb-lg-0 mb-4">
            <div class="card z-index-2 h-100">
                <div class="card-header pb-0 pt-3 bg-transparent">
                    <h6 class="text-capitalize">Aperçu des ventes (7 derniers jours)</h6>
                </div>
                <div class="card-body p-3">
                    <div class="chart">
                        <canvas id="salesChart" class="chart-canvas" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header pb-0 p-3">
                    <h6 class="mb-0">Performance Vendeurs (Mois en cours)</h6>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group">
                        <?php foreach($data['kpi_vendeurs'] as $vendeur): ?>
                        <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg">
                            <div class="d-flex align-items-center">
                                <div class="icon icon-shape icon-sm me-3 bg-gradient-dark shadow text-center">
                                    <i class="bi bi-person-fill text-white opacity-10"></i>
                                </div>
                                <div class="d-flex flex-column">
                                    <h6 class="mb-1 text-dark text-sm"><?= htmlspecialchars($vendeur['nom_complet']) ?></h6>
                                    <span class="text-xs"><?= $vendeur['nombre_ventes'] ?> ventes, Panier moyen: <?= number_format($vendeur['panier_moyen'], 0) ?> DA</span>
                                </div>
                            </div>
                            <div class="d-flex">
                                <button class="btn btn-link btn-icon-only btn-rounded btn-sm text-dark icon-move-right my-auto"><?= number_format($vendeur['chiffre_affaires'], 0) ?> DA</button>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header pb-0 p-3">
                    <h6 class="mb-0">Dernières Ventes</h6>
                </div>
                <div class="card-body p-3">
                     <ul class="list-group">
                        <?php foreach($data['dernieres_ventes'] as $vente): ?>
                        <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg">
                             <div class="d-flex flex-column">
                                <h6 class="mb-1 text-dark font-weight-bold text-sm"><?= htmlspecialchars($vente['numero_facture']) ?></h6>
                                <span class="text-xs"><?= htmlspecialchars($vente['client_nom'] ?? 'Vente au comptoir') ?></span>
                            </div>
                            <div class="d-flex align-items-center text-success text-gradient text-sm font-weight-bolder">
                                + <?= number_format($vente['montant_ttc'], 2) ?> DA
                            </div>
                        </li>
                        <?php endforeach; ?>
                     </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Préparation des données du graphique
    const salesData = <?= json_encode($data['ventes_graph_data']) ?>;
    const labels = salesData.map(item => new Date(item.jour).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }));
    const dataPoints = salesData.map(item => item.total_ventes);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Chiffre d\'Affaires',
                tension: 0.4,
                borderWidth: 3,
                borderColor: "#ff0080",
                backgroundColor: 'rgba(255, 0, 128, 0.1)',
                fill: true,
                data: dataPoints,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>
<style>
/* Styles inspirés de Material Dashboard */
.card { position: relative; display: flex; flex-direction: column; min-width: 0; word-wrap: break-word; background-color: #fff; background-clip: border-box; border: 0 solid rgba(0,0,0,.125); border-radius: .75rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,.1),0 2px 4px -1px rgba(0,0,0,.06); }
.card-body { padding: 1.5rem; }
.font-weight-bold { font-weight: 600!important; }
.font-weight-bolder { font-weight: 700!important; }
.text-sm { font-size: .875rem!important; }
.text-uppercase { text-transform: uppercase!important; }
.icon { display: inline-block; width: 3rem; height: 3rem; }
.icon-shape { display: flex; align-items: center; justify-content: center; }
.bg-gradient-primary { background-image: linear-gradient(310deg,#7928ca,#ff0080); }
.bg-gradient-danger { background-image: linear-gradient(310deg,#f5365c,#f56036); }
.bg-gradient-success { background-image: linear-gradient(310deg,#2dce89,#2dcecc); }
.bg-gradient-warning { background-image: linear-gradient(310deg,#fb6340,#fbb140); }
.shadow-primary { box-shadow: 0 4px 20px 0 rgba(0,0,0,.14),0 7px 10px -5px rgba(233,30,99,.4)!important; }
.shadow-danger { box-shadow: 0 4px 20px 0 rgba(0,0,0,.14),0 7px 10px -5px rgba(244,67,54,.4)!important; }
.shadow-success { box-shadow: 0 4px 20px 0 rgba(0,0,0,.14),0 7px 10px -5px rgba(76,175,80,.4)!important; }
.shadow-warning { box-shadow: 0 4px 20px 0 rgba(0,0,0,.14),0 7px 10px -5px rgba(255,152,0,.4)!important; }
.text-lg { font-size: 1.25rem!important; }
.opacity-10 { opacity: 1!important; color: white !important; }

/* Styles inspirés de Material Dashboard */
.card { position: relative; display: flex; flex-direction: column; min-width: 0; word-wrap: break-word; background-color: #fff; background-clip: border-box; border: 0 solid rgba(0,0,0,.125); border-radius: .75rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,.1),0 2px 4px -1px rgba(0,0,0,.06); }
.card-body { padding: 1.5rem; }
.font-weight-bold { font-weight: 600!important; }
.font-weight-bolder { font-weight: 700!important; }
.text-sm { font-size: .875rem!important; }
.text-xs { font-size: .75rem!important; }
.text-uppercase { text-transform: uppercase!important; }
.icon { display: inline-block; width: 3rem; height: 3rem; }
.icon-sm { width: 2rem; height: 2rem; }
.icon-shape { display: flex; align-items: center; justify-content: center; }
.bg-gradient-primary { background-image: linear-gradient(310deg,#7928ca,#ff0080); }
.bg-gradient-dark { background-image: linear-gradient(310deg,#212229,#212529); }
.text-lg { font-size: 1.25rem!important; }
.opacity-10 { opacity: 1!important; color: white !important; }
.chart { min-height: 300px; }
.list-group-item { border-color: #f0f2f5 !important; }

</style>

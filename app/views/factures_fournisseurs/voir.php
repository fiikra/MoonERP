<?php
// --- NOTE: Assurez-vous que le contrôleur passe maintenant $data['paiements'] à cette vue ---
$facture = $data['facture'];
$avoirs = $data['avoirs'];
$paiements = $data['paiements'] ?? []; // Extraction de la nouvelle variable des paiements

// --- BLOC DE CALCUL FINANCIER ---
// 1. Calculer le total déjà payé (paiements sur facture + avance sur commande)
$total_deja_paye = ($facture['montant_paye'] ?? 0) + ($facture['montant_avance'] ?? 0);

// 2. Calculer le solde net en tenant compte des avoirs
$solde_apres_avoirs = ($facture['montant_ttc'] ?? 0) - ($facture['avoirs_total'] ?? 0);

// 3. Calculer le reste final à payer
$reste_a_payer = $solde_apres_avoirs - $total_deja_paye;
// S'assurer que le reste n'est pas négatif (cas d'un trop-perçu)
if ($reste_a_payer < 0) {
    $reste_a_payer = 0;
}

// 4. Déterminer le statut financier réel
$statut_financier = 'Non Payée';
if ($total_deja_paye > 0) {
    // Utiliser une marge de 0.01 pour les comparaisons de nombres à virgule
    if ($total_deja_paye >= ($solde_apres_avoirs - 0.01)) {
        $statut_financier = 'Payée';
    } else {
        $statut_financier = 'Payée Partiellement';
    }
}
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="material-icons me-2">visibility</i><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Fournisseur : <strong><?= htmlspecialchars($facture['fournisseur_nom']); ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="/facturesfournisseurs" class="btn btn-secondary"><i class="material-icons me-1">arrow_back</i> Retour</a>

            <?php if ($facture['statut'] == 'Non Vérifiée'): ?>
                <a href="/facturesfournisseurs/verifier/<?= $facture['id']; ?>" class="btn btn-primary"><i class="material-icons me-1">check</i> Vérifier</a>
            <?php endif; ?>

            <?php // --- CONDITION MODIFIÉE : Le bouton s'affiche seulement s'il reste de l'argent à payer ---
            if ($facture['statut'] != 'Non Vérifiée' && $reste_a_payer > 0): ?>
                <a href="/paiementsfournisseurs/creer/<?= $facture['id']; ?>" class="btn btn-success"><i class="material-icons me-1">payment</i> Enregistrer un Paiement</a>
            <?php endif; ?>

            <?php // Le bouton "Créer Avoir" s'affiche si la facture est vérifiée et n'est pas totalement couverte par des avoirs
            if ($facture['statut'] != 'Non Vérifiée' && $facture['montant_ttc'] > ($facture['avoirs_total'] ?? 0)): ?>
                <a href="/avoirsfournisseurs/creer/<?= $facture['id']; ?>" class="btn btn-warning"><i class="material-icons me-1">receipt_long</i> Créer Avoir</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header"><h4 class="mb-0">Informations Générales</h4></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Commande d'origine :</strong> <a href="/achats/voir/<?= $facture['commande_id']; ?>"><?= htmlspecialchars($facture['numero_commande']); ?></a></li>
                    <li class="list-group-item"><strong>Date Facture :</strong> <?= date('d/m/Y', strtotime($facture['date_facture'])); ?></li>
                    <li class="list-group-item"><strong>Date d'Échéance :</strong> <?= $facture['date_echeance'] ? date('d/m/Y', strtotime($facture['date_echeance'])) : 'N/A'; ?></li>
                    <li class="list-group-item"><strong>Statut Administratif :</strong> <span class="badge bg-secondary"><?= htmlspecialchars($facture['statut']); ?></span></li>
                    <li class="list-group-item"><strong>Statut Financier :</strong>
                        <span class="badge <?php
                                switch($statut_financier) {
                                    case 'Payée': echo 'bg-success'; break;
                                    case 'Payée Partiellement': echo 'bg-info'; break;
                                    default: echo 'bg-danger';
                                }
                            ?>">
                            <?= $statut_financier; ?>
                        </span>
                    </li>
                </ul>
            </div>
            <div class="card">
                 <div class="card-header"><h4 class="mb-0">Document PDF</h4></div>
                 <div class="card-body p-0" style="height: 500px;">
                    <iframe src="/facturesfournisseurs/voir_pdf/<?= $facture['id']; ?>" width="100%" height="100%" frameborder="0"></iframe>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header"><h4 class="mb-0">Détails Financiers</h4></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span>Montant HT :</span> <span><?= number_format($facture['montant_ht'], 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Montant TVA :</span> <span><?= number_format($facture['montant_tva'], 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Montant Timbre :</span> <span><?= number_format($facture['montant_timbre'], 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <strong>Total TTC Facture :</strong> 
                        <strong class="text-primary"><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between"><span>Total Avoirs :</span> <span class="text-danger">- <?= number_format($facture['avoirs_total'] ?? 0, 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between">
                        <strong>Solde après Avoirs :</strong> 
                        <strong><?= number_format($solde_apres_avoirs, 2, ',', ' '); ?> DA</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between"><span>Avance sur commande :</span> <span class="text-info">- <?= number_format($facture['montant_avance'] ?? 0, 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Paiements effectués :</span> <span class="text-info">- <?= number_format($facture['montant_paye'] ?? 0, 2, ',', ' '); ?> DA</span></li>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <strong class="h5">Reste à Payer :</strong> 
                        <strong class="h5 text-success"><?= number_format($reste_a_payer, 2, ',', ' '); ?> DA</strong>
                    </li>
                </ul>
            </div>

            <?php if (!empty($paiements)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="mb-0">Historique des Paiements</h4>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Méthode</th>
                                <th class="text-end">Montant</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($paiements as $paiement): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($paiement['date_paiement'])); ?></td>
                                    <td><?= htmlspecialchars($paiement['methode_paiement']); ?></td>
                                    <td class="text-end text-info"><?= number_format($paiement['montant'], 2, ',', ' '); ?> DA</td>
                                    <td class="text-center"><a href="/paiementsfournisseurs/voir/<?= $paiement['id']; ?>" class="btn btn-sm btn-outline-secondary py-0">Détails</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!empty($avoirs)): ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Avoirs Associés</h4>
                    <a href="/avoirsfournisseurs/parFacture/<?= $facture['id']; ?>" class="btn btn-sm btn-outline-info">
                        <i class="material-icons me-1" style="font-size:1.2em;">list_alt</i>
                        Voir le relevé
                    </a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>N° Avoir</th><th>Date</th><th class="text-end">Montant</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach($avoirs as $avoir): ?>
                                <tr>
                                    <td><?= htmlspecialchars($avoir['numero_avoir']); ?></td>
                                    <td><?= date('d/m/Y', strtotime($avoir['date_avoir'])); ?></td>
                                    <td class="text-end text-danger">- <?= number_format($avoir['montant_ttc'], 2, ',', ' '); ?> DA</td>
                                    <td class="text-center"><a href="/avoirsfournisseurs/voir/<?= $avoir['id']; ?>" class="btn btn-sm btn-outline-secondary py-0">Détails</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
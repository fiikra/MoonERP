<?php 
// /app/views/tiers/voir.php
$tiers = $data['tiers']; 
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="bi bi-person-vcard me-2"></i><?= htmlspecialchars($data['titre']); ?></h2>
            <p class="text-muted mb-0">Consultez les détails, la situation financière et la performance de ce tiers.</p>
        </div>
        <div>
            <a href="/tiers" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
            <a href="/tiers/modifier/<?= $tiers['id']; ?>" class="btn btn-primary"><i class="bi bi-pencil-square"></i> Modifier</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-info-circle-fill me-2"></i> Détails du Tiers</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Type de tiers
                        <span class="badge fs-6 <?= $tiers['type'] == 'Client' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= htmlspecialchars($tiers['type']) ?></span>
                    </li>
                    <li class="list-group-item"><strong>Adresse :</strong><br><?= htmlspecialchars($tiers['adresse'] ?? 'Non renseignée') ?></li>
                    <li class="list-group-item"><strong>Téléphone :</strong> <?= htmlspecialchars($tiers['telephone'] ?? 'Non renseigné') ?></li>
                    <li class="list-group-item"><strong>Email :</strong> <?= htmlspecialchars($tiers['email'] ?? 'Non renseigné') ?></li>
                    
                    <li class="list-group-item list-group-item-secondary"><strong>Informations Fiscales :</strong></li>
                    
                    <li class="list-group-item"><strong>NIF :</strong> <span class="font-monospace"><?= htmlspecialchars($tiers['nif'] ?? 'N/A') ?></span></li>
                    <li class="list-group-item"><strong>RC :</strong> <span class="font-monospace"><?= htmlspecialchars($tiers['rc'] ?? 'N/A') ?></span></li>
                    <li class="list-group-item"><strong>NIS :</strong> <span class="font-monospace"><?= htmlspecialchars($tiers['nis'] ?? 'N/A') ?></span></li>
                    <li class="list-group-item"><strong>ART :</strong> <span class="font-monospace"><?= htmlspecialchars($tiers['art'] ?? 'N/A') ?></span></li>
                </ul>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-wallet2 me-2"></i> Situation Financière</h4>
                </div>
                <div class="card-body">
                    <?php if ($tiers['type'] == 'Client'): ?>
                        <div class="mb-3">
                            <h6 class="text-muted mb-0">Total Chiffre d'Affaires</h6>
                            <p class="fs-2 text-success fw-bolder mb-0"><?= number_format($data['total_operations'], 2, ',', ' '); ?> DA</p>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0">Solde (Notre créance)</h6>
                            <p class="fs-2 text-danger fw-bolder mb-0"><?= number_format($tiers['solde_credit'], 2, ',', ' '); ?> DA</p>
                        </div>
                    <?php elseif ($tiers['type'] == 'Fournisseur'): ?>
                         <div class="mb-3">
                            <h6 class="text-muted mb-0">Total des Achats</h6>
                            <p class="fs-2 text-primary fw-bolder mb-0"><?= number_format($data['total_operations'], 2, ',', ' '); ?> DA</p>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0">Solde (Notre dette)</h6>
                            <p class="fs-2 text-danger fw-bolder mb-0"><?= number_format($tiers['solde_credit'], 2, ',', ' '); ?> DA</p>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-grid">
                        <a href="/tiers/operations/<?= $tiers['id'] ?>" class="btn btn-outline-primary"><i class="bi bi-clock-history me-1"></i> Voir l'historique des opérations</a>
                    </div>
                </div>
            </div>

            <?php if ($tiers['type'] == 'Fournisseur'): ?>
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-graph-up-arrow me-2"></i> Performance & Conditions</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Conditions de paiement :</strong> <?= htmlspecialchars($tiers['conditions_paiement'] ?? 'Non définies') ?></li>
                    <li class="list-group-item"><strong>Délai de livraison moyen :</strong> <span class="fw-bold"><?= isset($tiers['delai_livraison_moyen_jours']) ? $tiers['delai_livraison_moyen_jours'] . ' jours' : 'Non calculé' ?></span></li>
                    <li class="list-group-item"><strong>Score de fiabilité :</strong> <span class="fw-bold"><?= isset($tiers['score_fiabilite']) ? number_format($tiers['score_fiabilite'], 2) . ' %' : 'Non calculé' ?></span></li>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($tiers['type'] == 'Client'): ?>
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-gem me-2"></i> Avantages Commerciaux</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Points de fidélité :</strong> <span class="fw-bold text-primary"><?= $tiers['points_fidelite'] ?? 0 ?> points</span></li>
                    <li class="list-group-item"><strong>Groupe de remise :</strong> <span class="badge bg-info text-dark"><?= htmlspecialchars($tiers['groupe_remise'] ?? 'Aucun') ?></span></li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
// On extrait l'objet principal pour un accès plus facile
$paiement = $data['paiement'];
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">
                <i class="material-icons me-2">receipt</i>
                Détails du Paiement #<?= htmlspecialchars($paiement['id']); ?>
            </h2>
            <p class="text-muted mb-0">
                Enregistré par : <strong><?= htmlspecialchars($paiement['utilisateur_nom']); ?></strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="/facturesfournisseurs/voir/<?= $paiement['facture_id']; ?>" class="btn btn-secondary">
                <i class="material-icons me-1">arrow_back</i> Retour à la Facture
            </a>
            </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Informations sur le Paiement</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <strong>Date du paiement :</strong>
                        <span><?= date('d/m/Y', strtotime($paiement['date_paiement'])); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <strong class="h5">Montant Payé :</strong>
                        <strong class="h5 text-success"><?= number_format($paiement['montant'], 2, ',', ' '); ?> DA</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <strong>Méthode de paiement :</strong>
                        <span class="badge bg-primary"><?= htmlspecialchars($paiement['methode_paiement']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <strong>Référence :</strong>
                        <span><?= !empty($paiement['reference_paiement']) ? htmlspecialchars($paiement['reference_paiement']) : 'N/A'; ?></span>
                    </li>
                    <li class="list-group-item">
                        <strong>Notes :</strong>
                        <p class="mb-0 mt-1 text-muted">
                            <?= !empty($paiement['notes']) ? nl2br(htmlspecialchars($paiement['notes'])) : 'Aucune note.'; ?>
                        </p>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Informations Associées</h4>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item">
                        <strong>Fournisseur :</strong>
                        <a href="/tiers/voir/<?= $paiement['fournisseur_id']; ?>" class="d-block stretched-link">
                            <?= htmlspecialchars($paiement['fournisseur_nom']); ?>
                        </a>
                    </li>
                    <li class="list-group-item">
                        <strong>Facture d'origine :</strong>
                        <a href="/facturesfournisseurs/voir/<?= $paiement['facture_id']; ?>" class="d-block stretched-link">
                            N° <?= htmlspecialchars($paiement['numero_facture']); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
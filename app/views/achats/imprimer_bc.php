<?php
// /app/views/achats/imprimer_bc.php
$commande = $data['commande'];
$lignes = $data['lignes'];
$fournisseur = $data['fournisseur'];
$parametres = $data['parametres'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($data['titre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-size: 0.9rem; }
        .print-container { max-width: 900px; margin: 1rem auto; background: white; border: 1px solid #dee2e6; box-shadow: 0 0 10px rgba(0, 0, 0, .1); }
        .print-header, .print-body, .print-footer { padding: 1rem; }
        .company-logo { max-height: 60px; }
        address, .small-text { font-size: 0.8rem; line-height: 1.2; }
        .fournisseur-block { font-size: 0.8rem; line-height: 1.2; }
        table th, table td { font-size: 0.85rem; padding: 0.4rem; }
        @media print {
            .no-print { display: none !important; }
            body { background-color: white; font-size: 0.85rem; }
            .print-container { width: 100%; max-width: 100%; margin: 0; padding: 0; border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="container text-center p-3 no-print">
        <a href="/achats/voir/<?= $commande['id'] ?>" class="btn btn-secondary">Retour à la commande</a>
        <button onclick="window.print();" class="btn btn-primary">Imprimer le bon de commande</button>
    </div>

    <div class="print-container">
        <div class="print-header border-bottom pb-2 mb-3">
            <div class="row align-items-center">
                <div class="col-6 small-text">
                    <?php if (!empty($parametres['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($parametres['logo_url']); ?>" alt="Logo" class="company-logo mb-2">
                    <?php endif; ?>
                    <strong><?= htmlspecialchars($parametres['nom_entreprise']); ?></strong><br>
                    <?= nl2br(htmlspecialchars($parametres['adresse_entreprise'])); ?><br>
                    Tél: <?= htmlspecialchars($parametres['telephone_entreprise'] ?? 'N/A');?> | 
                    Email: <?= htmlspecialchars($parametres['email_entreprise'] ?? 'N/A'); ?><br>
                    RC: <?= htmlspecialchars($parametres['rc_entreprise'] ?? 'N/A'); ?> | 
                    NIF: <?= htmlspecialchars($parametres['nif_entreprise'] ?? 'N/A'); ?><br>
                    NIS: <?= htmlspecialchars($parametres['nis_entreprise'] ?? 'N/A'); ?> | 
                    ART: <?= htmlspecialchars($parametres['art_entreprise'] ?? 'N/A'); ?>
                </div>
                <div class="col-6 text-end">
                    <h6 class="mb-2"><strong>BON DE COMMANDE</strong></h6>
                    <p class="mb-1"><strong>Numéro:</strong> <?= htmlspecialchars($commande['numero_commande']) ?></p>
                    <p class="mb-0"><strong>Date:</strong> <?= date('d/m/Y', strtotime($commande['date_commande'])) ?></p>
                </div>
            </div>
        </div>
        
        <div class="print-body">
            <div class="row mb-4 fournisseur-block p-2 bg-light rounded">
                <div class="col-12">
                    <strong>Fournisseur :</strong><br>
                    <strong><?= htmlspecialchars($fournisseur['nom_raison_sociale']); ?></strong><br>
                    <?= !empty($fournisseur['adresse']) ? nl2br(htmlspecialchars($fournisseur['adresse']))  : '' ?><br>
                    Tél: <?= htmlspecialchars($fournisseur['telephone'] ?? 'N/A'); ?> | 
                    Email: <?= htmlspecialchars($fournisseur['email'] ?? 'N/A'); ?><br>
                    RC: <?= htmlspecialchars($fournisseur['rc'] ?? 'N/A'); ?> | 
                    NIF: <?= htmlspecialchars($fournisseur['nif'] ?? 'N/A'); ?><br>
                    NIS: <?= htmlspecialchars($fournisseur['nis'] ?? 'N/A'); ?> | 
                    ART: <?= htmlspecialchars($fournisseur['art'] ?? 'N/A'); ?>
                </div>
            </div>

            <h6 class="mt-3">Articles Commandés :</h6>
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Désignation</th>
                        <th class="text-center">Quantité</th>
                        <th class="text-end">P.U. HT</th>
                        <th class="text-end">Total HT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $ligne): ?>
                    <tr>
                        <td><?= htmlspecialchars($ligne['designation']) ?></td>
                        <td class="text-center"><?= $ligne['quantite_commandee'] ?></td>
                        <td class="text-end"><?= number_format($ligne['prix_achat_unitaire_ht'], 2, ',', ' '); ?> DA</td>
                        <td class="text-end fw-bold"><?= number_format($ligne['prix_achat_unitaire_ht'] * $ligne['quantite_commandee'], 2, ',', ' '); ?> DA</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" rowspan="4" style="vertical-align: top; font-size: 0.8rem;">
                            <strong>Notes :</strong>
                            <p class="text-muted"><?= nl2br(htmlspecialchars($commande['notes'] ?? 'Aucune note.')) ?></p>
                        </td>
                        <th class="text-end">Total HT</th>
                        <td class="text-end"><?= number_format($commande['montant_ht'], 2, ',', ' '); ?> DA</td>
                    </tr>
                    <tr>
                        <th class="text-end">TVA</th>
                        <td class="text-end"><?= number_format($commande['montant_tva'], 2, ',', ' '); ?> DA</td>
                    </tr>
                     <tr>
                        <th class="text-end">Timbre</th>
                        <td class="text-end"><?= number_format($commande['montant_timbre'], 2, ',', ' '); ?> DA</td>
                    </tr>
                    <tr class="table-light">
                        <th class="text-end h6">TOTAL TTC</th>
                        <td class="text-end h6 fw-bold"><?= number_format($commande['montant_ttc'], 2, ',', ' '); ?> DA</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="print-footer text-center text-muted border-top pt-3 small-text">
            <p class="mb-0">Merci pour votre collaboration.</p>
            <p class="mb-0">
                <?= htmlspecialchars($parametres['nom_entreprise']); ?> | 
                Contact : <?= htmlspecialchars($parametres['telephone_entreprise'] ?? 'N/A'); ?> |
                Email : <?= htmlspecialchars($parametres['email_entreprise'] ?? 'N/A'); ?>
            </p>
        </div>
    </div>
</body>
</html>

<?php
// /app/views/factures/imprimer.php
$facture = $data['facture'];
$lignes = $data['lignes'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $data['titre']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .invoice-box { max-width: 800px; margin: 2rem auto; padding: 2.5rem; background: white; border: 1px solid #dee2e6; box-shadow: 0 0 10px rgba(0, 0, 0, .15); font-size: 14px; line-height: 1.6; font-family: 'Helvetica', sans-serif; color: #333; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
        .header-table td { padding: 5px; vertical-align: top; }
        .company-details { text-align: left; }
        .invoice-details { text-align: right; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        .items-table th, .items-table td { border: 1px solid #dee2e6; padding: 0.75rem; text-align: left; }
        .items-table thead th { background-color: #f8f9fa; font-weight: bold; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .totals-section { margin-top: 2rem; }
        .totals-section .row > div { padding: 0.5rem 1rem; }
        @media print {
            .no-print { display: none !important; }
            body { background-color: white; }
            .invoice-box { width: 100%; margin: 0; padding: 0; border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="container no-print mt-3">
        <div class="d-flex justify-content-between align-items-center p-3 bg-white rounded shadow-sm">
            <h4>Aperçu avant impression</h4>
            <div>
                <a href="/factures/voir/<?php echo $facture['id']; ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
                <button onclick="window.print();" class="btn btn-primary"><i class="bi bi-printer"></i> Imprimer</button>
            </div>
        </div>
    </div>

    <div class="invoice-box">
        <table class="header-table">
            <tr>
                <td class="company-details">
                    <strong><?php echo htmlspecialchars(get_param('nom_entreprise')); ?></strong><br>
                    <?php echo nl2br(htmlspecialchars(get_param('adresse_entreprise'))); ?><br>
                    NIF: <?php echo htmlspecialchars(get_param('nif_entreprise')); ?><br>
                    Tél: <?php echo htmlspecialchars(get_param('telephone_entreprise')); ?>
                </td>
                <td class="invoice-details">
                    <h3>FACTURE N°: <?php echo htmlspecialchars($facture['numero_facture']); ?></h3>
                    Date: <?php echo date('d/m/Y', strtotime($facture['date_facturation'])); ?>
                </td>
            </tr>
        </table>
        
        <div class="p-3 mb-4" style="border: 1px solid #dee2e6; border-radius: .25rem;">
            <strong>Client :</strong><br>
            <strong><?php echo htmlspecialchars($facture['nom_raison_sociale']); ?></strong><br>
            <?php echo htmlspecialchars($facture['adresse']); ?><br>
            NIF: <?php echo htmlspecialchars($facture['nif']); ?>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Désignation</th>
                    <th class="text-center">Qté</th>
                    <th class="text-end">P.U. HT</th>
                    <th class="text-end">Total HT</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($lignes as $ligne): ?>
                <tr>
                    <td><?php echo htmlspecialchars($ligne['designation']); ?></td>
                    <td class="text-center"><?php echo $ligne['quantite']; ?></td>
                    <td class="text-end"><?php echo number_format($ligne['prix_unitaire_ht'], 2, ',', ' '); ?></td>
                    <td class="text-end"><?php echo number_format($ligne['prix_unitaire_ht'] * $ligne['quantite'], 2, ',', ' '); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row totals-section">
            <div class="col-6">
                 <?php if (!empty($facture['notes'])): ?>
                    <p><strong>Note:</strong> <?php echo htmlspecialchars($facture['notes']); ?></p>
                <?php endif; ?>
            </div>
            <div class="col-6 text-end">
                <p>Total HT: <strong><?php echo number_format($facture['montant_ht'], 2, ',', ' '); ?> DA</strong></p>
                 <?php if ($facture['montant_tva'] > 0): ?>
                <p>Montant TVA: <strong><?php echo number_format($facture['montant_tva'], 2, ',', ' '); ?> DA</strong></p>
               <?php endif; ?>
                <?php if ($facture['cout_livraison'] > 0): ?>
                    <p>Livraison: <strong><?php echo number_format($facture['cout_livraison'], 2, ',', ' '); ?> DA</strong></p>
                <?php endif; ?>
                 <?php if ($facture['montant_timbre'] > 0): ?>
                    <p>Timbre Fiscal: <strong><?php echo number_format($facture['montant_timbre'], 2, ',', ' '); ?> DA</strong></p>
                <?php endif; ?>
                <hr>
                <h4>Total TTC: <strong><?php echo number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</strong></h4>
                <h5>Montant Payé: <strong><?php echo number_format($facture['montant_paye'], 2, ',', ' '); ?> DA</strong></h5>
                <?php if (($facture['montant_ttc'] - $facture['montant_paye']) > 0.01): ?>
                    <h5 class="text-danger">Reste: <strong><?php echo number_format($facture['montant_ttc'] - $facture['montant_paye'], 2, ',', ' '); ?> DA</strong></h5>
                <?php endif; ?>
            </div>
        </div>
        <hr>
        <p class="mt-4">Arrêtée la présente facture à la somme de : ...</p>
    </div>
</body>
</html>
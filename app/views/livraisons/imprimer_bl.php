<?php
// /app/views/livraisons/imprimer_bl.php
$bl = $data['bl'];
$lignes = $data['lignes'];
$facture = $data['facture'];
$parametres = $data['parametres'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($data['titre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Helvetica', sans-serif; font-size: 0.9rem; }
        .print-container { max-width: 900px; margin: 1rem auto; background: white; border: 1px solid #dee2e6; box-shadow: 0 0 10px rgba(0, 0, 0, .1); }
        .print-header, .print-body, .print-footer { padding: 1rem; }
        .company-logo { max-height: 60px; }
        address, .small-text { font-size: 0.8rem; line-height: 1.2; }
        .info-block { font-size: 0.8rem; line-height: 1.2; }
        table th, table td { font-size: 0.85rem; padding: 0.4rem; }
        @media print {
            .no-print { display: none !important; }
            body { background-color: white; font-size: 0.85rem; }
            .print-container { width: 100%; margin: 0; padding: 0; border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="container text-center p-3 no-print">
        <a href="/livraisons/voir/<?= $bl['id'] ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour au détail</a>
        <button onclick="window.print();" class="btn btn-primary"><i class="bi bi-printer"></i> Imprimer</button>
    </div>

    <div class="print-container">
        <div class="print-header border-bottom pb-2 mb-3">
            <div class="row align-items-center">
                <div class="col-6">
                    <h6 class="mb-2"><strong>BON DE LIVRAISON</strong></h6>
                    <p class="mb-1"><strong>N° BL :</strong> <?= htmlspecialchars($bl['numero_bl']) ?></p>
                    <p class="mb-0"><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($bl['date_livraison'])) ?></p>
                </div>
                <div class="col-6 text-end small-text">
                    <strong>Facture Associée :</strong><br>
                    <?= htmlspecialchars($bl['numero_facture']) ?>
                </div>
            </div>
        </div>

        <div class="print-body">
            <div class="row mb-3">
                <div class="col-6 info-block">
                    <strong>Expéditeur :</strong><br>
                    <strong><?= htmlspecialchars($parametres['nom_entreprise']); ?></strong><br>
                    <?= nl2br(htmlspecialchars($parametres['adresse_entreprise'])); ?>
                </div>
                <div class="col-6 info-block">
                    <strong>Destinataire :</strong><br>
                    <strong><?= htmlspecialchars($bl['client_nom']); ?></strong><br>
                    <?= nl2br(htmlspecialchars($bl['adresse_livraison'])); ?>
                </div>
            </div>

            <div class="row mb-3 p-2 bg-light rounded small-text">
                <div class="col-4"><strong>Livreur :</strong><br><?= htmlspecialchars($bl['livreur_nom']); ?></div>
                <div class="col-4"><strong>Frais livraison :</strong><br><?= number_format($bl['cout_livraison'], 2, ',', ' '); ?> DA</div>
                <div class="col-4"><strong>Total Facture :</strong><br><?= number_format($facture['montant_ttc'], 2, ',', ' '); ?> DA</div>
            </div>

            <h6 class="mt-3">Contenu du Colis :</h6>
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Article</th>
                        <th class="text-end">Quantité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $ligne): ?>
                    <tr>
                        <td><?= htmlspecialchars($ligne['designation']) ?></td>
                        <td class="text-end fw-bold"><?= $ligne['quantite_livree'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="print-footer text-center text-muted border-top pt-2 small-text">
            <p class="mb-1"><strong>Contact :</strong> <?= htmlspecialchars($parametres['telephone_entreprise'] ?? 'N/A'); ?></p>
            <p class="mb-0"><?= nl2br(htmlspecialchars($parametres['politic_BL'] ?? '')); ?></p>
        </div>
    </div>
</body>
</html>

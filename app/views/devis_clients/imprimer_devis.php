<?php
// Récupération des données
$devis    = $data['devis'] ?? [];
$client   = $data['client'] ?? [];
$lignes   = $data['lignes'] ?? [];
$params   = $data['params'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Devis <?= htmlspecialchars($devis['numero_devis'] ?? ''); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
            .print-container { margin: 0; padding: 0; }
        }
        .print-header, .print-footer {
            text-align: center;
            margin-bottom: 20px;
        }
        .print-body { margin: 20px 0; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body class="bg-light">

    <!-- Bouton Impression -->
    <div class="no-print text-center p-3">
        <button onclick="window.print();" class="btn btn-primary">
            🖨️ Imprimer
        </button>
    </div>

    <div class="container bg-white shadow p-4 print-container">

        <!-- En-tête -->
        <div class="print-header">
            <h2 class="fw-bold">Devis N° <?= htmlspecialchars($devis['numero_devis'] ?? ''); ?></h2>
            <p>Date : <?= date('d/m/Y', strtotime($devis['date_devis'] ?? 'now')); ?></p>
        </div>

        <!-- Infos Client -->
        <div class="mb-4">
            <h5>Client</h5>
            <p>
                <?= htmlspecialchars($client['nom'] ?? ''); ?><br>
                <?= htmlspecialchars($client['adresse'] ?? ''); ?><br>
                <?= htmlspecialchars($client['email'] ?? ''); ?>
            </p>
        </div>

        <!-- Lignes du devis -->
        <div class="print-body">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Désignation</th>
                        <th class="text-end">Quantité</th>
                        <th class="text-end">Prix Unitaire</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($lignes)): ?>
                        <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td><?= htmlspecialchars($ligne['designation']); ?></td>
                                <td class="text-end"><?= (int)$ligne['quantite']; ?></td>
                                <td class="text-end"><?= number_format($ligne['prix_unitaire'], 2, ',', ' '); ?> €</td>
                                <td class="text-end"><?= number_format($ligne['total'], 2, ',', ' '); ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center">Aucune ligne dans ce devis</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total HT</th>
                        <th class="text-end"><?= number_format($devis['total_ht'] ?? 0, 2, ',', ' '); ?> €</th>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">TVA</th>
                        <th class="text-end"><?= number_format($devis['tva'] ?? 0, 2, ',', ' '); ?> €</th>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">Total TTC</th>
                        <th class="text-end"><?= number_format($devis['total_ttc'] ?? 0, 2, ',', ' '); ?> €</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Pied de page -->
        <div class="print-footer">
            <p>
                Ce devis est valable jusqu’au
                <?= date('d/m/Y', strtotime($devis['date_validite'] ?? '+30 days')); ?>.
            </p>
            <small><?= htmlspecialchars($params['footer_text'] ?? 'Merci pour votre confiance.'); ?></small>
        </div>
    </div>
</body>
</html>

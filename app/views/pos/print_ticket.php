<?php
$parametres = $data['parametres'];
$ticket = $data['ticket'];
$lignes = $data['lignes'];
$client = $data['client'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= htmlspecialchars($ticket['numero_facture']) ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            width: 300px; /* Standard thermal printer width */
            font-size: 12px;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 10px;
        }
        .header { text-align: center; margin-bottom: 15px; }
        .header h4 { margin: 0; font-size: 16px; }
        .header p { margin: 2px 0; font-size: 11px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 3px 0; }
        th { text-align: left; border-bottom: 1px dashed #000; }
        .item-line td:nth-child(2) { text-align: center; }
        .item-line td:nth-child(3) { text-align: right; }
        
        .totals { margin-top: 15px; }
        .totals td:first-child { text-align: right; font-weight: bold; padding-right: 10px; }
        .totals td:last-child { text-align: right; }
        .total-final td { font-size: 14px; font-weight: bold; border-top: 1px dashed #000; padding-top: 5px; }
        
        .client-info, .footer { text-align: center; margin-top: 20px; font-size: 11px; }
        .client-info p { margin: 2px 0; }
        .client-info strong { font-size: 13px; }
    </style>
</head>
<body>

    <div class="header">
        <h4><?= htmlspecialchars($parametres['nom_entreprise']) ?></h4>
        <p><?= nl2br(htmlspecialchars($parametres['adresse_entreprise'])) ?></p>
        <p>Tel: <?= htmlspecialchars($parametres['telephone_entreprise']) ?></p>
        <p>NIF: <?= htmlspecialchars($parametres['nif_entreprise']) ?> | RC: <?= htmlspecialchars($parametres['rc_entreprise']) ?></p>
        <hr>
   <p>Ticket #<?= htmlspecialchars($ticket['numero_facture']) ?> | Date: <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></p></div>

    <table>
        <thead>
            <tr>
                <th>Article</th>
                <th>Qté</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($lignes as $ligne): ?>
                <tr class="item-line">
                    <td><?= htmlspecialchars($ligne['designation']) ?></td>
                    <td><?= $ligne['quantite'] ?></td>
                    <td><?= number_format($ligne['quantite'] * $ligne['prix_unitaire_ht'], 2) ?> DA</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Sous-Total</td>
            <td><?= number_format($ticket['montant_ht'] + $ticket['montant_remise'], 2) ?> DA</td>
        </tr>
        <tr>
            <td>Remise</td>
            <td>- <?= number_format($ticket['montant_remise'], 2) ?> DA</td>
        </tr>
        <tr class="total-final">
            <td>Total à Payer</td>
            <td><?= number_format($ticket['montant_ttc'], 2) ?> DA</td>
        </tr>
    </table>

    <?php if ($client): ?>
    <div class="client-info">
        <hr>
        <p>Client: <strong><?= htmlspecialchars($client['nom_raison_sociale']) ?></strong></p>
        <p>Vos points de fidélité : <?= (int)($client['points_fidelite'] ?? 0) ?></p>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p><?= nl2br(htmlspecialchars($parametres['pos_ticket_footer_text'])) ?></p>
    </div>

    <script>
        // Automatically trigger the print dialog when the page loads
        window.onload = function() {
            window.print();
        };
    </script>

</body>
</html>
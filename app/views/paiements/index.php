

<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header">
            <h2 class="mb-0"><i class="bi bi-credit-card-2-front"></i> <?php echo $data['titre']; ?></h2>
            <p class="mb-0 text-muted">Liste des factures en attente de paiement (Crédits, Virements, Paiements à la livraison).</p>
        </div>
        <div class="card-body">
            <table id="paiementsTable" class="table table-striped table-hover" style="width:100%">
                <thead class="table-dark">
                    <tr>
                        <th>N° Facture</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Montant Restant</th>
                        <th>Méthode Initiale</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data['factures_en_attente'] as $facture): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($facture['numero_facture']); ?></strong></td>
                        <td><?php echo htmlspecialchars($facture['nom_raison_sociale'] ?? 'N/A'); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($facture['date_facturation'])); ?></td>
                        <td><strong class="text-danger"><?php echo number_format($facture['montant_ttc'] - $facture['montant_paye'], 2, ',', ' '); ?> DA</strong></td>
                        <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($facture['methode_paiement']); ?></span></td>
                        <td class="text-center">
                            <a href="/paiements/voir/<?php echo $facture['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir les détails des paiements"><i class="bi bi-eye-fill"></i></a>
                            <a href="/factures/encaisser/<?php echo $facture['id']; ?>" class="btn btn-sm btn-success" title="Encaisser le paiement"><i class="bi bi-cash-coin"></i> Encaisser</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#paiementsTable').DataTable({
        "language": { "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json" },
        "order": [[ 2, "asc" ]], // Trier par date la plus ancienne en premier
        "responsive": true
    });
});
</script>


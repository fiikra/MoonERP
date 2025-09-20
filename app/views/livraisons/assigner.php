<?php 
// /app/views/livraisons/assigner.php
$facture = $data['facture'];
$lignes = $data['lignes'];
?>

<div class="container-fluid py-4">
    <form action="/livraisons/validerAssignation/<?= $facture['id']; ?>" method="post" onsubmit="return confirm('Confirmez-vous la sortie de stock et l\'assignation de cette livraison ?');">
        
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="mb-1"><i class="bi bi-box-seam"></i> <?= htmlspecialchars($data['titre']); ?></h2>
                <p class="text-muted mb-0">Assignez un livreur et confirmez les articles pour la sortie de stock.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/livraisons" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Annuler</a>
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle-fill"></i> Valider et Imprimer le BL</button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h4><i class="bi bi-file-earmark-text-fill"></i> Facture Associée</h4></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Numéro :</strong> <a href="/factures/voir/<?= $facture['id'] ?>" target="_blank"><?= htmlspecialchars($facture['numero_facture']) ?></a></p>
                        <p class="mb-0"><strong>Date :</strong> <?= date('d/m/Y', strtotime($facture['date_facturation'])) ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h4><i class="bi bi-person-fill"></i> Client & Adresse</h4></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Client :</strong> <?= htmlspecialchars($facture['nom_raison_sociale']) ?></p>
                        <p class="mb-1"><strong>Frais de Livraison :</strong> <span class="badge bg-dark fs-6"><?= number_format($facture['cout_livraison'], 2, ',', ' ') ?> DA</span></p>
                        <p class="mb-0"><strong>Adresse de Livraison :</strong></p>
                        <address class="mt-1 ps-3 border-start"><?= nl2br(htmlspecialchars($facture['adresse_livraison'])) ?></address>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white"><h4><i class="bi bi-person-badge"></i> 1. Assigner un Livreur Actif et Libre</h4></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="livreur_id" class="form-label"><strong>Sélectionner un livreur *</strong></label>
                            <select name="livreur_id" id="livreur_id" class="form-select form-select-lg" required>
                                <option value="">-- Choisir un livreur disponible --</option>
                                <?php foreach($data['livreurs'] as $livreur): ?>
                                    <option value="<?= $livreur['id']; ?>"><?= htmlspecialchars($livreur['nom_complet']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h4><i class="bi bi-list-check"></i> 2. Confirmer les Articles à Préparer</h4></div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr><th>Article</th><th class="text-center">Qté Commandée</th><th class="text-center" style="width: 180px;">Qté à Livrer</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($lignes as $index => $ligne): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ligne['designation']); ?>
                                            <input type="hidden" name="lignes[<?= $index; ?>][article_id]" value="<?= $ligne['article_id']; ?>">
                                        </td>
                                        <td class="text-center fs-5"><strong><?= $ligne['quantite']; ?></strong></td>
                                        <td>
                                            <input type="number" class="form-control form-control-lg text-center" name="lignes[<?= $index; ?>][quantite_livree]" value="<?= $ligne['quantite']; ?>" min="0" max="<?= $ligne['quantite']; ?>" required>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
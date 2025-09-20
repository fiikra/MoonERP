<?php 
$facture = $data['facture'];
$lignes = $data['lignes'];
?>

<div class="container-fluid py-4">
    <form action="/livraisons/validerBL/<?php echo $facture['id']; ?>" method="post" onsubmit="return confirm('Confirmez-vous la sortie de stock de ces articles ? Cette action est irréversible.');">
        
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="mb-1"><i class="bi bi-box-seam"></i> <?php echo $data['titre']; ?></h2>
                <p class="text-muted mb-0">Préparez la commande pour la sortie de stock et assignez un livreur.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/livraisons" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Annuler</a>
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle-fill"></i> Valider et Préparer</button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card mb-4 sticky-top" style="top: 1rem;">
                    <div class="card-header">
                        <h4><i class="bi bi-file-earmark-text-fill"></i> Facture Associée</h4>
                    </div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Numéro :</strong> 
                            <a href="/factures/voir/<?= $facture['id'] ?>" target="_blank"><?= htmlspecialchars($facture['numero_facture']) ?></a>
                        </p>
                        <p class="mb-1"><strong>Date :</strong> <?= date('d/m/Y', strtotime($facture['date_facturation'])) ?></p>
                        <p class="mb-0"><strong>Montant Total :</strong> <?= number_format($facture['montant_ttc'], 2, ',', ' ') ?> DA</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4><i class="bi bi-person-fill"></i> Client & Adresse</h4>
                    </div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Client :</strong> <?= htmlspecialchars($facture['nom_raison_sociale']) ?></p>
                        <p class="mb-0"><strong>Adresse de Livraison :</strong><?= htmlspecialchars($facture['adresse']) ?></p>
                        <address class="mt-1 ps-3 border-start">
                            <?= nl2br(htmlspecialchars($facture['adresse_livraison'])) ?>
                        </address>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <?php if ($facture['type_livraison'] == 'A Domicile'): ?>
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-person-badge"></i> 1. Assigner un Livreur</h4>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="livreur_id" class="form-label"><strong>Sélectionner un livreur disponible *</strong></label>
                            <select name="livreur_id" id="livreur_id" class="form-select form-select-lg" required>
                                <option value="">-- Choisir un livreur --</option>
                                <?php foreach($data['livreurs'] as $livreur): ?>
                                    <option value="<?php echo $livreur['id']; ?>"><?php echo htmlspecialchars($livreur['nom_complet']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h4><i class="bi bi-list-check"></i> 2. Confirmer les Articles à Préparer</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Article</th>
                                    <th class="text-center">Quantité Commandée</th>
                                    <th class="text-center" style="width: 180px;">Quantité à Livrer</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($lignes as $index => $ligne): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($ligne['designation']); ?>
                                            <input type="hidden" name="lignes[<?= $index; ?>][article_id]" value="<?= $ligne['article_id']; ?>">
                                            <input type="hidden" name="lignes[<?= $index; ?>][cout_unitaire_ht]" value="<?= $ligne['cout_unitaire_ht']; ?>">
                                        </td>
                                        <td class="text-center fs-5"><strong><?= $ligne['quantite']; ?></strong></td>
                                        <td>
                                            <input type="number" class="form-control form-control-lg text-center"
                                                   name="lignes[<?= $index; ?>][quantite_livree]" 
                                                   value="<?= $ligne['quantite']; ?>" 
                                                   min="0" 
                                                   max="<?= $ligne['quantite']; ?>" 
                                                   required>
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
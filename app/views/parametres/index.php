<?php
// /app/views/parametres/index.php
$parametres = $data['parametres'];
$clients = $data['clients'] ?? [];
?>

<style>
    .card {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .1), 0 2px 4px -1px rgba(0, 0, 0, .06);
        border-radius: .75rem;
        border: none;
    }
    .nav-tabs .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        color: #6c757d;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem; /* Espace entre l'icône et le texte */
    }
    .nav-tabs .nav-link.active {
        border-color: #ff0080; /* Couleur d'accent du dashboard */
        color: #ff0080;
        background-color: transparent;
    }
    .tab-content {
        padding-top: 2rem;
    }
    .form-group small {
        color: #6c757d;
        font-size: 0.8rem;
    }
    .card-header h4 {
         color: #344767;
         font-weight: 600;
    }
</style>

<div class="container-fluid py-4">
    <div class="card">
        <div class="card-header pb-0">
            <h4 class="m-0 font-weight-bold text-primary"><?= htmlspecialchars($data['titre']); ?></h4>
            <p>Gérez ici les informations principales et le comportement de votre application.</p>
        </div>
        <div class="card-body">
            
            <ul class="nav nav-tabs mt-2" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="entreprise-tab" data-bs-toggle="tab" data-bs-target="#entreprise" type="button" role="tab"><i class="bi bi-building"></i> Entreprise</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pos-tab" data-bs-toggle="tab" data-bs-target="#pos" type="button" role="tab"><i class="bi bi-cart3"></i> Point de Vente</button>
                </li>
                 <li class="nav-item" role="presentation">
                    <button class="nav-link" id="ventes-tab" data-bs-toggle="tab" data-bs-target="#ventes" type="button" role="tab"><i class="bi bi-receipt"></i> Ventes & Docs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="impression-tab" data-bs-toggle="tab" data-bs-target="#impression" type="button" role="tab"><i class="bi bi-printer-fill"></i> Impression</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="stock-tab" data-bs-toggle="tab" data-bs-target="#stock" type="button" role="tab"><i class="bi bi-box-seam"></i> Stock & Produits</button>
                </li>
                 <li class="nav-item" role="presentation">
                    <button class="nav-link" id="finance-tab" data-bs-toggle="tab" data-bs-target="#finance" type="button" role="tab"><i class="bi bi-cash-coin"></i> Finance & Caisse</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="avance-tab" data-bs-toggle="tab" data-bs-target="#avance" type="button" role="tab"><i class="bi bi-shield-lock-fill"></i> Avancé</button>
                </li>
            </ul>

            <form action="/parametres/sauvegarder" method="post">
                <div class="tab-content" id="settingsTabsContent">
                    
                    <div class="tab-pane fade show active" id="entreprise" role="tabpanel">
                        <h5><i class="bi bi-info-circle-fill text-primary"></i> Informations Générales</h5>
                        <div class="row g-3 mt-2">
                            <div class="col-md-12"><div class="form-group"><label>Nom de l'entreprise / Magasin</label><input type="text" name="params[nom_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['nom_entreprise'] ?? ''); ?>"></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Téléphone</label><input type="text" name="params[telephone_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['telephone_entreprise'] ?? ''); ?>"></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Email</label><input type="email" name="params[email_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['email_entreprise'] ?? ''); ?>"></div></div>
                            <div class="col-md-12"><div class="form-group"><label>Adresse</label><textarea name="params[adresse_entreprise]" class="form-control"><?= htmlspecialchars($parametres['adresse_entreprise'] ?? ''); ?></textarea></div></div>
                        </div>
                        <hr class="my-4">
                         <h5><i class="bi bi-file-earmark-text-fill text-primary"></i> Informations Fiscales (Algérie)</h5>
                         <div class="row g-3 mt-2">
                            <div class="col-md-6"><div class="form-group"><label>NIF (Numéro d'Identification Fiscale)</label><input type="text" name="params[nif_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['nif_entreprise'] ?? ''); ?>"></div></div>
                            <div class="col-md-6"><div class="form-group"><label>RC (Registre de Commerce)</label><input type="text" name="params[rc_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['rc_entreprise'] ?? ''); ?>"></div></div>
                            <div class="col-md-6"><div class="form-group"><label>ART (Article d'Imposition)</label><input type="text" name="params[art_entreprise]" class="form-control" value="<?= htmlspecialchars($parametres['art_entreprise'] ?? ''); ?>"></div></div>
                             <div class="col-md-6">
                                <div class="form-group">
                                    <label>Taux de TVA par défaut</label>
                                    <div class="input-group">
                                        <input type="number" step="1" name="params[taux_tva_defaut]" class="form-control" value="<?= htmlspecialchars($parametres['taux_tva_defaut'] ?? '19'); ?>">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <small>Exemple : pour 19%, entrez <code>19</code>. Mettez 0 si non assujetti.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pos" role="tabpanel">
                        <h5><i class="bi bi-gear-fill text-primary"></i> Comportement du Point de Vente</h5>
                        <div class="row g-3 mt-2">
                            <div class="col-md-6"><div class="form-group"><label>Client par défaut</label><select name="params[pos_default_client_id]" class="form-select"><option value="0" <?= (($parametres['pos_default_client_id'] ?? '0') == '0') ? 'selected' : '' ?>>Client de passage</option><?php foreach($clients as $client): ?><option value="<?= $client['id'] ?>" <?= (($parametres['pos_default_client_id'] ?? '') == $client['id']) ? 'selected' : '' ?>><?= htmlspecialchars($client['nom_raison_sociale']) ?></option><?php endforeach; ?></select><small>Ce client sera sélectionné par défaut.</small></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Méthode de paiement par défaut</label><select name="params[pos_default_payment_method]" class="form-select"><option value="Especes" <?= (($parametres['pos_default_payment_method'] ?? 'Especes') == 'Especes') ? 'selected' : '' ?>>Espèces</option><option value="TPE" <?= (($parametres['pos_default_payment_method'] ?? '') == 'TPE') ? 'selected' : '' ?>>Carte Bancaire (TPE)</option></select></div></div>
                             <div class="col-md-12"><div class="form-group"><label>Autoriser la vente en stock négatif</label><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="allowNegativeStock" name="params[pos_allow_negative_stock]" value="1" <?= (($parametres['pos_allow_negative_stock'] ?? '0') == '1') ? 'checked' : '' ?>><label class="form-check-label" for="allowNegativeStock">Oui, autoriser la vente même si le stock est à 0 ou moins.</label></div><small class="text-danger">Attention : Activer cette option peut entraîner des écarts de stock.</small></div></div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="ventes" role="tabpanel">
                        <h5><i class="bi bi-hash text-primary"></i> Numérotation des Documents</h5>
                        <p><small>Variables : <code>{YYYY}</code> Année (4 chiffres), <code>{YY}</code> Année (2c), <code>{M}</code> Mois, <code>{D}</code> Jour, <code>{N}</code> Numéro séquentiel.</small></p>
                        <div class="row g-3 mt-2">
                            <div class="col-md-8"><div class="form-group"><label>Format des Devis (DV)</label><input type="text" name="params[format_numero_devis_client]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_devis_client'] ?? 'DV-{YYYY}-{NNNN}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° Devis</label><input type="number" name="params[prochain_numero_devis_client]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_devis_client'] ?? '1'); ?>" min="1"></div></div>
                             <div class="col-md-8"><div class="form-group"><label>Format des Factures</label><input type="text" name="params[format_numero_facture]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_facture'] ?? 'FAC-{YYYY}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° Facture</label><input type="number" name="params[prochain_numero_facture]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_facture'] ?? '1'); ?>" min="1"></div></div>
                            
                            <div class="col-md-8"><div class="form-group"><label>Format des Tickets de Caisse (POS)</label><input type="text" name="params[format_numero_ticket]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_ticket'] ?? 'POS-{YY}{M}{D}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° Ticket</label><input type="number" name="params[prochain_numero_ticket]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_ticket'] ?? '1'); ?>" min="1"></div></div>
                              <div class="col-md-8"><div class="form-group"><label>Format des Facture Avoir (AV)</label><input type="text" name="params[format_numero_av]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_av'] ?? 'AV-{YYYY}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° AV</label><input type="number" name="params[prochain_numero_avoir]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_avoir'] ?? '1'); ?>" min="1"></div></div>
                            <div class="col-md-8"><div class="form-group"><label>Format des Factures Fournisseurs (FF)</label><input type="text" name="params[format_numero_facture_fournisseur]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_facture_fournisseur'] ?? 'FF-{YYYY}-{NNNN}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° FF</label><input type="number" name="params[prochain_numero_facture_fournisseur]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_facture_fournisseur'] ?? '1'); ?>" min="1"></div></div>
                              <div class="col-md-8"><div class="form-group"><label>Format des Avoir Fournisseur (AVF)</label><input type="text" name="params[format_numero_av]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_avF'] ?? 'AVF-{YYYY}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° AVF</label><input type="number" name="params[prochain_numero_avoir]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_avoir_fournisseur'] ?? '1'); ?>" min="1"></div></div>

                            <div class="col-md-8"><div class="form-group"><label>Format des Bons de Commande (BC)</label><input type="text" name="params[format_numero_bc]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_bc'] ?? 'BC-{YYYY}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° BC</label><input type="number" name="params[prochain_numero_bc]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_bc'] ?? '1'); ?>" min="1"></div></div>

                            <div class="col-md-8"><div class="form-group"><label>Format des Bons de Livraison (BL)</label><input type="text" name="params[format_numero_bl]" class="form-control" value="<?= htmlspecialchars($parametres['format_numero_bl'] ?? 'BL-{YYYY}-{N}'); ?>"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Prochain N° BL</label><input type="number" name="params[prochain_numero_bl]" class="form-control" value="<?= htmlspecialchars($parametres['prochain_numero_bl'] ?? '1'); ?>" min="1"></div></div>
                        </div>
                        <hr class="my-4">
                        <h5><i class="bi bi-credit-card-fill text-primary"></i> Crédit Client et Remises</h5>
                         <div class="row g-3 mt-2">
                             <div class="col-md-6"><div class="form-group"><label>Plafond de crédit client (DA)</label><input type="number" name="params[credit_client_plafond]" class="form-control" value="<?= htmlspecialchars($parametres['credit_client_plafond'] ?? '0'); ?>"><small>Mettre 0 pour désactiver le crédit.</small></div></div>
                             <div class="col-md-6"><div class="form-group"><label>Taux de remise maximal autorisé (%)</label><input type="number" name="params[remise_maximale_autorisee]" class="form-control" value="<?= htmlspecialchars($parametres['remise_maximale_autorisee'] ?? '10'); ?>"><small>Limite la remise qu'un vendeur peut accorder.</small></div></div>
                         </div>
                    </div>

                    <div class="tab-pane fade" id="impression" role="tabpanel">
                        <h5><i class="bi bi-printer text-primary"></i> Imprimantes par Défaut</h5>
                        <div class="row g-3 mt-2">
                            <div class="col-md-6"><div class="form-group"><label>Nom imprimante tickets de caisse (POS)</label><input type="text" name="params[imprimante_defaut_pos]" class="form-control" value="<?= htmlspecialchars($parametres['imprimante_defaut_pos'] ?? ''); ?>"><small>Laissez vide pour l'imprimante par défaut du système.</small></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Nom imprimante documents A4</label><input type="text" name="params[imprimante_defaut_documents]" class="form-control" value="<?= htmlspecialchars($parametres['imprimante_defaut_documents'] ?? ''); ?>"><small>Doit correspondre au nom exact sur l'ordinateur.</small></div></div>
                        </div>
                        <hr class="my-4">
                        <h5><i class="bi bi-aspect-ratio text-primary"></i> Configuration du Ticket de Caisse</h5>
                        <div class="row g-3 mt-2">
                            <div class="col-md-12"><div class="form-group"><label>Impression auto. du ticket après vente</label><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="autoPrint" name="params[pos_auto_print_ticket]" value="1" <?= (($parametres['pos_auto_print_ticket'] ?? '0') == '1') ? 'checked' : '' ?>><label class="form-check-label" for="autoPrint">Oui, ouvrir la fenêtre d'impression automatiquement.</label></div></div></div>
                            <div class="col-md-12"><div class="form-group"><label>Texte d'en-tête du ticket</label><textarea name="params[pos_ticket_header_text]" class="form-control" rows="2"><?= htmlspecialchars($parametres['pos_ticket_header_text'] ?? 'Merci de votre visite !') ?></textarea></div></div>
                            <div class="col-md-12"><div class="form-group"><label>Texte de pied de page du ticket</label><textarea name="params[pos_ticket_footer_text]" class="form-control" rows="2"><?= htmlspecialchars($parametres['pos_ticket_footer_text'] ?? 'Les articles ne sont ni repris ni échangés.') ?></textarea></div></div>
                        </div>
                    </div>
                    
                    <div class="tab-pane fade" id="stock" role="tabpanel">
                        <h5><i class="bi bi-tools text-primary"></i> Gestion des Stocks</h5>
                         <div class="row g-3 mt-2">
                             <div class="col-md-6"><div class="form-group"><label>Méthode de valorisation</label><select name="params[methode_gestion_stock]" class="form-select"><option value="CUMP" <?= (($parametres['methode_gestion_stock'] ?? 'CUMP') == 'CUMP') ? 'selected' : '' ?>>Coût Unitaire Moyen Pondéré (CUMP)</option><option value="FIFO" <?= (($parametres['methode_gestion_stock'] ?? '') == 'FIFO') ? 'selected' : '' ?>>Premier Entré, Premier Sorti (FIFO)</option></select></div></div>
                             <div class="col-md-6"><div class="form-group"><label>Seuil d'alerte de stock bas</label><input type="number" name="params[seuil_alerte_stock]" class="form-control" value="<?= htmlspecialchars($parametres['seuil_alerte_stock'] ?? '5'); ?>"><small>Notification pour les produits atteignant ce seuil.</small></div></div>
                              <div class="col-md-12"><div class="form-group"><label>Gestion des dates de péremption</label><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="enableExpiration" name="params[gestion_dates_peremption]" value="1" <?= (($parametres['gestion_dates_peremption'] ?? '0') == '1') ? 'checked' : '' ?>><label class="form-check-label" for="enableExpiration">Activer le suivi des dates de péremption.</label></div></div></div>
                              <div class="col-md-12">
            <div class="form-group">
                <label>Activer la gestion multi-emplacements</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="multiStock" name="params[gestion_multi_stock]" value="1" <?= (($parametres['gestion_multi_stock'] ?? '0') == '1') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="multiStock">Oui, gérer le stock par entrepôt/magasin.</label>
                </div>
                <small class="text-warning">Attention : Activer cette option change profondément la manière dont le stock est calculé.</small>
            </div>
        </div>
                            </div>
                    </div>

                    <div class="tab-pane fade" id="finance" role="tabpanel">
                        <h5><i class="bi bi-safe-fill text-primary"></i> Gestion de Caisse</h5>
                        <div class="row g-3 mt-2">
                            <div class="col-md-6"><div class="form-group"><label>Fond de caisse par défaut (DA)</label><input type="number" step="any" name="params[caisse_fond_de_caisse]" class="form-control" value="<?= htmlspecialchars($parametres['caisse_fond_de_caisse'] ?? '10000'); ?>"><small>Montant dans le tiroir à l'ouverture.</small></div></div>
                            <div class="col-md-12"><div class="form-group"><label>Clôture de caisse</label><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="enableClosing" name="params[caisse_cloture_journaliere]" value="1" <?= (($parametres['caisse_cloture_journaliere'] ?? '1') == '1') ? 'checked' : '' ?>><label class="form-check-label" for="enableClosing">Activer la procédure de clôture de caisse journalière (Z de caisse).</label></div></div></div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="avance" role="tabpanel">
                        <h5><i class="bi bi-database-fill-gear text-primary"></i> Paramètres de Sauvegarde</h5>
                        <div class="form-group mt-2">
                            <label for="backup_path">Chemin manuel vers `mysqldump`</label>
                            <input type="text" name="params[backup_mysqldump_path]" id="backup_path" class="form-control" value="<?= htmlspecialchars($parametres['backup_mysqldump_path'] ?? ''); ?>">
                            <small>Laisser vide pour une détection auto. Remplir seulement si les sauvegardes échouent.<br><strong>Ex:</strong> <code>C:\MoonERP\server\\mysql\bin\mysqldump.exe</code> (Windows) ou <code>/usr/bin/mysqldump</code> (Linux).</small>
                        </div>
                    </div>

                </div>

                <div class="mt-4 text-end border-top pt-3">
                    <button type="submit" class="btn btn-primary btn-lg bg-gradient-primary m-0">
                        <i class="bi bi-save-fill me-2"></i>Sauvegarder les Paramètres
                    </button>
                </div>
            </form>
            
        </div>
    </div>
</div>
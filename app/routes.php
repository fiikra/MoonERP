<?php

// Le routeur appellera la méthode appropriée en fonction de l'URL et du type de requête (GET/POST)

// Routes principales
$router->get('', 'HomeController@index');
$router->get('dashboard', 'DashboardController@index');

// Utilisateurs & Authentification
$router->get('utilisateurs/login', 'UtilisateursController@login');
$router->post('utilisateurs/login', 'UtilisateursController@login');
$router->get('utilisateurs/logout', 'UtilisateursController@logout');


//tiers
// -- Section Tiers (Clients & Fournisseurs) --
$router->get('tiers', 'TiersController@index');
$router->get('tiers/creer', 'TiersController@creer');
$router->post('tiers/creer', 'TiersController@creer'); // Gère la soumission du formulaire
$router->get('tiers/modifier/{id}', 'TiersController@modifier');
$router->post('tiers/modifier/{id}', 'TiersController@modifier'); // Gère la soumission du formulaire
$router->get('tiers/voir/{id}', 'TiersController@voir');
$router->post('tiers/supprimer/{id}', 'TiersController@supprimer');

// Route pour l'upload de documents liés à un tiers
$router->post('upload/documentTiers/{id}', 'UploadController@documentTiers');

// Ventes
$router->get('devis_clients', 'DevisClientsController@index');
$router->get('devis_clients/creer', 'DevisClientsController@creer');

$router->get('ventes/pos', 'VentesController@pos');
$router->post('ventes/finaliserVente', 'VentesController@finaliserVente');
$router->post('ventes/finaliserVenteACredit', 'VentesController@finaliserVenteACredit');
// Routes API pour le POS
$router->get('ventes/api_afficherPanier', 'VentesController@api_afficherPanier');
$router->get('ventes/api_ajouterAuPanier/{id}', 'VentesController@api_ajouterAuPanier');
$router->get('ventes/api_viderPanier', 'VentesController@api_viderPanier');
// Retour POS
$router->get('ventes/retourPos', 'VentesController@retourPos');
$router->post('ventes/traiterRetourPos', 'VentesController@traiterRetourPos');

// CRUD (Create, Read, Update, Delete)
// Nous utilisons une syntaxe spéciale {id} pour les paramètres
function addCrudRoutes($router, $prefix, $controller) {
    $router->get($prefix, "{$controller}@index");
    $router->get("{$prefix}/creer", "{$controller}@creer");
    $router->post("{$prefix}/creer", "{$controller}@creer");
    $router->get("{$prefix}/modifier/{id}", "{$controller}@modifier");
    $router->post("{$prefix}/modifier/{id}", "{$controller}@modifier");
    $router->get("{$prefix}/voir/{id}", "{$controller}@voir");
    $router->post("{$prefix}/supprimer/{id}", "{$controller}@supprimer");
}

addCrudRoutes($router, 'articles', 'ArticlesController');
addCrudRoutes($router, 'tiers', 'TiersController');
addCrudRoutes($router, 'utilisateurs', 'UtilisateursController');
addCrudRoutes($router, 'roles', 'RolesController');
addCrudRoutes($router, 'livreurs', 'LivreursController');

// Factures
$router->get('factures', 'FacturesController@index');
$router->get('factures/creer', 'FacturesController@creer');
$router->post('factures/enregistrer', 'FacturesController@enregistrer');
$router->get('factures/voir/{id}', 'FacturesController@voir');
$router->get('factures/imprimer/{id}', 'FacturesController@imprimer');
$router->post('factures/marquerEncaisse/{id}', 'FacturesController@marquerEncaisse');

// --- Routes for the new Point of Sale (POS) Module ---
$router->get('pos', 'PosController@index');

// API routes for the POS frontend
$router->get('pos/api/panier', 'PosController@api_getPanier');
$router->post('pos/api/panier/ajouter', 'PosController@api_ajouterAuPanier');
$router->post('pos/api/panier/vider', 'PosController@api_viderPanier');
$router->get('pos/api/client/{id}', 'PosController@api_getClientDetails');
$router->post('pos/api/finaliser', 'PosController@api_finaliserVente');




// --- Routes for the new Inventory Module ---
$router->get('inventaires', 'InventairesController@index');
$router->get('inventaires/creer', 'InventairesController@creer');
$router->post('inventaires/creer', 'InventairesController@creer');
$router->get('inventaires/compter/{id}', 'InventairesController@compter');
$router->get('inventaires/voir/{id}', 'InventairesController@voir');
$router->post('inventaires/valider/{id}', 'InventairesController@valider');

// API route for saving inventory lines
$router->post('inventaires/sauvegarderLigne', 'InventairesController@sauvegarderLigne');

// Achats
$router->get('achats', 'AchatsController@index');
$router->get('achats/creer', 'AchatsController@creer');
$router->post('achats/enregistrer', 'AchatsController@enregistrer');
$router->get('achats/voir/{id}', 'AchatsController@voir');
$router->get('achats/recevoir/{id}', 'AchatsController@recevoir');
$router->post('achats/enregistrerReception/{id}', 'AchatsController@enregistrerReception');

// Livraisons
$router->get('livraisons', 'LivraisonsController@index');
$router->get('livraisons/preparer/{id}', 'LivraisonsController@preparer');
$router->post('livraisons/valider/{id}', 'LivraisonsController@valider');
$router->get('livraisons/imprimer/{id}', 'LivraisonsController@imprimer');

// Avoirs (Retours)
$router->get('avoirs', 'AvoirsController@index');
$router->get('avoirs/creer/{id}', 'AvoirsController@creer');
$router->post('avoirs/enregistrer', 'AvoirsController@enregistrer');
$router->get('avoirs/voir/{id}', 'AvoirsController@voir');

// Paiements
$router->get('paiements', 'PaiementsController@index');
$router->get('paiements/encaisser/{id}', 'PaiementsController@encaisser');
$router->post('paiements/enregistrer/{id}', 'PaiementsController@enregistrer');

// Rapports
$router->get('rapports/ventes', 'RapportsController@ventes');
$router->get('rapports/tresorerie', 'RapportsController@tresorerie');
$router->get('rapports/livraisons', 'RapportsController@livraisons');
$router->get('rapports/services', 'RapportsController@services');

// Administration
$router->get('logs', 'LogsController@index');
$router->get('permissions', 'PermissionsController@index');
$router->post('permissions/sauvegarder', 'PermissionsController@sauvegarder');

//uploads
$router->post('upload/logo', 'UploadController@logo');
$router->post('upload/articleImage/{id}', 'UploadController@articleImage');

// -- Backups --
$router->get('backups', 'BackupsController@index');
$router->post('backups/creer', 'BackupsController@creer');
$router->get('backups/telecharger/{filename}', 'BackupsController@telecharger');
$router->post('backups/restaurer', 'BackupsController@restaurer');
$router->post('backups/runAjaxBackup', 'BackupsController@runAjaxBackup');
$router->get('backups/jobStatus/{id}', 'BackupsController@jobStatus');
$router->post('backups/annulerJob/{id}', 'BackupsController@annulerJob'); // <-- ADD THIS LINE
$router->post('backups/supprimer/{filename}', 'BackupsController@supprimer');

// Add these to your routes file
$router->get('backups/googleDriveAuth', 'BackupsController@googleDriveAuth');
$router->get('backups/googleAuthCallback', 'BackupsController@googleAuthCallback');

// restauration
// Add these to your routes file
$router->get('backups/confirmerRestauration/{filename}', 'BackupsController@confirmerRestauration');
$router->post('backups/lancerRestauration', 'BackupsController@lancerRestauration');

//categories 
$router->get('/categories', 'CategoriesController@index');
$router->get('/categories/creer', 'CategoriesController@creer');
$router->post('/categories/creer', 'CategoriesController@creer');
$router->get('/categories/modifier/(\d+)', 'CategoriesController@modifier');
$router->post('/categories/modifier/(\d+)', 'CategoriesController@modifier');
$router->get('/categories/supprimer/(\d+)', 'CategoriesController@supprimer');

// -- Worker --
$router->post('worker/run', 'WorkerController@run');
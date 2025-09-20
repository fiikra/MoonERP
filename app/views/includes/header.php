<?php
// This is your new, complete header file (e.g., /app/views/inc/header.php)
// Start the session for user authentication, messages, etc.

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $data['titre'] ?? 'Moon ERP 🌙'; ?></title>
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">
    
    <style>
        :root {
            --sidebar-width: 280px;
            --sidebar-bg: #2c3e50;
            --sidebar-link-color: #bdc3c7;
            --sidebar-link-hover-bg: #34495e;
            --sidebar-link-active-color: #ffffff;
            --md-primary-color: #007bff;
            --md-shadow-1: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --md-shadow-2: 0 3px 6px rgba(0,0,0,0.16), 0 3px 6px rgba(0,0,0,0.23);
        }
        body { background-color: #f4f6f9; font-family: "Roboto", sans-serif; }
        .main-wrapper { display: flex; min-height: 100vh; }
        .sidebar {
            width: var(--sidebar-width); background-color: var(--sidebar-bg); color: #fff;
            position: fixed; top: 0; left: 0; height: 100%;
            overflow-y: auto; transition: margin-left 0.3s; z-index: 1030;
        }
        .sidebar-header { padding: 1.25rem; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-header .logo { font-size: 1.5rem; color: #fff; font-weight: 700; text-decoration: none; }
        .sidebar-menu { padding: 1rem 0; }
        .nav-item .nav-link {
            display: flex; align-items: center; padding: 0.9rem 1.5rem;
            color: var(--sidebar-link-color); transition: all 0.2s; font-weight: 500;
        }
        .nav-item .nav-link:hover { color: #fff; background-color: var(--sidebar-link-hover-bg); }
        .nav-item .nav-link.active { color: var(--sidebar-link-active-color); background-color: var(--md-primary-color); }
        .nav-item .nav-link .material-icons { font-size: 22px; margin-right: 1.25rem; width: 24px; text-align: center; }
        .nav-item .collapse .nav-link { padding-left: 4.5rem; font-size: 0.9rem; }
        .content-wrapper { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); transition: margin-left 0.3s; }
        .topbar {
            background-color: #fff; padding: 0.75rem 1.5rem; box-shadow: var(--md-shadow-1);
            display: flex; justify-content: flex-end; align-items: center;
            position: sticky; top: 0; z-index: 1020;
        }
        .main-content { padding: 1.5rem; }
        .card { border: none; box-shadow: var(--md-shadow-1); }
        @media (max-width: 992px) {
            .sidebar { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar.active { margin-left: 0; }
            .content-wrapper { margin-left: 0; width: 100%; }
            .topbar { justify-content: space-between; }
        }

        .exit-item {
    display: flex;
    justify-content: center;   /* centers horizontally */
    align-items: center;       /* centers vertically if li has height */
    margin-top: 15px;
  }
         .md-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    background-color: #f44336; /* Material Red */
    color: white;
    border: none;
    border-radius: 4px;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 500;
    letter-spacing: .5px;
    cursor: pointer;
    transition: background 0.3s ease, box-shadow 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,.2);
  }

  .md-btn:hover {
    background-color: #d32f2f; /* darker red on hover */
    box-shadow: 0 4px 8px rgba(0,0,0,.3);
  }

  .md-btn:active {
    background-color: #b71c1c;
    box-shadow: 0 2px 4px rgba(0,0,0,.2);
  }

  .material-icons {
    font-size: 20px;
  }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <nav class="sidebar">
            <div class="sidebar-header">
                <a href="/dashboard" class="logo">Moon<strong>ERP 🌙</strong></a>
            </div>
            <ul class="nav flex-column sidebar-menu">
                <li class="nav-item">
                    <a class="nav-link" href="/dashboard"><span class="material-icons">dashboard</span> Tableau de Bord</a>
                </li>
                <?php if (isset($_SESSION['user_nom'])) : ?>
                
                <?php if (Auth::can('pos_utiliser')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/pos"><span class="material-icons">point_of_sale</span> Point de Vente</a>
                </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="collapse" href="#menuVentes" role="button">
                        <span class="material-icons">receipt_long</span> Ventes
                        <span class="material-icons ms-auto">expand_more</span>
                    </a>
                    <div class="collapse" id="menuVentes">
                        <ul class="nav flex-column">
                            <?php if (Auth::can('devis_clients_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/DevisClients">Devis Clients</a></li><?php endif; ?>
                             <?php if (Auth::can('factures_creer')): ?><li class="nav-item"><a class="nav-link" href="/factures/creer">Créer Facture</a></li><?php endif; ?>
                            <?php if (Auth::can('ticket_voir')): ?><li class="nav-item"><a class="nav-link" href="/factures/tickets">Tickets POS</a></li><?php endif; ?>
                            <?php if (Auth::can('factures_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/factures">Factures</a></li><?php endif; ?>
                           <?php if (Auth::can('avoirs_creer')): ?><li class="nav-item"><a class="nav-link" href="/ventes/retourPos">Retours POS</a></li><?php endif; ?>
                        </ul>
                    </div>
                </li>

                 <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="collapse" href="#menuLivraisons" role="button">
                        <span class="material-icons">local_shipping</span> Livraisons
                        <span class="material-icons ms-auto">expand_more</span>
                    </a>
                    <div class="collapse" id="menuLivraisons">
                        <ul class="nav flex-column">
                            <?php if (Auth::can('livraisons_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/livraisons">Suivi des Livraisons</a></li><?php endif; ?>
                            <?php if (Auth::can('livraisons_gerer')): ?><li class="nav-item"><a class="nav-link" href="/livraisons/historique">Historique Livraisons</a></li><?php endif; ?>
                        </ul>
                    </div>
                </li>
                
              <li class="nav-item">
    <a class="nav-link" data-bs-toggle="collapse" href="#menuStock" role="button">
        <span class="material-icons">inventory_2</span> Achat & Stock
        <span class="material-icons ms-auto">expand_more</span>
    </a>
    <div class="collapse" id="menuStock">
        <ul class="nav flex-column">
            <?php if (Auth::can('achats_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/achats">Cdes Fournisseurs</a></li><?php endif; ?>
            
            <?php if (Auth::can('achats_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/achats/devis">Devis Fournisseurs</a></li><?php endif; ?>

            <?php if (Auth::can('articles_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/articles">Articles</a></li><?php endif; ?>
            <?php if (Auth::can('cat_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/categories">Catégories</a></li><?php endif; ?>
             <?php if (Auth::can('stock_gerer')): ?>
                <li class="nav-item"><a class="nav-link" href="/emplacements"><b>Emplacements de Stock</b></a></li>
            <?php endif; ?>
                <?php if (Auth::can('stock_gerer')): ?><li class="nav-item"><a class="nav-link" href="/inventaires">Inventaires</a></li><?php endif; ?>
       </ul>
    </div>
</li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="collapse" href="#menuFinance" role="button">
                        <span class="material-icons">account_balance_wallet</span> Finance
                        <span class="material-icons ms-auto">expand_more</span>
                    </a>
                    <div class="collapse" id="menuFinance">
                        <ul class="nav flex-column">
                            <?php if (Auth::can('achats_gerer')): ?><li class="nav-item"><a class="nav-link" href="/facturesfournisseurs">Factures Fournisseurs</a></li><?php endif; ?>
                            <?php if (Auth::can('avoirs_fournisseurs_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/avoirsfournisseurs">Avoirs Fournisseurs</a></li><?php endif; ?>
                             <?php if (Auth::can('paiements_encaisser')): ?><li class="nav-item"><a class="nav-link" href="/paiements">Encaissements</a></li><?php endif; ?>
                             <?php if (Auth::can('avoirs_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/avoirs">Avoirs (Retours)</a></li><?php endif; ?>
                             <?php if (Auth::can('paiements_encaisser')): ?><li class="nav-item"><a class="nav-link" href="/remboursements">Remboursements</a></li><?php endif; ?>
                              
         
         
                            </ul>
                    </div>
                </li>

                <?php if (Auth::can('tiers_voir_liste')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/tiers"><span class="material-icons">groups</span> Tiers</a>
                </li>
                <?php endif; ?>
                
                <?php if (get_param('module_services_active') == '1' && Auth::can('services_gerer')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/services"><span class="material-icons">build_circle</span> Services</a>
                </li>
                <?php endif; ?>

                <?php if (Auth::can('rapports_voir')): ?>
                <li class="nav-item">
                     <a class="nav-link" data-bs-toggle="collapse" href="#menuRapports" role="button">
                        <span class="material-icons">analytics</span> Rapports
                        <span class="material-icons ms-auto">expand_more</span>
                    </a>
                     <div class="collapse" id="menuRapports">
                         <ul class="nav flex-column">
                            <li class="nav-item"><a class="nav-link" href="/rapports/ventes">Ventes & Bénéfices</a></li>
                            <li class="nav-item"><a class="nav-link" href="/rapports/tresorerie">Trésorerie</a></li>
                            <li class="nav-item"><a class="nav-link" href="/rapports/livraisons">Livraisons</a></li>
                         </ul>
                     </div>
                </li>
                <?php endif; ?>

                <?php if (Auth::can('utilisateurs_voir_liste')): ?>
                <li class="nav-item">
                     <a class="nav-link" data-bs-toggle="collapse" href="#menuAdmin" role="button">
                        <span class="material-icons">admin_panel_settings</span> Administration
                        <span class="material-icons ms-auto">expand_more</span>
                    </a>
                     <div class="collapse" id="menuAdmin">
                         <ul class="nav flex-column">
                             <?php if (Auth::can('utilisateurs_voir_liste')): ?><li class="nav-item"><a class="nav-link" href="/utilisateurs">Utilisateurs</a></li><?php endif; ?>
                             <?php if (Auth::can('permissions_gerer')): ?><li class="nav-item"><a class="nav-link" href="/roles">Rôles</a></li><?php endif; ?>
                             <?php if (Auth::can('permissions_gerer')): ?><li class="nav-item"><a class="nav-link" href="/permissions">Permissions</a></li><?php endif; ?>
                             
                                <?php if (Auth::can('livreurs_gerer')): ?><li class="nav-item"><a class="nav-link" href="/livreurs">Livreurs</a></li><?php endif; ?> 
                             <?php if (Auth::can('parametres_gerer')): ?><li class="nav-item"><a class="nav-link" href="/parametres">Paramètres</a></li><?php endif; ?>
                             <?php if (Auth::can('logs_voir')): ?><li class="nav-item"><a class="nav-link" href="/logs">Journal des Logs</a></li><?php endif; ?>
                             <?php if (Auth::can('backups_gerer')): ?><li class="nav-item"><a class="nav-link" href="/backups">Sauvegardes</a></li><?php endif; ?>
                         </ul>
                     </div>
                </li>
                <?php endif; ?>
                <li class="nav-item text-center">
  <button id="logBtn" class="btn btn-info">
    View Logs
  </button>
</li>
                <?php endif; // End of user session check ?>
               <li class="nav-item exit-item">
                   <button id="exitBtn" class="md-btn">
  <span class="material-icons">exit_to_app</span>
  Exit
</button>
<script>
  const { ipcRenderer } = require("electron");
  document.getElementById("exitBtn").addEventListener("click", () => {
    ipcRenderer.send("exit-app");
  });
</script>
                </li>
            </ul>
        </nav>

        <div class="content-wrapper">
            <?php if (isset($_SESSION['user_nom'])) : ?>
            <header class="topbar">
                
                 <button class="btn d-lg-none" type="button" id="sidebar-toggler"><span class="material-icons">menu</span></button>
                <div class="ms-auto d-flex align-items-center">
                      <div class="nav-item dropdown me-3">
                        <a class="nav-link text-dark position-relative" href="#" id="notificationBell" role="button" data-bs-toggle="dropdown">
                            <span class="material-icons" style="font-size: 1.5rem;">notifications</span>
                            <span id="notification-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none;"></span>
                        </a>
                        <ul id="notification-dropdown" class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="notificationBell">
                            <li><p class="text-center text-muted p-2">Chargement...</p></li>
                        </ul>
                        
                    </div>
                    <span class="me-3">Bonjour, <strong><?php echo htmlspecialchars($_SESSION['user_nom']); ?></strong></span>
                    <a href="/utilisateurs/logout" class="btn btn-danger btn-sm"><span class="material-icons me-1" style="font-size: 1.2em;">logout</span> Déconnexion</a>
                </div>
                <?php endif; ?>
            </header>
            <main class="main-content">
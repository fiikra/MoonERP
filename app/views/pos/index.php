<?php
// /app/views/pos/index.php

// Assuming $data contains all necessary initial data from the controller
$articles = $data['articles'] ?? [];
$categories = $data['categories'] ?? [];
$livreurs = $data['livreurs'] ?? []; // Delivery personnel
$caisse_session = $data['caisse_session'] ?? null; // Cash register session status
$parametres = $data['parametres'] ?? [];
$auto_print = $parametres['pos_auto_print_ticket'] ?? '0';

// Helper to encode data for JS
function json_encode_for_js($data)
{
    return htmlspecialchars(json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point de Vente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        /* --- CORE THEME & VARIABLES --- */
        :root {
            --bs-blue: #0d6efd;
            --bs-indigo: #6610f2;
            --bs-purple: #6f42c1;
            --bs-pink: #d63384;
            --bs-red: #dc3545;
            --bs-orange: #fd7e14;
            --bs-yellow: #ffc107;
            --bs-green: #198754;
            --bs-teal: #20c997;
            --bs-cyan: #0dcaf0;
            --bs-white: #fff;
            --bs-gray: #6c757d;
            --bs-gray-dark: #343a40;
            --bs-primary: #ff0080; /* Material Pink */
            --bs-secondary: #6c757d;
            --bs-success: #2dce89;
            --bs-info: #11cdef;
            --bs-warning: #fb6340;
            --bs-danger: #f5365c;
            --bs-light: #f8f9fa;
            --bs-dark: #212529;
            --bs-font-sans-serif: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Liberation Sans", sans-serif;
            --bs-body-font-family: var(--bs-font-sans-serif);
            --bs-body-font-size: 1rem;
            --bs-body-font-weight: 400;
            --bs-body-line-height: 1.5;
            --bs-body-color: #495057;
            --bs-body-bg: #f5f7f9;
            --bs-border-radius: .5rem;
            --bs-box-shadow: 0 4px 6px -1px rgba(0,0,0,.1),0 2px 4px -1px rgba(0,0,0,.06);
            --bs-box-shadow-sm: 0 2px 4px rgba(0,0,0,0.07);
        }

        /* --- GENERAL STYLING --- */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--bs-body-font-family);
            font-size: var(--bs-body-font-size);
            font-weight: var(--bs-body-font-weight);
            line-height: var(--bs-body-line-height);
            color: var(--bs-body-color);
            background-color: var(--bs-body-bg);
            -webkit-text-size-adjust: 100%;
            -webkit-tap-highlight-color: rgba(0, 0, 0, 0);
            height: 100vh;
            overflow: hidden;
        }

        /* --- POS APPLICATION LAYOUT --- */
        #pos-app { display: flex; flex-direction: column; height: 100vh; }
        .pos-header {
            background-color: var(--bs-dark); color: white; padding: .5rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
            flex-shrink: 0; z-index: 1010; box-shadow: var(--bs-box-shadow);
        }
        .pos-main { display: flex; flex-grow: 1; overflow: hidden; }

        /* --- BUTTONS --- */
        .btn {
            display: inline-block; font-weight: 600; line-height: 1.5; color: #67748e; text-align: center;
            vertical-align: middle; cursor: pointer; user-select: none; background-color: transparent;
            border: 1px solid transparent; padding: .625rem 1.25rem; font-size: .875rem;
            border-radius: var(--bs-border-radius); transition: all .15s ease-in;
        }
        .btn-primary { background-image: linear-gradient(310deg, #7928ca, #ff0080); color: white; box-shadow: 0 4px 7px -1px rgba(0,0,0,.11),0 2px 4px -1px rgba(0,0,0,.07); }
        .btn-secondary { background-color: #f8f9fa; border-color: #f8f9fa; color: var(--bs-dark); }
        .btn-success { background-image: linear-gradient(310deg, #2dce89, #2dcecc); color: white; }
        .btn-danger { background-image: linear-gradient(310deg, #f5365c, #f56036); color: white; }
        .btn i { margin-right: 0.5rem; }

        /* --- HEADER & TABS --- */
        .pos-header .left-controls, .pos-header .right-controls { display: flex; align-items: center; gap: .75rem; }
        .pos-header .btn { background: rgba(255,255,255,0.1); color: white; border: none; }
        .held-sales-bar {
            background-color: #fff; padding: .5rem 1.5rem; display: flex;
            gap: .5rem; border-bottom: 1px solid #dee2e6; flex-shrink: 0; overflow-x: auto;
        }
        .held-sale-tab {
            padding: .5rem 1rem; border: 1px solid #dee2e6; border-radius: 2rem;
            cursor: pointer; white-space: nowrap; display: flex; align-items: center; gap: .5rem;
            transition: all .2s ease;
        }
        .held-sale-tab.active {
            background-image: linear-gradient(310deg, #7928ca, #ff0080);
            color: white; border-color: transparent; box-shadow: var(--bs-box-shadow-sm);
        }
        .held-sale-tab .close-held-sale {
            background: rgba(0,0,0,0.2); color:white; border-radius: 50%; width: 18px; height: 18px;
            display: flex; align-items: center; justify-content: center; font-size: 12px;
        }

        /* --- PRODUCT SECTION --- */
        .product-section { flex: 3; display: flex; flex-direction: column; padding: 1.5rem; overflow: hidden; }
        #search-product {
            width: 100%; padding: .75rem 1rem; border: 1px solid #dee2e6;
            border-radius: var(--bs-border-radius); font-size: 1rem; margin-bottom: 1rem;
        }
        .category-tabs { display: flex; overflow-x: auto; gap: .75rem; margin-bottom: 1.5rem; padding-bottom: .5rem; }
        .category-tab { padding: .5rem 1.25rem; border-radius: 20px; background-color: white; cursor: pointer; border: 1px solid #dee2e6; }
        .category-tab.active { background-color: var(--bs-dark); color: white; }
        .product-grid-container { flex: 1; overflow-y: auto; padding-right: 1rem; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 1rem; }
        .product-card {
            background: white; border-radius: var(--bs-border-radius);
            box-shadow: var(--bs-box-shadow-sm); cursor: pointer; border: 1px solid #e9ecef;
            text-align: center; padding: .5rem; transition: transform .2s ease, box-shadow .2s ease;
        }
        .product-card:hover { transform: translateY(-5px); box-shadow: var(--bs-box-shadow); }
        .product-card img { width: 100%; height: 100px; object-fit: cover; border-radius: calc(var(--bs-border-radius) - .25rem); margin-bottom: .5rem; }
        .product-name { font-weight: 600; font-size: .875rem; margin-bottom: .25rem; }
        .product-price { font-weight: 700; color: var(--bs-primary); }

        /* --- CART SECTION --- */
        .cart-section {
            flex: 2; max-width: 480px; display: flex; flex-direction: column;
            background-color: white; box-shadow: -5px 0 15px rgba(0, 0, 0, 0.05);
        }
        .cart-header { padding: 1rem 1.5rem; border-bottom: 1px solid #dee2e6; display:flex; justify-content:space-between; align-items:center; }
        .cart-items { flex-grow: 1; overflow-y: auto; padding: .5rem 1.5rem; }
        .cart-item { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 1rem; padding: .75rem 0; }
        .cart-item-img { width: 50px; height: 50px; object-fit: cover; border-radius: var(--bs-border-radius); }
        .cart-item-details { font-size: .9rem; }
        .cart-item-controls { display: flex; align-items: center; gap: .5rem; }
        .cart-item-qty { width: 40px; text-align: center; border: 1px solid #dee2e6; border-radius: 4px; padding: .25rem; }
        .qty-btn { width: 28px; height: 28px; border-radius: 50%; border: none; background-color: #f1f3f5; cursor: pointer; display:flex; align-items:center; justify-content:center; }
        .qty-btn.remove { background-color: #fff1f3; color: var(--bs-danger); }
        .empty-cart { text-align: center; padding: 4rem 1rem; color: var(--bs-gray); }
        .cart-footer { padding: 1rem 1.5rem; background-color: #f8f9fa; border-top: 1px solid #dee2e6; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: .5rem; }
        #discount-input { width:80px; text-align:right; border: 1px solid #ddd; border-radius: .25rem; padding: .25rem; }
        .total-row { font-weight: 700; font-size: 1.25rem; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #dee2e6; }
        .btn-checkout {
            width: 100%; padding: 1rem; background-image: linear-gradient(310deg, #2dce89, #2dcecc);
            color: white; border: none; border-radius: var(--bs-border-radius);
            font-weight: 700; font-size: 1.1rem; cursor: pointer;
        }
        .btn-checkout:disabled { background-image: none; background-color: #adb5bd; }

        /* --- CLIENT SEARCH --- */
        .client-search-container { padding: 1rem 1.5rem; border-bottom: 1px solid #dee2e6; position:relative; }
        #client-search-results {
            position: absolute; background: white; border: 1px solid #dee2e6;
            width: calc(100% - 3rem); max-height: 200px; overflow-y: auto; z-index: 1000;
            box-shadow: var(--bs-box-shadow); border-radius: var(--bs-border-radius);
        }
        .client-search-item { padding: .75rem; cursor: pointer; }
        .client-search-item:hover { background-color: var(--bs-light); }
        .selected-client-info {
            background-color: #e9f5ff; padding: .75rem; border-radius: var(--bs-border-radius);
            display: flex; justify-content: space-between; align-items: center; color: #0d6efd;
        }

        /* --- PAYMENT --- */
        .payment-methods { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .payment-btn { padding: .75rem; border: 1px solid #dee2e6; border-radius: 6px; background: white; cursor: pointer; }
        .payment-btn.active { background-image: linear-gradient(310deg, #7928ca, #ff0080); color: white; border-color:transparent; }
        .payment-btn:disabled { background-color: #e9ecef; color: #adb5bd; cursor: not-allowed; }
        .form-check-input { width: 3em; height: 1.5em; }

        /* --- MODALS --- */
        .modal {
            display: none; position: fixed; z-index: 1050; left: 0; top: 0;
            width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.5);
            align-items: center; justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background-color: #fefefe; margin: auto; padding: 2rem; border: none;
            width: 90%; max-width: 500px; border-radius: var(--bs-border-radius);
            box-shadow: var(--bs-box-shadow);
        }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #dee2e6; padding-bottom: 1rem; margin-bottom: 1rem; }
        .modal-footer { border-top: 1px solid #dee2e6; padding-top: 1rem; margin-top: 1rem; display: flex; justify-content: flex-end; gap: .5rem; }
        .form-control { width: 100%; padding: .5rem; border: 1px solid #ced4da; border-radius: .25rem; }
        .form-group { margin-bottom: 1rem; }

        /* --- RESPONSIVE DESIGN --- */
        @media (max-width: 1200px) {
            .cart-section { max-width: 400px; }
            .product-grid { grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); }
        }

        @media (max-width: 992px) {
            .pos-main { flex-direction: column; }
            .cart-section {
                position: fixed; top: 0; right: -100%; width: 90%; max-width: 420px;
                height: 100%; transition: right 0.3s ease-in-out; z-index: 1020;
            }
            .cart-section.open { right: 0; }
            .cart-overlay {
                display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background-color: rgba(0, 0, 0, 0.5); z-index: 1019;
            }
            .cart-overlay.open { display: block; }
            .cart-toggle {
                display: flex; position: fixed; bottom: 1.5rem; right: 1.5rem; width: 3.75rem; height: 3.75rem;
                border-radius: 50%; background-image: linear-gradient(310deg, #7928ca, #ff0080);
                color: white; align-items: center; justify-content: center;
                box-shadow: var(--bs-box-shadow); z-index: 1000; cursor: pointer; font-size:1.5rem;
            }
            .cart-badge {
                position: absolute; top: 0; right: 0; background-color: var(--bs-danger);
                border-radius: 50%; width: 1.5rem; height: 1.5rem; font-size: .8rem;
                display: flex; align-items: center; justify-content: center; border: 2px solid white;
            }
            .btn-close-cart { display:block; background:none; border:none; font-size:1.5rem; cursor:pointer; }
        }
    </style>
</head>

<body>
    <div id="pos-app" data-caisse-ouverte="<?= $caisse_session ? 'true' : 'false' ?>" data-auto-print="<?= htmlspecialchars($auto_print) ?>">

       <header class="pos-header">
    <div class="left-controls">
        <a href="/dashboard" class="btn" title="Tableau de bord"><i class="bi bi-speedometer2"></i></a>

        <?php if (get_param('gestion_multi_stock') == '1' && isset($data['emplacement_actif'])): ?>
            <a href="/pos/changer_emplacement" class="btn" title="Changer d'emplacement">
                <i class="bi bi-shop"></i> <strong>Emplacement : <?= htmlspecialchars($data['emplacement_actif']['nom']); ?></strong>
            </a>
        <?php endif; ?>
        <button class="btn" id="hold-sale-btn"><i class="bi bi-pause-circle"></i> Mettre en attente</button>
    </div>
    <div class="right-controls">
        <span>Caisse: <?= $caisse_session ? '<strong class="text-success">Ouverte</strong>' : '<strong class="text-danger">Fermée</strong>' ?></span>
        <?php if ($caisse_session): ?>
            <button class="btn btn-danger" id="close-register-btn"><i class="bi bi-door-closed"></i> Fermer</button>
        <?php else: ?>
            <button class="btn btn-success" id="open-register-btn"><i class="bi bi-door-open"></i> Ouvrir</button>
        <?php endif; ?>
    </div>
</header>

        <div class="held-sales-bar" id="held-sales-bar">
            </div>

        <main class="pos-main">
            <section class="product-section">
                <input type="text" id="search-product" class="form-control" placeholder="Scanner un code-barres ou rechercher un article...">
                <div class="category-tabs">
                    <div class="category-tab active" data-category="all">Tous</div>
                    <?php foreach ($categories as $category): ?>
                        <div class="category-tab" data-category="<?= $category['id'] ?>"><?= htmlspecialchars($category['nom']) ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="product-grid-container">
                    <div class="product-grid">
                        <?php foreach ($articles as $article): ?>
                            <div class="product-card" data-article="<?= json_encode_for_js($article) ?>">
                                <img src="<?= htmlspecialchars($article['image'] ?? '/assets/img/default-product.png') ?>" alt="<?= htmlspecialchars($article['designation']) ?>" onerror="this.onerror=null;this.src='/assets/img/default-product.png';">
                                <div class="product-name"><?= htmlspecialchars($article['designation']) ?></div>
                                <div class="product-price"><?= number_format($article['prix_vente_ht'], 2) ?> DA</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="cart-section" id="cart-section">
                <div class="cart-header">
                    <h4>Panier</h4>
                    <button id="btn-close-cart" class="d-lg-none">&times;</button>
                </div>
 <div class="client-search-container">
                    <div id="selected-client-info" style="display:none;"></div>
                    <input type="text" id="client-search-input" class="form-control" placeholder="Rechercher un client...">
                    <div id="client-search-results" style="display:none;"></div>
                </div>

                <div id="credit-usage-container" class="px-3" style="display: none;">
                    <div class="alert alert-success d-flex justify-content-between align-items-center p-2 mt-2" style="background-color: #e9f5ff; color:#0d6efd; border:1px solid #b6d4fe; border-radius: var(--bs-border-radius);">
                        <span>Crédit: <strong id="available-credit">0.00 DA</strong></span>
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="use-credit-checkbox"><label class="form-check-label" for="use-credit-checkbox">Utiliser</label></div>
                    </div>
                </div>

                <div id="credit-usage-container" class="px-3" style="display: none;">
                    <div class="alert alert-success d-flex justify-content-between align-items-center p-2 mt-2" style="background-color: #e9f5ff; color:#0d6efd; border:1px solid #b6d4fe; border-radius: var(--bs-border-radius);">
                        <span>Crédit: <strong id="available-credit">0.00 DA</strong></span>
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="use-credit-checkbox"><label class="form-check-label" for="use-credit-checkbox">Utiliser</label></div>
                    </div>
                </div>

                <div class="cart-items" id="cart-items">
                    <div class="empty-cart"><i class="bi bi-cart3" style="font-size: 3rem;"></i><p>Le panier est vide</p></div>
                </div>
                
                <div class="cart-footer">
                    <div class="summary-row"><span>Sous-Total HT</span><span id="summary-subtotal">0.00 DA</span></div>
                    <div class="summary-row"><span>Remise (DA)</span><input type="number" id="discount-input" value="0"></div>
                    <div class="summary-row"><span>Livraison (DA)</span><span id="summary-delivery">0.00 DA</span></div>
                    <div class="summary-row total-row"><span>Total à Payer</span><span id="summary-total">0.00 DA</span></div>

                    <div class="payment-methods mt-3">
                        <button class="payment-btn active" data-method="Especes"><i class="bi bi-cash-coin"></i> Espèces</button>
                        <button class="payment-btn" data-method="TPE"><i class="bi bi-credit-card"></i> TPE</button>
                        <button class="payment-btn" data-method="Virement" disabled><i class="bi bi-receipt"></i> Virement</button>
                        <button class="payment-btn" data-method="Credit" disabled><i class="bi bi-clock-history"></i> Crédit</button>
                    </div>
                     <div class="form-group mt-2" id="payment-reference-container" style="display: none;">
                        <input type="text" id="reference-input" class="form-control" placeholder="Référence de paiement...">
                    </div>
                     <div class="form-check form-switch p-0 d-flex align-items-center mt-3">
                        <input class="form-check-input ms-0 me-2" type="checkbox" id="delivery-checkbox">
                        <label class="form-check-label" for="delivery-checkbox">Planifier une Livraison</label>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button id="btn-checkout" class="btn-checkout" disabled><i class="bi bi-check2-circle"></i> Finaliser la Vente</button>
                    </div>
                </div>
            </section>
        </main>

        <div class="cart-toggle d-lg-none" id="cart-toggle">
            <i class="bi bi-cart3"></i>
            <div class="cart-badge" id="cart-badge">0</div>
        </div>
        <div class="cart-overlay" id="cart-overlay"></div>
    </div>

    <div id="open-register-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Ouvrir la Caisse</h3></div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="montant-initial">Fond de caisse initial (DA)</label>
                    <input type="number" id="montant-initial" class="form-control" value="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-close>Annuler</button>
                <button id="confirm-open-register" class="btn btn-success">Confirmer</button>
            </div>
        </div>
    </div>

    <div id="close-register-modal" class="modal">
        <div class="modal-content">
             <div class="modal-header"><h3>Fermer la Caisse</h3></div>
            <div class="modal-body">
                <p>Veuillez compter le montant total en espèces dans la caisse.</p>
                <div class="form-group">
                    <label for="montant-final">Montant final compté (DA)</label>
                    <input type="number" id="montant-final" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-close>Annuler</button>
                <button id="confirm-close-register" class="btn btn-danger">Confirmer la Fermeture</button>
            </div>
        </div>
    </div>
    
    <div id="delivery-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Options de Livraison</h3></div>
            <div class="modal-body">
                 <div class="form-check form-switch mb-3 p-0 d-flex align-items-center">
                    <input class="form-check-input ms-0 me-2" type="checkbox" id="pay-on-delivery-checkbox">
                    <label class="form-check-label" for="pay-on-delivery-checkbox"><strong>Paiement à la livraison</strong></label>
                </div>
                <div class="form-group">
                    <label for="delivery-address">Adresse de livraison</label>
                    <textarea id="delivery-address" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label for="delivery-livreur">Livreur</label>
                    <select id="delivery-livreur" class="form-control">
                        <option value="">Sélectionner un livreur</option>
                        <?php foreach ($livreurs as $livreur): ?>
                            <option value="<?= $livreur['id'] ?>"><?= htmlspecialchars($livreur['nom_complet']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <input type="checkbox" id="free-delivery-checkbox">
                    <label for="free-delivery-checkbox">Livraison gratuite</label>
                </div>
                <div class="form-group" id="delivery-cost-container">
                    <label for="delivery-cost">Coût de la livraison (DA)</label>
                    <input type="number" id="delivery-cost" class="form-control" value="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button id="cancel-delivery-btn" class="btn btn-secondary">Annuler</button>
                <button id="confirm-delivery-options" class="btn btn-primary">Valider</button>
            </div>
        </div>
    </div>

    <div id="post-sale-options-modal" class="modal">
        <div class="modal-content" style="text-align:center;">
            <i class="bi bi-check-circle-fill" style="font-size: 4rem; color: var(--bs-success);"></i>
            <h4 class="mt-3">Vente Réussie !</h4>
            <p>Ticket N°: <strong id="success-ticket-number"></strong></p>
            <p class="mt-4">Que souhaitez-vous faire ?</p>
            <div class="modal-footer" style="justify-content: center;">
                <button id="post-sale-print-btn" class="btn btn-primary"><i class="bi bi-printer"></i> Imprimer Ticket</button>
                <button id="post-sale-close-btn" class="btn btn-secondary">Fermer</button>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const PosApp = {
        // STATE
        activeCartIndex: -1, 
        heldSales: [],
        articles: <?= json_encode($articles) ?>,

        // ELEMENTS
        elements: {
            app: document.getElementById('pos-app'),
            // Header & Tabs
            openRegisterBtn: document.getElementById('open-register-btn'),
            closeRegisterBtn: document.getElementById('close-register-btn'),
            holdSaleBtn: document.getElementById('hold-sale-btn'),
            heldSalesBar: document.getElementById('held-sales-bar'),
            // Products
            searchInput: document.getElementById('search-product'),
            categoryTabs: document.querySelectorAll('.category-tab'),
            productGrid: document.querySelector('.product-grid'),
            // Cart
            cartItems: document.getElementById('cart-items'),
            discountInput: document.getElementById('discount-input'),
            summarySubtotal: document.getElementById('summary-subtotal'),
            summaryDelivery: document.getElementById('summary-delivery'),
            summaryTotal: document.getElementById('summary-total'),
            // Client & Credit
            clientSearchInput: document.getElementById('client-search-input'),
            clientSearchResults: document.getElementById('client-search-results'),
            selectedClientInfo: document.getElementById('selected-client-info'),
            creditUsageContainer: document.getElementById('credit-usage-container'),
            availableCreditSpan: document.getElementById('available-credit'),
            useCreditCheckbox: document.getElementById('use-credit-checkbox'),
            // Payment
            paymentBtns: document.querySelectorAll('.payment-btn'),
            paymentReferenceContainer: document.getElementById('payment-reference-container'),
            referenceInput: document.getElementById('reference-input'),
            checkoutBtn: document.getElementById('btn-checkout'),
            // Delivery
            deliveryCheckbox: document.getElementById('delivery-checkbox'),
            payOnDeliveryCheckbox: document.getElementById('pay-on-delivery-checkbox'),
            cancelDeliveryBtn: document.getElementById('cancel-delivery-btn'),
            deliveryCostContainer: document.getElementById('delivery-cost-container'),
            freeDeliveryCheckbox: document.getElementById('free-delivery-checkbox'),
            // Modals
            modals: {
                openRegister: document.getElementById('open-register-modal'),
                closeRegister: document.getElementById('close-register-modal'),
                delivery: document.getElementById('delivery-modal'),
                postSaleOptions: document.getElementById('post-sale-options-modal'),
            },
            // Mobile
            cartToggle: document.getElementById('cart-toggle'),
            cartOverlay: document.getElementById('cart-overlay'),
            cartSection: document.getElementById('cart-section'),
            btnCloseCart: document.getElementById('btn-close-cart'),
            cartBadge: document.getElementById('cart-badge'),
        },

        // INITIALIZATION
        init() {
            this.heldSales.push(this.createEmptySale());
            this.activeCartIndex = 0;
            this.setupEventListeners();
            this.updateUI();
            // Automatically focus on the product search input on load (for non-mobile)
            if (window.innerWidth > 992) { 
                this.elements.searchInput.focus();
            }
        },

        createEmptySale() {
            return {
                cart: [], client: null, discount: 0, credit_used: 0,
                delivery: { address: '', cost: 0, livreur_id: null, isPayOnDelivery: false },
            };
        },

        // EVENT LISTENERS
        setupEventListeners() {
            // Product selection
            this.elements.productGrid.addEventListener('click', e => {
                const card = e.target.closest('.product-card');
                if (card) this.addToCart(JSON.parse(card.dataset.article));
            });
            this.elements.searchInput.addEventListener('input', () => this.filterProducts());
            this.elements.categoryTabs.forEach(tab => tab.addEventListener('click', e => this.filterByCategory(e.currentTarget)));

            // Cart interactions
            this.elements.cartItems.addEventListener('click', e => {
                const button = e.target.closest('.qty-btn');
                if (!button) return;
                const id = button.dataset.id;
                if (button.classList.contains('plus')) this.updateQuantity(id, 1);
                if (button.classList.contains('minus')) this.updateQuantity(id, -1);
                if (button.classList.contains('remove')) this.updateQuantity(id, 0, true);
            });
             this.elements.cartItems.addEventListener('change', e => {
                if(e.target.classList.contains('cart-item-qty')) {
                    this.updateQuantity(e.target.dataset.id, parseInt(e.target.value), false, true);
                }
            });
            this.elements.discountInput.addEventListener('input', e => {
                this.getActiveSale().discount = parseFloat(e.target.value) || 0;
                this.calculateTotals();
            });
            this.elements.useCreditCheckbox.addEventListener('change', () => this.calculateTotals());

            // Client search
            this.elements.clientSearchInput.addEventListener('keyup', e => this.searchClients(e.target.value));

            // Held Sales
            this.elements.holdSaleBtn.addEventListener('click', () => this.holdSale());
            this.elements.heldSalesBar.addEventListener('click', e => {
                const tab = e.target.closest('.held-sale-tab');
                if (!tab) return;
                const index = parseInt(tab.dataset.index);
                if (e.target.classList.contains('close-held-sale')) {
                    this.closeHeldSale(index);
                } else {
                    this.recallSale(index);
                }
            });

            // Payment & Checkout
            this.elements.paymentBtns.forEach(btn => btn.addEventListener('click', e => this.selectPaymentMethod(e.currentTarget)));
            this.elements.checkoutBtn.addEventListener('click', () => this.processCheckout());

            // Delivery
            this.elements.deliveryCheckbox.addEventListener('change', e => {
                if (e.target.checked) this.showModal('delivery');
                else this.resetDeliveryOptions();
            });
            this.elements.cancelDeliveryBtn.addEventListener('click', () => {
                this.elements.deliveryCheckbox.checked = false;
                this.resetDeliveryOptions();
                this.hideModal('delivery-modal');
            });
            this.elements.freeDeliveryCheckbox.addEventListener('change', e => {
                this.elements.deliveryCostContainer.style.display = e.target.checked ? 'none' : 'block';
                if (e.target.checked) document.getElementById('delivery-cost').value = 0;
            });
             document.getElementById('confirm-delivery-options').addEventListener('click', () => this.saveDeliveryOptions());

            // Modals & Header Buttons
            this.elements.openRegisterBtn?.addEventListener('click', () => this.showModal('openRegister'));
            this.elements.closeRegisterBtn?.addEventListener('click', () => this.showModal('closeRegister'));
            document.querySelectorAll('.modal [data-close]').forEach(el => el.addEventListener('click', () => this.hideModal(el.closest('.modal').id)));
            document.getElementById('confirm-open-register').addEventListener('click', () => this.openRegister());
            document.getElementById('confirm-close-register').addEventListener('click', () => this.closeRegister());
           
            // Mobile drawer
            this.elements.cartToggle.addEventListener('click', () => this.toggleCartDrawer(true));
            this.elements.btnCloseCart.addEventListener('click', () => this.toggleCartDrawer(false));
            this.elements.cartOverlay.addEventListener('click', () => this.toggleCartDrawer(false));
        },

        // UI UPDATE & RENDER
        updateUI() {
            const sale = this.getActiveSale();
            if (!sale) return;
            this.renderCartItems(sale.cart);
            this.renderClientInfo(sale.client);
            this.renderHeldSalesTabs();
            this.elements.discountInput.value = sale.discount;
            const isDeliveryConfigured = sale.delivery.address || sale.delivery.cost > 0 || sale.delivery.livreur_id;
            this.elements.deliveryCheckbox.checked = isDeliveryConfigured;
            this.elements.payOnDeliveryCheckbox.checked = sale.delivery.isPayOnDelivery || false;
            this.calculateTotals();
            this.updatePaymentOptions();
        },
        renderCartItems(cart) {
            const container = this.elements.cartItems;
            if (cart.length === 0) {
                container.innerHTML = `<div class="empty-cart"><i class="bi bi-cart3" style="font-size: 3rem;"></i><p>Le panier est vide</p></div>`;
            } else {
                container.innerHTML = cart.map(item => `
                    <div class="cart-item">
                        <img src="${item.image || '/assets/img/default-product.png'}" class="cart-item-img" onerror="this.onerror=null;this.src='/assets/img/default-product.png';">
                        <div class="cart-item-details">
                            <div class="fw-bold">${item.designation}</div>
                            <div class="text-muted small">${item.qte} x ${parseFloat(item.prix_vente_ht).toFixed(2)} DA</div>
                        </div>
                        <div class="cart-item-controls">
                            <button class="qty-btn minus" data-id="${item.id}">-</button>
                            <input type="number" class="cart-item-qty" value="${item.qte}" data-id="${item.id}">
                            <button class="qty-btn plus" data-id="${item.id}">+</button>
                            <button class="qty-btn remove" data-id="${item.id}"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
            const totalQty = cart.reduce((sum, item) => sum + item.qte, 0);
            this.elements.cartBadge.textContent = totalQty;
            this.elements.cartBadge.style.display = totalQty > 0 ? 'flex' : 'none';
        },
        renderClientInfo(client) {
            if (client) {
                this.elements.selectedClientInfo.innerHTML = `<span><i class="bi bi-person-check-fill"></i> ${client.nom_raison_sociale}</span><button id="remove-client-btn" class="btn-close"></button>`;
                this.elements.selectedClientInfo.style.display = 'flex';
                this.elements.clientSearchInput.style.display = 'none';
                document.getElementById('remove-client-btn').addEventListener('click', () => {
                    this.getActiveSale().client = null;
                    this.getActiveSale().credit_used = 0; // Reset credit usage
                    this.elements.useCreditCheckbox.checked = false;
                    this.elements.creditUsageContainer.style.display = 'none';
                    this.updateUI();
                });
            } else {
                this.elements.selectedClientInfo.style.display = 'none';
                this.elements.clientSearchInput.style.display = 'block';
                this.elements.clientSearchInput.value = '';
                this.elements.creditUsageContainer.style.display = 'none';
                this.elements.useCreditCheckbox.checked = false;
            }
        },
        renderHeldSalesTabs() {
            let tabsHtml = '';
            this.heldSales.forEach((sale, index) => {
                const isActive = index === this.activeCartIndex;
                const isCurrentSale = index === 0;
                const tabLabel = isCurrentSale ? 'Vente Actuelle' : `Vente ${index}`;
                const closeBtn = !isCurrentSale ? `<span class="close-held-sale">&times;</span>` : '';
                tabsHtml += `<div class="held-sale-tab ${isActive ? 'active' : ''}" data-index="${index}">${tabLabel} ${closeBtn}</div>`;
            });
            this.elements.heldSalesBar.innerHTML = tabsHtml;
        },

        calculateTotals() {
            const sale = this.getActiveSale();
            if (!sale) return;

            const subtotal = sale.cart.reduce((sum, item) => sum + (parseFloat(item.prix_vente_ht) * item.qte), 0);
            const total_before_credit = subtotal - sale.discount + sale.delivery.cost;
            
            let credit_to_use = 0;
            if (this.elements.useCreditCheckbox.checked && sale.client && sale.client.solde_credit < 0) {
                const available_credit = -sale.client.solde_credit;
                credit_to_use = Math.min(available_credit, total_before_credit);
            }
            sale.credit_used = credit_to_use;

            const final_total = total_before_credit - credit_to_use;
            
            this.elements.summarySubtotal.textContent = subtotal.toFixed(2) + ' DA';
            this.elements.summaryDelivery.textContent = sale.delivery.cost.toFixed(2) + ' DA';
            this.elements.summaryTotal.textContent = final_total.toFixed(2) + ' DA';
            this.elements.checkoutBtn.disabled = sale.cart.length === 0 || !this.isCaisseOpen();
        },

        // CORE LOGIC
        getActiveSale() { return this.heldSales[this.activeCartIndex]; },
        isCaisseOpen() { return this.elements.app.dataset.caisseOuverte === 'true'; },
        addToCart(article) {
            if (!this.isCaisseOpen()) { alert("Veuillez ouvrir la caisse avant d'ajouter des articles."); return; }
            const cart = this.getActiveSale().cart;
            const existingItem = cart.find(item => item.id === article.id);
            if (existingItem) {
                existingItem.qte++;
            } else {
                cart.push({ ...article, qte: 1 });
            }
            this.updateUI();
        },
        updateQuantity(articleId, value, remove = false, absolute = false) {
            const cart = this.getActiveSale().cart;
            const itemIndex = cart.findIndex(item => item.id == articleId);
            if (itemIndex > -1) {
                if (remove) {
                    cart.splice(itemIndex, 1);
                } else if (absolute) {
                     cart[itemIndex].qte = value;
                } else {
                    cart[itemIndex].qte += value;
                }
                if (cart[itemIndex] && cart[itemIndex].qte <= 0) {
                    cart.splice(itemIndex, 1);
                }
            }
            this.updateUI();
        },

      async searchClients(query) {
    if (query.length < 2) {
        this.elements.clientSearchResults.style.display = 'none';
        return;
    }
    try {
        // Use a standard GET request, just like in your old file
        const response = await fetch(`/search_clients.php?q=${encodeURIComponent(query)}`);
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        // Expect a direct JSON array as the response
        const clients = await response.json(); 

        // Render the results
        this.elements.clientSearchResults.innerHTML = clients.map(client =>
            `<div class="client-search-item" data-client='${JSON.stringify(client)}'>${client.nom_raison_sociale}</div>`
        ).join('');
        this.elements.clientSearchResults.style.display = 'block';

        // Add event listeners to the new result items
        document.querySelectorAll('.client-search-item').forEach(item => {
            item.addEventListener('click', e => {
                this.selectClient(JSON.parse(e.currentTarget.dataset.client));
            });
        });

    } catch (error) {
        console.error('Failed to search for clients:', error);
        this.elements.clientSearchResults.style.display = 'none';
    }
},
        selectClient(client) {
            const sale = this.getActiveSale();
            sale.client = client;
            this.elements.clientSearchResults.style.display = 'none';
            if (client.solde_credit < 0) {
                this.elements.availableCreditSpan.textContent = (-client.solde_credit).toFixed(2) + ' DA';
                this.elements.creditUsageContainer.style.display = 'block';
            } else {
                this.elements.creditUsageContainer.style.display = 'none';
                this.elements.useCreditCheckbox.checked = false;
            }
            this.updateUI();
        },

        updatePaymentOptions() {
            const client = this.getActiveSale().client;
            document.querySelector('.payment-btn[data-method="Virement"]').disabled = !client;
            document.querySelector('.payment-btn[data-method="Credit"]').disabled = !client;
            const activeBtn = document.querySelector('.payment-btn.active');
            if (activeBtn.disabled) {
                this.selectPaymentMethod(document.querySelector('.payment-btn[data-method="Especes"]'));
            }
        },
        selectPaymentMethod(selectedBtn) {
            if (selectedBtn.disabled) return;
            this.elements.paymentBtns.forEach(btn => btn.classList.remove('active'));
            selectedBtn.classList.add('active');
            const method = selectedBtn.dataset.method;
            this.elements.paymentReferenceContainer.style.display = (method === 'TPE' || method === 'Virement') ? 'block' : 'none';
        },

        // HELD SALES
        holdSale() {
            if (this.heldSales.length > 5) { alert("Maximum 5 ventes en attente."); return; }
            this.activeCartIndex = this.heldSales.length;
            this.heldSales.push(this.createEmptySale());
            this.updateUI();
        },
        recallSale(index) {
            this.activeCartIndex = index;
            this.updateUI();
        },
        closeHeldSale(index) {
            if (index === 0) return;
            if (confirm(`Voulez-vous vraiment supprimer la Vente ${index} ?`)) {
                this.heldSales.splice(index, 1);
                if (this.activeCartIndex >= index) {
                    this.activeCartIndex = Math.max(0, this.activeCartIndex - 1);
                }
                this.updateUI();
            }
        },
        resetCurrentSale() {
            this.heldSales[0] = this.createEmptySale();
            this.activeCartIndex = 0;
            this.updateUI();
        },

        // CHECKOUT & POST-SALE
        async processCheckout() {
            const sale = this.getActiveSale();
            if (!sale || sale.cart.length === 0) return;
            const paymentMethod = document.querySelector('.payment-btn.active').dataset.method;
            const reference = this.elements.referenceInput.value.trim();
            if ((paymentMethod === 'Virement' || paymentMethod === 'TPE') && !reference) {
                alert("Une référence de paiement est obligatoire."); return;
            }
            this.elements.checkoutBtn.disabled = true;
            this.elements.checkoutBtn.innerHTML = `<i class="bi bi-hourglass-split"></i> Traitement...`;
            const saleData = {
                cart: sale.cart, client: sale.client, discount: sale.discount,
                delivery: sale.delivery, credit_used: sale.credit_used || 0,
                payment: { method: paymentMethod, reference: reference }
            };
            const response = await this.apiCall('/pos/api_finaliserVente', saleData);
            if (response.success) {
                if (this.elements.app.dataset.autoPrint === '1') {
                    window.open(`/pos/imprimerTicket/${response.facture_id}`, '_blank');
                    this.closeActiveSale();
                } else {
                    this.showPostSaleModal(response.numero_facture, response.facture_id);
                }
            } else {
                alert('Erreur: ' + (response.message || 'Échec de la vente.'));
            }
            this.elements.checkoutBtn.disabled = false;
            this.elements.checkoutBtn.innerHTML = '<i class="bi bi-check2-circle"></i> Finaliser la Vente';
        },
        showPostSaleModal(ticketNumber, factureId) {
            const modal = this.elements.modals.postSaleOptions;
            modal.querySelector('#success-ticket-number').textContent = ticketNumber;
            const printBtn = modal.querySelector('#post-sale-print-btn');
            const closeBtn = modal.querySelector('#post-sale-close-btn');
            const newPrintBtn = printBtn.cloneNode(true); printBtn.parentNode.replaceChild(newPrintBtn, printBtn);
            const newCloseBtn = closeBtn.cloneNode(true); closeBtn.parentNode.replaceChild(newCloseBtn, closeBtn);
            newPrintBtn.addEventListener('click', () => {
                window.open(`/pos/imprimerTicket/${factureId}`, '_blank');
                this.hideModal('post-sale-options-modal');
                this.closeActiveSale();
            });
            newCloseBtn.addEventListener('click', () => {
                this.hideModal('post-sale-options-modal');
                this.closeActiveSale();
            });
            this.showModal('postSaleOptions');
        },
        closeActiveSale() {
            const activeIndex = this.activeCartIndex;
            if (activeIndex > 0) {
                this.heldSales.splice(activeIndex, 1);
                this.activeCartIndex = 0;
            } else {
                this.resetCurrentSale();
            }
            this.updateUI();
            // **CHANGE**: Refocus on the search input for the next sale (on larger screens)
            if (window.innerWidth > 992) {
                this.elements.searchInput.focus();
            }
        },

        // MODAL & API HELPERS
        showModal(modalKey) {
            if (this.elements.modals[modalKey]) this.elements.modals[modalKey].classList.add('active');
        },
        hideModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.classList.remove('active');
        },
        async apiCall(endpoint, data) {
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(data)
                });
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                return await response.json();
            } catch (error) {
                console.error("API Call Error:", error);
                return { success: false, message: error.message };
            }
        },

        // CAISSE & DELIVERY
        async openRegister() {
            const montant = document.getElementById('montant-initial').value;
            const response = await this.apiCall('/pos/api_caisse/ouvrir', { montant_initial: montant });
            if (response.success) window.location.reload();
            else alert(response.message);
        },
        async closeRegister() {
            const montant = document.getElementById('montant-final').value;
            const response = await this.apiCall('/pos/api_caisse/fermer', { montant_final: montant });
            if (response.success) window.location.href = '/';
            else alert(response.message);
        },
        saveDeliveryOptions() {
            const address = document.getElementById('delivery-address').value.trim();
            const livreurId = document.getElementById('delivery-livreur').value;
            if (address === '' || livreurId === '') {
                alert("L'adresse et le livreur sont obligatoires."); return;
            }
            const sale = this.getActiveSale();
            sale.delivery.address = address;
            sale.delivery.livreur_id = livreurId;
            sale.delivery.cost = parseFloat(document.getElementById('delivery-cost').value) || 0;
            sale.delivery.isPayOnDelivery = this.elements.payOnDeliveryCheckbox.checked;
            this.hideModal('delivery-modal');
            this.updateUI();
        },
        resetDeliveryOptions() {
            const sale = this.getActiveSale();
            if (sale) sale.delivery = { address: '', cost: 0, livreur_id: null, isPayOnDelivery: false };
            this.calculateTotals();
        },

        // UTILITY
        filterProducts() {
            const query = this.elements.searchInput.value.toLowerCase().trim();
            const activeCategory = document.querySelector('.category-tab.active').dataset.category;
            document.querySelectorAll('.product-card').forEach(card => {
                const articleData = JSON.parse(card.dataset.article);
                const nameMatch = articleData.designation.toLowerCase().includes(query);
                const barcodeMatch = articleData.code_barre && articleData.code_barre.toLowerCase().includes(query);
                const categoryMatch = (activeCategory === 'all' || articleData.categorie_id == activeCategory);
                card.style.display = ((nameMatch || barcodeMatch) && categoryMatch) ? 'block' : 'none';
            });
        },
        filterByCategory(selectedTab) {
            this.elements.categoryTabs.forEach(tab => tab.classList.remove('active'));
            selectedTab.classList.add('active');
            this.filterProducts();
        },
        toggleCartDrawer(open) {
            this.elements.cartSection.classList.toggle('open', open);
            this.elements.cartOverlay.classList.toggle('open', open);
        },
    };

    PosApp.init();
});
</script>
</body>
</html>
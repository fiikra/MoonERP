 <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4cc9f0;
            --danger-color: #f72585;
            --success-color: #4ad66d;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            background-color: #f8f9fa;
            height: 100vh;
            overflow: hidden;
        }
        
        #pos-app {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        
        .pos-header {
            background-color: white;
            padding: 0.75rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
        }
        
        .pos-logo {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        
        .pos-main {
            display: flex;
            flex: 1;
            overflow: hidden;
            flex-direction: column;
        }
        
        @media (min-width: 992px) {
            .pos-main {
                flex-direction: row;
            }
        }
        
        .product-section {
            flex: 3;
            display: flex;
            flex-direction: column;
            padding: 1rem;
            overflow: hidden;
            background-color: #f1f3f5;
        }
        
        .cart-section {
            flex: 2;
            display: flex;
            flex-direction: column;
            background-color: white;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            z-index: 10;
        }
        
        .search-container {
            padding: 0.5rem 1rem;
            background-color: white;
            border-radius: 8px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        #search-product {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 1rem;
        }
        
        .product-grid-container {
            flex: 1;
            overflow-y: auto;
            padding-right: 0.5rem;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            padding-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
        }
        
        .product-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            cursor: pointer;
            border: 1px solid transparent;
        }
        
        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-color: var(--primary-color);
        }
        
        .product-card:active {
            transform: translateY(0);
        }
        
        .product-card .product-name {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            word-break: break-word;
        }
        
        .product-card .product-price {
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1rem;
        }
        
        .product-card .product-stock {
            font-size: 0.75rem;
            color: #6c757d;
        }
        
        .cart-header {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 0 1rem;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f3f5;
        }
        
        .cart-item-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .cart-item-qty {
            width: 2rem;
            text-align: center;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 0.25rem;
        }
        
        .qty-btn {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 50%;
            border: none;
            background-color: #f1f3f5;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .qty-btn:hover {
            background-color: #e9ecef;
        }
        
        .cart-summary {
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            background-color: #f8f9fa;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .total-row {
            font-weight: 700;
            font-size: 1.1rem;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #dee2e6;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
            margin: 1rem 0;
        }
        
        .payment-btn {
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background-color: white;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        
        .payment-btn:hover {
            border-color: var(--primary-color);
            background-color: #f8f9ff;
        }
        
        .payment-btn.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .btn-checkout {
            width: 100%;
            padding: 1rem;
            background-color: var(--success-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .btn-checkout:hover {
            background-color: #3ac45a;
        }
        
        .btn-checkout:disabled {
            background-color: #adb5bd;
            cursor: not-allowed;
        }
        
        .empty-cart {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6c757d;
            padding: 2rem;
            text-align: center;
        }
        
        /* Mobile drawer effect for cart */
        @media (max-width: 991px) {
            .cart-section {
                position: fixed;
                top: 0;
                right: -100%;
                width: 100%;
                height: 100%;
                transition: right 0.3s ease;
                z-index: 1000;
            }
            
            .cart-section.open {
                right: 0;
            }
            
            .cart-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0,0,0,0.5);
                z-index: 999;
                opacity: 0;
                pointer-events: none;
                transition: opacity 0.3s ease;
            }
            
            .cart-overlay.open {
                opacity: 1;
                pointer-events: all;
            }
        }
        
        /* Floating cart button for mobile */
        .cart-toggle {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 100;
            cursor: pointer;
        }
        
        .cart-badge {
            position: absolute;
            top: -0.5rem;
            right: -0.5rem;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 1.5rem;
            height: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        /* Animation for adding items */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 0.3s ease;
        }
        
        /* Category tabs */
        .category-tabs {
            display: flex;
            overflow-x: auto;
            padding: 0.5rem 1rem;
            gap: 0.5rem;
            margin-bottom: 1rem;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .category-tab {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background-color: #f1f3f5;
            color: #495057;
            font-size: 0.85rem;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .category-tab.active {
            background-color: var(--primary-color);
            color: white;
        }
    </style>

    <div id="pos-app">
        
        
        <main class="pos-main">
            <!-- Product Section -->
            <section class="product-section">
                <div class="search-container">
                    <input type="text" id="search-product" placeholder="Rechercher un produit...">
                </div>
                
               <div class="category-tabs">
    <div class="category-tab active" data-category="all" style="background-color:#6c757d;color:white">
        <i class="bi bi-grid-fill"></i> Tous
    </div>
    <?php foreach ($data['categories'] as $category): ?>
        <div class="category-tab" 
             data-category="<?= $category['id'] ?>"
             style="background-color:<?= $category['couleur'] ?>;color:white">
            <?= htmlspecialchars($category['nom']) ?>
        </div>
    <?php endforeach; ?>
</div>
                
                <div class="product-grid-container">
                    <div class="product-grid" id="product-grid">
                        <?php foreach($data['articles'] as $article): ?>
                            <div class="product-card" 
                                 data-id="<?php echo $article['id']; ?>"
                                 data-designation="<?php echo htmlspecialchars(strtolower($article['designation'])); ?>"
                                 data-reference="<?php echo htmlspecialchars(strtolower($article['reference'])); ?>"
                                 data-category="<?php echo htmlspecialchars($article['categorie_id'] ?? ''); ?>"
                                 data-stock="<?php echo $article['stock_disponible'] ?? 0; ?>">
                                <div class="product-name"><?php echo htmlspecialchars($article['designation']); ?></div>
                                <div class="product-price"><?php echo number_format($article['prix_vente_ht'] * (1 + $article['tva_taux']), 2); ?> DA</div>
                                <?php if (isset($article['stock_disponible'])): ?>
                                    <div class="product-stock">Stock: <?php echo $article['stock_disponible']; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            
            <!-- Cart Section -->
            <section class="cart-section" id="cart-section">
                <div class="cart-header">
                    <h3>Panier</h3>
                    <button id="btn-close-cart" class="btn btn-sm btn-outline-danger d-lg-none">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
                
                <div class="cart-items" id="cart-items">
                    <!-- Cart items will be loaded here dynamically -->
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Total HT:</span>
                        <span id="total-ht">0.00 DA</span>
                    </div>
                    <div class="summary-row">
                        <span>TVA:</span>
                        <span id="total-tva">0.00 DA</span>
                    </div>
                    <div class="summary-row">
                        <span>Timbre:</span>
                        <span id="timbre">0.00 DA</span>
                    </div>
                    <div class="summary-row total-row">
                        <span>Total TTC:</span>
                        <span id="total-ttc">0.00 DA</span>
                    </div>
                    
                    <div class="mt-3">
                        <label>Client</label>
                        <select class="form-select" id="client-select">
                            <option value="0">Comptoir (Anonyme)</option>
                            <?php foreach ($data['clients'] as $client): ?>
                                <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['nom_raison_sociale']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mt-3">
                        <label>Méthode de Paiement</label>
                        <div class="payment-methods">
                            <button class="payment-btn active" data-method="cash">
                                <i class="bi bi-cash-coin"></i> Espèces
                            </button>
                            <button class="payment-btn" data-method="card">
                                <i class="bi bi-credit-card"></i> Carte
                            </button>
                            <button class="payment-btn" data-method="check">
                                <i class="bi bi-bank"></i> Chèque
                            </button>
                            <button class="payment-btn" data-method="credit" id="credit-btn">
                                <i class="bi bi-clock-history"></i> Crédit
                            </button>
                        </div>
                    </div>
                    
                    <div id="payment-reference" class="mt-3" style="display: none;">
                        <label id="reference-label">Référence de paiement</label>
                        <input type="text" class="form-control" id="reference-input" placeholder="Numéro de transaction/chèque">
                    </div>
                    
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="ticket-mode" checked>
                        <label class="form-check-label" for="ticket-mode">Ticket simple (sans facture)</label>
                    </div>
                    
                    <button id="btn-checkout" class="btn-checkout mt-3" disabled>
                        <i class="bi bi-check-circle"></i> Finaliser la vente
                    </button>
                    
                    <button id="btn-clear-cart" class="btn btn-outline-danger w-100 mt-2">
                        <i class="bi bi-trash"></i> Vider le panier
                    </button>
                </div>
            </section>
        </main>
        
        <!-- Mobile cart toggle -->
        <div class="cart-toggle d-lg-none" id="cart-toggle">
            <i class="bi bi-cart3" style="font-size: 1.5rem;"></i>
            <div class="cart-badge" id="cart-badge">0</div>
        </div>
        
        <!-- Mobile cart overlay -->
        <div class="cart-overlay" id="cart-overlay"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize POS application
            const posApp = {
                cart: [],
                selectedPayment: 'cash',
                clientId: 0,
                paymentReference: '',
                isTicketMode: true,
                
                init: function() {
                    this.loadCartFromSession();
                    this.setupEventListeners();
                    this.updateCartUI();
                },
                
                loadCartFromSession: function() {
                    // Load cart from server via AJAX
                    fetch('/ventes/api_getCart')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.cart = data.cart;
                                this.updateCartUI();
                            }
                        });
                },
                
                setupEventListeners: function() {
                    // Product click
                    document.querySelectorAll('.product-card').forEach(card => {
                        card.addEventListener('click', () => this.addToCart(card.dataset.id));
                    });
                    
                    // Search functionality
                    const searchInput = document.getElementById('search-product');
                    searchInput.addEventListener('input', this.debounce(() => {
                        this.filterProducts(searchInput.value.toLowerCase());
                    }, 300));
                    
                    // Category tabs
                    document.querySelectorAll('.category-tab').forEach(tab => {
                        tab.addEventListener('click', () => {
                            document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
                            tab.classList.add('active');
                            this.filterByCategory(tab.dataset.category);
                        });
                    });
                    
                    // Payment method selection
                    document.querySelectorAll('.payment-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            document.querySelectorAll('.payment-btn').forEach(b => b.classList.remove('active'));
                            btn.classList.add('active');
                            this.selectedPayment = btn.dataset.method;
                            this.togglePaymentReference();
                            this.updateCheckoutButton();
                        });
                    });
                    
                    // Client selection
                    document.getElementById('client-select').addEventListener('change', (e) => {
                        this.clientId = e.target.value;
                        this.updateCheckoutButton();
                    });
                    
                    // Ticket mode toggle
                    document.getElementById('ticket-mode').addEventListener('change', (e) => {
                        this.isTicketMode = e.target.checked;
                    });
                    
                    // Payment reference
                    document.getElementById('reference-input').addEventListener('input', (e) => {
                        this.paymentReference = e.target.value;
                    });
                    
                    // Checkout button
                    document.getElementById('btn-checkout').addEventListener('click', () => this.processCheckout());
                    
                    // Clear cart button
                    document.getElementById('btn-clear-cart').addEventListener('click', () => this.clearCart());
                    
                    // Mobile cart toggle
                    document.getElementById('cart-toggle').addEventListener('click', () => this.toggleCart());
                    document.getElementById('btn-close-cart').addEventListener('click', () => this.toggleCart());
                    document.getElementById('cart-overlay').addEventListener('click', () => this.toggleCart());
                },
                
                addToCart: function(productId) {
                    fetch(`/ventes/api_addToCart/${productId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.cart = data.cart;
                            this.updateCartUI();
                            
                            // Visual feedback
                            const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
                            if (productCard) {
                                productCard.classList.add('pulse');
                                setTimeout(() => productCard.classList.remove('pulse'), 300);
                            }
                        }
                    });
                },
                
                updateCartItem: function(itemId, quantity) {
                    if (quantity < 1) {
                        this.removeFromCart(itemId);
                        return;
                    }
                    
                    fetch(`/ventes/api_updateCartItem/${itemId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ quantity })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.cart = data.cart;
                            this.updateCartUI();
                        }
                    });
                },
                
                removeFromCart: function(itemId) {
                    fetch(`/ventes/api_removeFromCart/${itemId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.cart = data.cart;
                            this.updateCartUI();
                        }
                    });
                },
                
                clearCart: function() {
                    if (this.cart.length === 0) return;
                    if (!confirm('Voulez-vous vraiment vider le panier ?')) return;
                    
                    fetch('/ventes/api_clearCart', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.cart = [];
                            this.updateCartUI();
                        }
                    });
                },
                
                updateCartUI: function() {
                    const cartItemsContainer = document.getElementById('cart-items');
                    const cartBadge = document.getElementById('cart-badge');
                    
                    // Update cart badge
                    const totalItems = this.cart.reduce((sum, item) => sum + item.qte, 0);
                    cartBadge.textContent = totalItems;
                    
                    if (this.cart.length === 0) {
                        cartItemsContainer.innerHTML = `
                            <div class="empty-cart">
                                <i class="bi bi-cart-x" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <p>Votre panier est vide</p>
                                <p class="text-muted">Cliquez sur des produits pour les ajouter</p>
                            </div>
                        `;
                        document.getElementById('btn-checkout').disabled = true;
                        this.updateTotals();
                        return;
                    }
                    
                    // Generate cart items HTML
                    let html = '';
                    this.cart.forEach(item => {
                        const itemTotal = item.prix_vente_ht * item.qte * (1 + item.tva_taux);
                        
                        html += `
                            <div class="cart-item" data-id="${item.id}">
                                <div>
                                    <div class="fw-bold">${item.designation}</div>
                                    <div class="text-muted small">${item.reference || ''}</div>
                                    <div class="text-success">${itemTotal.toFixed(2)} DA</div>
                                </div>
                                <div class="cart-item-controls">
                                    <button class="qty-btn minus" data-id="${item.id}">-</button>
                                    <input type="number" class="cart-item-qty" value="${item.qte}" min="1" data-id="${item.id}">
                                    <button class="qty-btn plus" data-id="${item.id}">+</button>
                                    <button class="qty-btn btn-danger remove" data-id="${item.id}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    
                    cartItemsContainer.innerHTML = html;
                    
                    // Add event listeners to quantity controls
                    document.querySelectorAll('.minus').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const itemId = e.target.dataset.id;
                            const item = this.cart.find(i => i.id == itemId);
                            if (item) this.updateCartItem(itemId, item.qte - 1);
                        });
                    });
                    
                    document.querySelectorAll('.plus').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const itemId = e.target.dataset.id;
                            const item = this.cart.find(i => i.id == itemId);
                            if (item) this.updateCartItem(itemId, item.qte + 1);
                        });
                    });
                    
                    document.querySelectorAll('.cart-item-qty').forEach(input => {
                        input.addEventListener('change', (e) => {
                            const itemId = e.target.dataset.id;
                            const newQty = parseInt(e.target.value);
                            if (!isNaN(newQty) && newQty > 0) {
                                this.updateCartItem(itemId, newQty);
                            }
                        });
                    });
                    
                    document.querySelectorAll('.remove').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const itemId = e.target.dataset.id;
                            this.removeFromCart(itemId);
                        });
                    });
                    
                    this.updateTotals();
                    this.updateCheckoutButton();
                },
                
                updateTotals: function() {
                    const totalHT = this.cart.reduce((sum, item) => sum + (item.prix_vente_ht * item.qte), 0);
                    const totalTVA = this.cart.reduce((sum, item) => sum + (item.prix_vente_ht * item.qte * item.tva_taux), 0);
                    const totalTTC = totalHT + totalTVA;
                    const timbre = totalTTC > 0 ? 1.00 : 0;
                    
                    document.getElementById('total-ht').textContent = totalHT.toFixed(2) + ' DA';
                    document.getElementById('total-tva').textContent = totalTVA.toFixed(2) + ' DA';
                    document.getElementById('timbre').textContent = timbre.toFixed(2) + ' DA';
                    document.getElementById('total-ttc').textContent = (totalTTC + timbre).toFixed(2) + ' DA';
                },
                
                togglePaymentReference: function() {
                    const paymentRef = document.getElementById('payment-reference');
                    const referenceLabel = document.getElementById('reference-label');
                    const referenceInput = document.getElementById('reference-input');
                    
                    if (this.selectedPayment === 'card') {
                        paymentRef.style.display = 'block';
                        referenceLabel.textContent = 'Numéro de transaction';
                        referenceInput.placeholder = 'Numéro de transaction TPE';
                    } else if (this.selectedPayment === 'check') {
                        paymentRef.style.display = 'block';
                        referenceLabel.textContent = 'Numéro de chèque';
                        referenceInput.placeholder = 'Numéro de chèque';
                    } else {
                        paymentRef.style.display = 'none';
                    }
                },
                
                updateCheckoutButton: function() {
                    const checkoutBtn = document.getElementById('btn-checkout');
                    
                    if (this.cart.length === 0) {
                        checkoutBtn.disabled = true;
                        return;
                    }
                    
                    if (this.selectedPayment === 'credit') {
                        checkoutBtn.disabled = this.clientId === '0';
                        checkoutBtn.innerHTML = '<i class="bi bi-clock-history"></i> Vente à crédit';
                    } else {
                        checkoutBtn.disabled = false;
                        checkoutBtn.innerHTML = '<i class="bi bi-check-circle"></i> Finaliser la vente';
                    }
                },
                
                processCheckout: function() {
                    const checkoutBtn = document.getElementById('btn-checkout');
                    checkoutBtn.disabled = true;
                    checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Traitement...';
                    
                    const formData = {
                        client_id: this.clientId,
                        methode_paiement: this.selectedPayment,
                        reference_paiement: this.paymentReference,
                        mode_walker: this.isTicketMode ? 1 : 0
                    };
                    
                    const endpoint = this.selectedPayment === 'credit' ? 
                        '/ventes/api_finalizeCreditSale' : '/ventes/api_finalizeSale';
                    
                    fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(formData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Show success message
                            alert('Vente enregistrée avec succès!');
                            
                            // Reset cart
                            this.cart = [];
                            this.updateCartUI();
                            
                            // Print ticket if needed
                            if (this.isTicketMode && data.ticket_url) {
                                window.open(data.ticket_url, '_blank');
                            }
                        } else {
                            alert('Erreur: ' + (data.message || 'Échec de la vente'));
                        }
                    })
                    .catch(error => {
                        alert('Erreur réseau: ' + error.message);
                    })
                    .finally(() => {
                        checkoutBtn.disabled = false;
                        checkoutBtn.innerHTML = '<i class="bi bi-check-circle"></i> Finaliser la vente';
                    });
                },
                
                filterProducts: function(searchTerm) {
                    document.querySelectorAll('.product-card').forEach(card => {
                        const designation = card.dataset.designation;
                        const reference = card.dataset.reference;
                        
                        if (designation.includes(searchTerm) || reference.includes(searchTerm)) {
                            card.style.display = 'flex';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                },
                
                filterByCategory: function(categoryId) {
                    document.querySelectorAll('.product-card').forEach(card => {
                        if (categoryId === 'all' || card.dataset.category === categoryId) {
                            card.style.display = 'flex';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                },
                
                toggleCart: function() {
                    const cartSection = document.getElementById('cart-section');
                    const overlay = document.getElementById('cart-overlay');
                    
                    cartSection.classList.toggle('open');
                    overlay.classList.toggle('open');
                },
                
                debounce: function(func, wait) {
                    let timeout;
                    return function() {
                        const context = this;
                        const args = arguments;
                        clearTimeout(timeout);
                        timeout = setTimeout(() => func.apply(context, args), wait);
                    };
                }
            };
            
            // Initialize the POS app
            posApp.init();
            
            // Register service worker for offline capability
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').then(() => {
                    console.log('Service Worker registered');
                });
            }
            
            // WebSocket connection for real-time updates
            if (window.WebSocket) {
                const wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
                const ws = new WebSocket(wsProtocol + window.location.host + '/pos-updates');
                
                ws.onmessage = function(event) {
                    const data = JSON.parse(event.data);
                    if (data.type === 'price_update') {
                        // Update product price in UI if needed
                        const productCard = document.querySelector(`.product-card[data-id="${data.productId}"] .product-price`);
                        if (productCard) {
                            productCard.textContent = data.newPrice.toFixed(2) + ' DA';
                        }
                    } else if (data.type === 'stock_update') {
                        // Update product stock in UI if needed
                        const productStock = document.querySelector(`.product-card[data-id="${data.productId}"] .product-stock`);
                        if (productStock) {
                            productStock.textContent = 'Stock: ' + data.newStock;
                        }
                    }
                };
                
                ws.onclose = function() {
                    console.log('WebSocket disconnected');
                };
            }
        });
    </script>

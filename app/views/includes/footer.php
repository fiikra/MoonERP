<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.bootstrap5.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.html5.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.print.js"></script>
    <script src="/js/main.js"></script>
</body>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===================================================================
    // --- GESTION DES NOTIFICATIONS ---
    // ===================================================================
    const badge = document.getElementById('notification-badge');
    const dropdown = document.getElementById('notification-dropdown');

    async function fetchNotifications() {
        try {
            const response = await fetch('/notifications/api_get_notifications');
            const data = await response.json();

            // Mettre à jour le badge
            if (badge && data.count > 0) {
                badge.textContent = data.count;
                badge.style.display = 'block';
            } else if (badge) {
                badge.style.display = 'none';
            }

            // Mettre à jour la liste déroulante
            if (dropdown) {
                if (data.notifications.length > 0) {
                    dropdown.innerHTML = data.notifications.map(notif => {
                        const isUnread = notif.est_lu == 0 ? 'fw-bold' : '';
                        return `<li>
                            <a class="dropdown-item notification-item ${isUnread}" href="${notif.lien}" data-id="${notif.id}">
                                <small>${notif.type.replace('_', ' ')}</small>
                                <p class="mb-0 small">${notif.message}</p>
                            </a>
                        </li>`;
                    }).join('') + '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item text-center" href="/notifications">Voir tout</a></li>';
                } else {
                    dropdown.innerHTML = '<li><p class="text-center text-muted p-2 mb-0">Aucune notification</p></li>';
                }
                attachNotificationClickListeners();
            }

        } catch (e) {
            console.error("Impossible de charger les notifications.", e);
            if(dropdown) dropdown.innerHTML = '<li><p class="text-center text-danger p-2 mb-0">Erreur</p></li>';
        }
    }

    function attachNotificationClickListeners() {
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', async function(e) {
                e.preventDefault();
                const notifId = this.dataset.id;
                await fetch(`/notifications/api_marquer_comme_lue/${notifId}`);
                window.location.href = this.href;
            });
        });
    }

    // Lancement notifications
    fetchNotifications();
    setInterval(fetchNotifications, 120000); // Toutes les 2 minutes


    // ===================================================================
    // --- GESTION DES BACKUPS AUTOMATIQUES ---
    // ===================================================================
    function triggerBackup() {
        console.log("Lancement du backup automatique...");
        fetch("/backups/runAjaxBackup", {
            method: "GET",
            headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .then(res => res.json())
        .then(data => console.log("Réponse du backup:", data))
        .catch(err => console.error("Erreur du backup:", err));
    }

    // Lancement backup
    triggerBackup(); // Une fois au chargement
    setInterval(triggerBackup, 30 * 60 * 1000); // Toutes les 30 minutes


    // ===================================================================
    // --- VÉRIFICATION DES STATUTS DE FACTURES (NOUVEAU) ---
    // ===================================================================
    function verifierStatutsFactures() {
        console.log('Lancement de la vérification automatique des statuts de factures...');
        fetch('/facturesfournisseurs/mettreAJourStatutsAutomatiquement', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Vérification des statuts terminée. Factures mises à jour : ' + data.factures_mises_a_jour);
            } else {
                console.error('Erreur lors de la vérification des statuts :', data.message);
            }
        })
        .catch(error => {
            console.error('Erreur réseau ou serveur lors de la vérification des statuts.', error);
        });
    }
    
    // Lancement vérification statuts
    // On attend 10 secondes après le chargement de la page pour le premier lancement
    setTimeout(verifierStatutsFactures, 10000); 
    setInterval(verifierStatutsFactures, 30 * 60 * 1000); // Toutes les 30 minutes


    // ===================================================================
    // --- BOUTON LOGS ---
    // ===================================================================
    const logButton = document.getElementById("logBtn");
    if (logButton) {
        logButton.addEventListener("click", () => {
            window.location.href = "/parametres/system_log";
        });
    }

});
</script>
</html>
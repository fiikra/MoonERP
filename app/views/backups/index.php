  <style>
        body { background-color: #f8f9fa; }
        .card { box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, .075); }
        .storage-settings {
            display: none;
            border-left: 3px solid #0d6efd;
            padding-left: 1.5rem;
            margin-top: 1rem;
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 0.25rem;
        }
        .job-item { transition: opacity 0.5s ease-in-out; }
        .badge.bg-google { background-color: #4285F4; color: white; }
        .nav-tabs .nav-link { color: #6c757d; }
        .nav-tabs .nav-link.active { color: #000; font-weight: 500; }
        .toast-container { z-index: 1080; }
    </style>


<?php
// Set default values for parameters to avoid PHP notices.
$params = $data['parametres'];
$backup_method = $params['backup_method'] ?? 'cron';
$backup_storage_type = $params['backup_storage_type'] ?? 'local';
$backup_schedule = $params['backup_schedule'] ?? 'manual';
$backup_time = $params['backup_time'] ?? '03:00';
$mysqldump_path = $params['backup_mysqldump_path'] ?? '';
$ftp_host = $params['ftp_host'] ?? '';
$ftp_user = $params['ftp_user'] ?? '';
$ftp_path = $params['ftp_path'] ?? '/backups';
$google_drive_connected = $data['google_drive_connected'] ?? false;
$backup_cron_secret = $params['backup_cron_secret'] ?? '';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-shield-lock text-primary"></i> <?php echo $data['titre']; ?></h1>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-activity"></i> Jobs en arrière-plan</h5>
        </div>
        <div class="card-body">
            <div id="active-jobs-list">
                <?php if (empty($data['active_jobs'])): ?>
                    <p id="no-active-jobs" class="text-muted">Aucun job en arrière-plan en cours (ex: restaurations, etc.).</p>
                <?php else: ?>
                    <?php // The job list is populated by JavaScript ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="browser-time" style="font-weight:bold; font-size:16px; margin:10px 0; color:#2c3e50;">
  Browser time: loading...
</div>

<script>
function updateBrowserTime() {
    const now = new Date();
    const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    };
    document.getElementById("browser-time").textContent =
        "Browser time: " + now.toLocaleString([], options);
}

// First run
updateBrowserTime();
// Update every second
setInterval(updateBrowserTime, 1000);
</script>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="backup-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-backups-tab" data-bs-toggle="tab" data-bs-target="#all-backups-panel" type="button" role="tab"><i class="bi bi-hdd-stack-fill"></i> Toutes les Sauvegardes</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-panel" type="button" role="tab"><i class="bi bi-clock-history"></i> Historique des Tâches</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="manage-tab" data-bs-toggle="tab" data-bs-target="#manage-panel" type="button" role="tab"><i class="bi bi-play-circle-fill"></i> Créer une Sauvegarde</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings-panel" type="button" role="tab"><i class="bi bi-gear-fill"></i> Paramètres</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="restore-tab" data-bs-toggle="tab" data-bs-target="#restore-panel" type="button" role="tab"><i class="bi bi-exclamation-triangle-fill text-danger"></i> Zone de Restauration</button>
                </li>
            </ul>
        </div>
        
        <div class="card-body">
            <div class="tab-content" id="backup-tabs-content">

                <div class="tab-pane fade show active" id="all-backups-panel" role="tabpanel">
                    <h5 class="mb-3">Toutes les Sauvegardes Disponibles (Local & Distant)</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Fichier</th>
                                    <th>Date</th>
                                    <th>Taille</th>
                                    <th>Emplacement</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data['all_backups'])): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Aucune sauvegarde trouvée.</td></tr>
                                <?php else: ?>
                                    <?php foreach($data['all_backups'] as $backup): 
                                        $type = explode('-', $backup['name'])[0] ?? 'N/A';
                                        $location = $backup['location'];
                                        $is_local = $backup['is_local'];
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-<?php echo ($type === 'MANUAL') ? 'primary' : 'info'; ?>"><?php echo htmlspecialchars($type); ?></span>
                                            <strong title="<?php echo htmlspecialchars($backup['name']); ?>"><?php echo htmlspecialchars(substr($backup['name'], 0, 40)).(strlen($backup['name']) > 40 ? '...' : ''); ?></strong>
                                        </td>
                                        <td class="text-nowrap"><?php echo date('d/m/Y H:i', $backup['date']); ?></td>
                                        <td class="text-nowrap"><?php echo round($backup['size'] / 1024 / 1024, 2); ?> Mo</td>
                                        <td>
                                            <?php 
                                                $loc_badge = 'secondary'; $loc_icon = 'hdd';
                                                if ($location == 'FTP') { $loc_badge = 'info'; $loc_icon = 'server'; }
                                                if ($location == 'GOOGLE_DRIVE') { $loc_badge = 'google'; $loc_icon = 'google'; }
                                            ?>
                                            <span class="badge bg-<?php echo $loc_badge; ?>"><i class="bi bi-<?php echo $loc_icon; ?>"></i> <?php echo $location; ?></span>
                                            <?php if ($is_local): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Local</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <?php if ($is_local): ?>
                                                <a href="<?php url('backups/telecharger/' . $backup['name']); ?>" class="btn btn-sm btn-success" title="Télécharger"><i class="bi bi-download"></i></a>
                                            <?php endif; ?>
                                            <a href="<?php url('backups/confirmerRestauration/' . $backup['name'] . '/' . ($is_local ? 'true' : 'false')); ?>" class="btn btn-sm btn-warning" title="Restaurer"><i class="bi bi-arrow-counterclockwise"></i></a> <form action="<?php url('backups/supprimer/' . $backup['name'] . '/' . $location); ?>" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette sauvegarde de <?php echo $location; ?> ? Cette action est irréversible.');">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Supprimer de <?php echo $location; ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="history-panel" role="tabpanel">
                    <h5 class="mb-3">Historique des 25 Dernières Tâches Automatisées</h5>
                     <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Job ID</th>
                                    <th>Type</th>
                                    <th>Date de Fin</th>
                                    <th>Statut</th>
                                    <th>Message / Résultat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data['archived_jobs'])): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Aucun historique de tâche trouvé.</td></tr>
                                <?php else: ?>
                                    <?php foreach($data['archived_jobs'] as $job): 
                                        $status_badge = 'secondary';
                                        switch ($job['statut']) {
                                            case 'termine': $status_badge = 'success'; break;
                                            case 'erreur': $status_badge = 'danger'; break;
                                            case 'annule': $status_badge = 'warning'; break;
                                        }
                                    ?>
                                    <tr>
                                        <td>#<?php echo $job['id']; ?></td>
                                        <td class="text-nowrap"><?php echo str_replace('_', ' ', $job['type_job']); ?></td>
                                        <td class="text-nowrap"><?php echo date('d/m/Y H:i:s', strtotime($job['termine_le'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $status_badge; ?>"><?php echo htmlspecialchars($job['statut']); ?></span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($job['status_message']); ?></small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="manage-panel" role="tabpanel">
                     <div class="col-lg-8 mx-auto">
                        <h5 class="mb-3">Créer une Sauvegarde Manuelle Instantanée</h5>
                        <form id="manual-backup-form">
                            <div class="mb-3">
                                <label for="manual_storage_type" class="form-label"><strong>Destination</strong></label>
                                <select name="storage_type" id="manual_storage_type" class="form-select">
                                    <option value="local">Local (sur ce serveur)</option>
                                    <option value="ftp">FTP / SFTP</option>
                                    <option value="google_drive">Google Drive</option>
                                </select>
                            </div>

                            <div id="manual-ftp-settings" class="storage-settings">
                                <p class="fw-bold mb-2"><i class="bi bi-server"></i> Paramètres FTP/SFTP</p>
                                <div class="form-floating mb-2"><input type="text" name="ftp_host" class="form-control" placeholder="Hôte" value="<?php echo htmlspecialchars($ftp_host); ?>"><label>Hôte</label></div>
                                <div class="form-floating mb-2"><input type="text" name="ftp_user" class="form-control" placeholder="Utilisateur" value="<?php echo htmlspecialchars($ftp_user); ?>"><label>Utilisateur</label></div>
                                <div class="form-floating mb-2"><input type="password" name="ftp_pass" class="form-control" placeholder="Mot de passe" autocomplete="new-password"><label>Mot de passe</label></div>
                                <div class="form-floating mb-2"><input type="text" name="ftp_path" class="form-control" placeholder="Chemin distant" value="<?php echo htmlspecialchars($ftp_path); ?>"><label>Chemin distant</label></div>
                            </div>

                            <div id="manual-google-settings" class="storage-settings">
                                <p class="fw-bold"><i class="bi bi-google"></i> Google Drive Status</p>
                                <?php if ($google_drive_connected): ?>
                                    <span class="badge bg-google"><i class="bi bi-check-circle-fill"></i> Connecté</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill"></i> Non connecté</span>
                                    <a href="<?php url('backups/googleDriveAuth'); ?>" class="btn btn-primary btn-sm ms-2"><i class="bi bi-google"></i> Se connecter</a>
                                <?php endif; ?>
                            </div>

                            <div class="form-floating mt-3">
                                <input type="text" name="backup_comment" id="backup_comment" class="form-control" placeholder="Ex: Avant mise à jour">
                                <label for="backup_comment">Commentaire (Optionnel)</label>
                            </div>

                            <button type="submit" id="start-manual-backup" class="btn btn-primary btn-lg mt-3 w-100">
                                <i class="bi bi-play-circle"></i> Lancer la Sauvegarde
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="tab-pane fade" id="settings-panel" role="tabpanel">
                    <form id="settings-form" action="<?php url('parametres/sauvegarder'); ?>" method="post">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <h5>Automatisation</h5>
                                <div class="mb-3">
                                    <label class="form-label" for="backup_method">Méthode d'exécution</label>
                                    <select name="params[backup_method]" id="backup_method" class="form-select">
                                        <option value="cron" <?php if($backup_method == 'cron') echo 'selected'; ?>>Tâche CRON (Recommandé)</option>
                                        <option value="ajax" <?php if($backup_method == 'ajax') echo 'selected'; ?>>AJAX (Peu fiable)</option>
                                    </select>
                                </div>
                                
                                <div id="cron-settings-block" class="mb-3" style="display: <?php echo ($backup_method == 'cron') ? 'block' : 'none'; ?>;">
                                    <label for="backup_cron_secret" class="form-label">Clé Secrète pour Cron Job</label>
                                    <input type="text" name="params[backup_cron_secret]" id="backup_cron_secret" class="form-control" value="<?php echo htmlspecialchars($backup_cron_secret); ?>" placeholder="Ex: MySecretKey123">
                                    <div class="form-text bg-light border p-2 mt-2 rounded">
                                        <small>Utilisez cette commande dans votre tâche CRON :</small><br>
                                        <code class="user-select-all" style="word-wrap: break-word;">curl -s "<?php echo URL_ROOT; ?>/backups/runCronBackup?key=<span id="cron-secret-placeholder"><?php echo htmlspecialchars($backup_cron_secret ?: '[VOTRE_CLÉ]'); ?></span>"</code>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="backup_schedule">Fréquence</label>
                                    <select name="params[backup_schedule]" id="backup_schedule" class="form-select">
                                        <option value="manual" <?php if($backup_schedule == 'manual') echo 'selected'; ?>>Manuelle uniquement</option>
                                        <option value="daily" <?php if($backup_schedule == 'daily') echo 'selected'; ?>>Journalière</option>
                                        <option value="weekly" <?php if($backup_schedule == 'weekly') echo 'selected'; ?>>Hebdomadaire</option>
                                        <option value="monthly" <?php if($backup_schedule == 'monthly') echo 'selected'; ?>>Mensuelle</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="backup_time">Heure de la sauvegarde</label>
                                    <input type="time" name="params[backup_time]" id="backup_time" class="form-control" value="<?php echo htmlspecialchars($backup_time); ?>">
                                </div>
                                
                                <hr class="my-3">
                                <div class="d-grid">
                                    <button type="button" id="test-auto-backup-btn" class="btn btn-outline-primary">
                                        <i class="bi bi-robot"></i> Lancer un Test de Sauvegarde Automatique
                                    </button>
                                    <small class="form-text text-muted mt-2">
                                        Ceci déclenchera une sauvegarde immédiate en utilisant les paramètres sauvegardés ci-dessus, en ignorant la fréquence et l'heure planifiées.
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5>Destination Automatique</h5>
                                <div class="mb-3"><label for="auto_storage_type" class="form-label"><strong>Destination par défaut</strong></label><select name="params[backup_storage_type]" id="auto_storage_type" class="form-select"><option value="local" <?php if ($backup_storage_type == 'local') echo 'selected'; ?>>Local</option><option value="ftp" <?php if ($backup_storage_type == 'ftp') echo 'selected'; ?>>FTP / SFTP</option><option value="google_drive" <?php if ($backup_storage_type == 'google_drive') echo 'selected'; ?>>Google Drive</option></select></div>
                                <div id="auto-ftp-settings" class="storage-settings"><p class="fw-bold mb-2"><i class="bi bi-server"></i> Paramètres FTP/SFTP</p><div class="form-floating mb-2"><input type="text" name="params[ftp_host]" class="form-control" placeholder="Hôte" value="<?php echo htmlspecialchars($ftp_host); ?>"><label>Hôte</label></div><div class="form-floating mb-2"><input type="text" name="params[ftp_user]" class="form-control" placeholder="Utilisateur" value="<?php echo htmlspecialchars($ftp_user); ?>"><label>Utilisateur</label></div><div class="form-floating mb-2"><input type="password" name="params[ftp_pass]" class="form-control" placeholder="Mot de passe"><label>Mot de passe (laisser vide pour ne pas changer)</label></div><div class="form-floating mb-2"><input type="text" name="params[ftp_path]" class="form-control" placeholder="Chemin distant" value="<?php echo htmlspecialchars($ftp_path); ?>"><label>Chemin distant</label></div></div>
                                <div id="auto-google-settings" class="storage-settings"><p class="fw-bold"><i class="bi bi-google"></i> Google Drive Status</p><?php if ($google_drive_connected): ?><span class="badge bg-google"><i class="bi bi-check-circle-fill"></i> Connecté</span><a href="<?php url('backups/googleDriveAuth'); ?>" class="btn btn-secondary btn-sm ms-2">Changer Compte</a><?php else: ?><span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill"></i> Non connecté</span><a href="<?php url('backups/googleDriveAuth'); ?>" class="btn btn-primary btn-sm ms-2"><i class="bi bi-google"></i> Se connecter</a><?php endif; ?></div>
                            </div>
                            <div class="col-md-6">
                                <h5>Politique de Rétention</h5>
                                <div class="mb-3"><label for="retention_policy_type" class="form-label">Stratégie</label><select name="params[retention_policy_type]" id="retention_policy_type" class="form-select"><option value="none" <?php if (($params['retention_policy_type'] ?? 'none') == 'none') echo 'selected'; ?>>Ne rien supprimer</option><option value="count" <?php if (($params['retention_policy_type'] ?? 'none') == 'count') echo 'selected'; ?>>Garder les X dernières</option><option value="days" <?php if (($params['retention_policy_type'] ?? 'none') == 'days') echo 'selected'; ?>>Supprimer après X jours</option></select></div>
                                <div class="mb-3"><label for="retention_policy_value" class="form-label">Valeur (nombre de sauvegardes ou jours)</label><input type="number" name="params[retention_policy_value]" id="retention_policy_value" class="form-control" value="<?php echo htmlspecialchars($params['retention_policy_value'] ?? 7); ?>" min="1"></div>
                            </div>
                             <div class="col-md-6">
                                <h5>Configuration Avancée</h5>
                                <div class="mb-3">
                                    <label for="backup_mysqldump_path" class="form-label">Chemin manuel vers `mysqldump`</label>
                                    <input type="text" name="params[backup_mysqldump_path]" id="backup_mysqldump_path" class="form-control" value="<?php echo htmlspecialchars($mysqldump_path); ?>">
                                    <small class="form-text text-muted">Ex: C:\MoonERP\server\\mysql\bin\mysqldump.exe</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="backup_mysql_path" class="form-label">Chemin manuel vers `mysql` (pour la restauration)</label>
                                    <input type="text" name="params[backup_mysql_path]" id="backup_mysql_path" class="form-control" value="<?php echo htmlspecialchars($params['backup_mysql_path'] ?? ''); ?>">
                                    <small class="form-text text-muted">Ex: C:\MoonERP\server\\mysql\bin\mysql.exe</small>
                                </div>
                                </div>
                            </div>
                        </div>
                        <hr class="my-4">
                        <button type="submit" id="save-settings-btn" class="btn btn-success w-100"><i class="bi bi-save"></i> Sauvegarder la Configuration</button>
                    </form>
                </div>

                <div class="tab-pane fade" id="restore-panel" role="tabpanel">
                    <div class="alert alert-danger">
                        <h4 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> Zone de Danger !</h4>
                        <p>Restaurer une sauvegarde écrasera <strong>toutes les données actuelles</strong> (base de données et fichiers). Cette action est irréversible.</p>
                    </div>
                    <p>Pour restaurer à partir d'un fichier de sauvegarde qui n'est pas dans la liste (par exemple, depuis un autre serveur), vous pouvez l'envoyer ici.</p>
                    <form action="<?php url('backups/restaurer'); ?>" method="post" enctype="multipart/form-data" onsubmit="return confirm('ÊTES-VOUS ABSOLUMENT SÛR ? CETTE ACTION ÉCRASERA TOUTES VOS DONNÉES ACTUELLES.');">
                        <div class="input-group">
                            <input type="file" name="backup_file" class="form-control" accept=".zip" required>
                            <button type="submit" class="btn btn-danger"><i class="bi bi-upload"></i> Envoyer et Restaurer</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

    // --- GLOBALS & UTILS ---
    const activeJobs = <?php echo json_encode($data['active_jobs'] ?? []); ?>;
    const POLLING_INTERVAL = 5000; // 5 seconds
    const activeJobPollers = new Map();

    const showToast = (message, type = 'info') => {
        const toastContainer = document.querySelector('.toast-container');
        const toastId = 'toast-' + Date.now();
        const toastHTML = `
            <div id="${toastId}" class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>`;
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastEl = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    };

    const setupConditionalFields = (triggerId, containerId, valueCheck) => {
        const trigger = document.getElementById(triggerId);
        const container = document.getElementById(containerId);
        if (!trigger || !container) return;
        const toggleVisibility = () => container.style.display = (trigger.value === valueCheck) ? 'block' : 'none';
        trigger.addEventListener('change', toggleVisibility);
        toggleVisibility();
    };

    // --- JOB MANAGEMENT ---
    const jobTemplate = (job) => {
        const statusColors = { 'en_attente': 'secondary', 'en_cours': 'primary', 'termine': 'success', 'erreur': 'danger', 'annule': 'warning' };
        const statusColor = statusColors[job.statut] || 'dark';
        const isRunning = job.statut === 'en_cours' || job.statut === 'en_attente';
        const createdDate = new Date(job.cree_le).toLocaleString('fr-FR');
        // FIX: Provide default values for progress and message to prevent "null" display
        const progress = job.progress || 0;
        const statusMessage = job.status_message || '';

        return `
            <div class="job-item border-bottom pb-3 mb-3" data-job-id="${job.id}">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="me-2">Job #${job.id}</strong>
                        <span class="badge bg-${statusColor}">${job.statut.replace('_', ' ')}</span>
                    </div>
                    <small class="text-muted">Planifié le: ${createdDate}</small>
                </div>
                <div class="progress mt-2" style="height: 20px;">
                    <div class="progress-bar progress-bar-striped ${isRunning ? 'progress-bar-animated' : ''} bg-${statusColor}" role="progressbar" style="width: ${progress}%;" aria-valuenow="${progress}">${progress}%</div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <small class="text-muted status-message">${statusMessage}</small>
                    ${isRunning ? `<button class="btn btn-sm btn-outline-danger cancel-job-btn" data-job-id="${job.id}"><i class="bi bi-x-circle"></i> Annuler</button>` : ''}
                </div>
            </div>`;
    };

    const updateJobElement = (job) => {
        const jobElement = document.querySelector(`.job-item[data-job-id='${job.id}']`);
        if (jobElement) {
            jobElement.outerHTML = jobTemplate(job);
        }
    };

    const addJobToList = (job) => {
        document.getElementById('no-active-jobs')?.remove();
        document.getElementById('active-jobs-list').insertAdjacentHTML('afterbegin', jobTemplate(job));
        pollJobStatus(job.id);
    };

    const pollJobStatus = (jobId) => {
        if (activeJobPollers.has(jobId)) return;

        const poller = setInterval(async () => {
            try {
                const response = await fetch(`<?php url('backups/jobStatus/'); ?>${jobId}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) throw new Error('Job not found or server error.');
                const { success, job } = await response.json();

                if (success) {
                    updateJobElement(job);
                    if (['termine', 'erreur', 'annule'].includes(job.statut)) {
                        clearInterval(activeJobPollers.get(parseInt(jobId)));
                        activeJobPollers.delete(parseInt(jobId));
                        if(job.statut === 'termine') {
                           setTimeout(() => window.location.reload(), 2000);
                        }
                    }
                } else {
                    throw new Error('Failed to get job status.');
                }
            } catch (error) {
                console.error(`Error polling job #${jobId}:`, error);
                clearInterval(activeJobPollers.get(parseInt(jobId)));
                activeJobPollers.delete(parseInt(jobId));
            }
        }, POLLING_INTERVAL);

        activeJobPollers.set(parseInt(jobId), poller);
    };

    // --- INITIALIZATION ---
    setupConditionalFields('manual_storage_type', 'manual-ftp-settings', 'ftp');
    setupConditionalFields('manual_storage_type', 'manual-google-settings', 'google_drive');
    setupConditionalFields('auto_storage_type', 'auto-ftp-settings', 'ftp');
    setupConditionalFields('auto_storage_type', 'auto-google-settings', 'google_drive');

    activeJobs.forEach(job => addJobToList(job));

    // --- EVENT LISTENERS ---
    document.getElementById('manual-backup-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('start-manual-backup');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sauvegarde en cours...';
        showToast('La sauvegarde a démarré. Cette opération peut prendre plusieurs minutes.', 'info');

        try {
            const response = await fetch('<?php url("backups/creer"); ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(this)
            });
            const result = await response.json();
            if (response.ok && result.success) {
                showToast(result.message, 'success');
                setTimeout(() => window.location.reload(), 2000);
            } else {
                throw new Error(result.message || 'Une erreur inconnue est survenue.');
            }
        } catch (error) {
            showToast('Erreur critique: ' + error.message, 'danger');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-play-circle"></i> Lancer la Sauvegarde';
        }
    });

    document.getElementById('settings-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('save-settings-btn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sauvegarde en cours...';

        try {
            const response = await fetch(this.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(this)
            });
            const result = await response.json();
            if (response.ok && result.success) {
                showToast(result.message, 'success');
            } else {
                throw new Error(result.message || 'Une erreur de communication est survenue.');
            }
        } catch (error) {
            showToast('Erreur: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });

    document.getElementById('active-jobs-list').addEventListener('click', async function(e) {
        const cancelButton = e.target.closest('.cancel-job-btn');
        if (!cancelButton) return;
        const jobId = cancelButton.dataset.jobId;
        if (!confirm(`Êtes-vous sûr de vouloir annuler le job #${jobId} ?`)) {
            return;
        }
        try {
            const response = await fetch(`<?php url('backups/annulerJob/'); ?>${jobId}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            if (response.ok && result.success) {
                showToast(result.message, 'warning');
            } else {
                throw new Error(result.message || 'Impossible d\'annuler le job.');
            }
        } catch (error) {
            showToast('Erreur: ' + error.message, 'danger');
        }
    });

    document.getElementById('test-auto-backup-btn').addEventListener('click', async function(e) {
        e.preventDefault();
        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Lancement du test...';
        showToast('Lancement du test de sauvegarde automatique...', 'info');
        try {
            const response = await fetch('<?php url("backups/testerBackupAutomatique"); ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            if (response.ok && result.success) {
                showToast(result.message, 'success');
            } else {
                throw new Error(result.message || 'Une erreur inconnue est survenue.');
            }
        } catch (error) {
            showToast('Erreur critique: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });

    // --- CRON SETTINGS INTERACTIVITY ---
    const backupMethodSelect = document.getElementById('backup_method');
    const cronSettingsBlock = document.getElementById('cron-settings-block');
    const cronSecretInput = document.getElementById('backup_cron_secret');
    const cronSecretPlaceholder = document.getElementById('cron-secret-placeholder');

    if (backupMethodSelect && cronSettingsBlock && cronSecretInput && cronSecretPlaceholder) {
        backupMethodSelect.addEventListener('change', function() {
            cronSettingsBlock.style.display = (this.value === 'cron') ? 'block' : 'none';
        });

        cronSecretInput.addEventListener('keyup', function() {
            if (this.value.trim() !== '') {
                cronSecretPlaceholder.textContent = this.value.trim();
            } else {
                cronSecretPlaceholder.textContent = '[VOTRE_CLÉ]';
            }
        });
    }
});
</script>


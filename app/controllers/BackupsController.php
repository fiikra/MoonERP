<?php

use Google\Client as Google_Client;
use Google\Service\Drive as Google_Service_Drive;
use GuzzleHttp\Client as GuzzleHttpClient;

// /app/controllers/BackupsController.php

class BackupsController extends Controller {
    private $backupManager;
    private $jobManager;
    private $parametreModel;

    public function __construct() {
        if (!estConnecte() || !Auth::can('backups_gerer')) {
            if ($this->isAjaxRequest()) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
                exit;
            }
            die('Accès non autorisé.');
        }

        require_once APP_ROOT . '/app/core/BackupManager.php';
        require_once APP_ROOT . '/app/core/JobManager.php';
        $this->backupManager = new BackupManager();
        $this->jobManager = new JobManager();
        $this->parametreModel = $this->model('ParametreModel');
    }

    public function index() {
         $params = $this->parametreModel->listerTousLesParametres();
        $google_refresh_token = $params['google_drive_refresh_token'] ?? null;

        // Try to validate Google Drive connection (if token exists)
        $google_drive_connected = false;
        if (!empty($google_refresh_token)) {
            try {
                $client = new Google_Client();
                $client->setClientId(get_param('google_client_id'));
                $client->setClientSecret(get_param('google_client_secret'));
                $client->fetchAccessTokenWithRefreshToken($google_refresh_token);
                $token = $client->getAccessToken();
                if (isset($token['access_token']) && !empty($token['access_token'])) {
                    $google_drive_connected = true;
                }
            } catch (\Throwable $e) {
                $google_drive_connected = false;
            }
        }

        $data = [
            'titre' => 'Gestion des Sauvegardes',
            // OLD: 'backups' => $this->backupManager->listerSauvegardes(),
            'all_backups' => $this->backupManager->listerToutesLesSauvegardes(), // NEW
            'parametres' => $params,
            'active_jobs' => $this->jobManager->listerJobsActifs('all'), // MODIFIED: Fetch all active job types
            'archived_jobs' => $this->jobManager->listerJobsArchives(),
            'google_drive_connected' => $google_drive_connected
        ];
        $this->view('backups/index', $data);
    }

 private function declencherSauvegardeAutomatique($comment = 'Sauvegarde automatique') {
        // Load the currently saved parameters
        $params = $this->parametreModel->listerTousLesParametres();

        // Build the payload from saved settings
        $payload = [
            'storage_type' => $params['backup_storage_type'] ?? 'local',
            'ftp_host'     => $params['ftp_host'] ?? null,
            'ftp_user'     => $params['ftp_user'] ?? null,
            'ftp_pass'     => $params['ftp_pass'] ?? null,
            'ftp_path'     => $params['ftp_path'] ?? null,
            'comment'      => $comment,
        ];

        $jobId = $this->jobManager->ajouterJob('creer_backup', $payload);
        
        if ($jobId) {
            // Immediately trigger the background worker to run the job
            $this->triggerWorker();
            return $jobId;
        }

        return false;
    }

      public function testerBackupAutomatique() {
        if (!$this->isAjaxRequest() || !estConnecte() || !Auth::can('backups_gerer')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
            exit;
        }
        
        header('Content-Type: application/json');
        $jobId = $this->declencherSauvegardeAutomatique('Test de sauvegarde automatique');

        if ($jobId) {
            echo json_encode(['success' => true, 'message' => 'Test démarré ! Job #' . $jobId . ' ajouté à la file d\'attente.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'La planification du job de test a échoué.']);
        }
        exit;
    }

    /**
     * REFACTORED: Handles an AJAX request to create a new backup.
     * This version is now ASYNCHRONOUS. It creates a job in the queue
     * and returns immediately, providing a better UX without server timeouts.
     */
    public function creer() {
        if (!$this->isAjaxRequest()) {
            rediriger('backups');
            return;
        }
        header('Content-Type: application/json');

        // Increase script execution time to 5 minutes to prevent timeouts.
        @set_time_limit(300);
        
        try {
            // Instantiate BackupManager directly for synchronous execution.
            $backupManager = new BackupManager();
            
            // Create a payload array from the submitted form data.
            $payload = [
                'storage_type' => $_POST['storage_type'] ?? 'local',
                'ftp_host'     => $_POST['ftp_host'] ?? null,
                'ftp_user'     => $_POST['ftp_user'] ?? null,
                'ftp_pass'     => $_POST['ftp_pass'] ?? null,
                'ftp_path'     => $_POST['ftp_path'] ?? null,
                'comment'      => $_POST['backup_comment'] ?? null,
            ];
            
            // Pass the payload directly to the backup manager to run the backup now.
            $backupFileName = $backupManager->creerSauvegarde($payload);

            if ($backupFileName) {
                enregistrerLog("Sauvegarde manuelle instantanée terminée. Fichier: " . $backupFileName, "INFO");
                echo json_encode([
                    'success' => true, 
                    'message' => 'Sauvegarde terminée avec succès ! Fichier créé : ' . $backupFileName
                ]);
            } else {
                throw new Exception("La création de la sauvegarde a échoué pour une raison inconnue.");
            }

        } catch (Throwable $e) {
            error_log("ERREUR CRITIQUE - Sauvegarde manuelle: " . $e->getMessage());
            http_response_code(500); // Internal Server Error
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde: ' . $e->getMessage()
            ]);
        }
        
        exit;
    }
    /**
     * Handles an AJAX request to check the status of a specific job.
     * This endpoint is polled by the frontend to provide real-time progress updates.
     * @param int $id The ID of the job.
     */
    public function jobStatus($id) {
        if (!$this->isAjaxRequest()) die('Accès non autorisé.');
        
        header('Content-Type: application/json');
        $job = $this->jobManager->recupererJobParId($id);
        
        if ($job) {
            echo json_encode(['success' => true, 'job' => $job]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Job non trouvé.']);
        }
        exit;
    }

    /**
     * Handles an AJAX request to cancel a running or pending job.
     * @param int $id The ID of the job to cancel.
     */
    public function annulerJob($id) {
        if (!$this->isAjaxRequest()) die('Accès non autorisé.');
        
        header('Content-Type: application/json');
        if ($this->jobManager->annulerJob($id)) {
            enregistrerLog("Annulation manuelle du job de sauvegarde #$id.", "WARNING");
            echo json_encode(['success' => true, 'message' => 'Le job a été annulé.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Impossible d\'annuler le job (il est peut-être déjà terminé).']);
        }
        exit;
    }

    /**
     * Triggers an automatic backup if the schedule conditions are met.
     * This is intended to be called by an AJAX request on page loads (less reliable) or a CRON job.
     */
   public function runAjaxBackup() {
    if (!$this->isAjaxRequest()) {
        exit; // Silently exit for non-AJAX requests
    }

    header('Content-Type: application/json');
    $params = $this->parametreModel->listerTousLesParametres();

    if (($params['backup_method'] ?? 'cron') !== 'ajax' || ($params['backup_schedule'] ?? 'manual') === 'manual') {
        echo json_encode(['success' => false, 'message' => 'Sauvegarde AJAX désactivée.']);
        exit;
    }

    $last_backup = (int)($params['last_auto_backup_timestamp'] ?? 0);
    $backup_time = $params['backup_time'] ?? '03:00';
    
    // BUG FIX: The $schedule variable needs to be defined here.
    $schedule = $params['backup_schedule'] ?? 'manual';

    if ($this->isBackupDue($schedule, $last_backup, $backup_time)) {
        $jobId = $this->declencherSauvegardeAutomatique('Sauvegarde automatique (AJAX)');
        if ($jobId) {
            $this->parametreModel->sauvegarderParametres(['last_auto_backup_timestamp' => time()]);
            echo json_encode(['success' => true, 'message' => 'Sauvegarde automatique démarrée. Job ID: ' . $jobId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Échec de la planification du job de sauvegarde.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Pas encore l\'heure pour la sauvegarde.']);
    }
    exit;
}


      public function runCronBackup() { // The secret_key parameter is removed from here
        // The key is now fetched from the URL query string
        $secret_key = $_GET['key'] ?? '';

        // SECURITY: Check for a secret key to prevent unauthorized execution.
        $cron_secret = get_param('backup_cron_secret');
        if (empty($cron_secret) || $secret_key !== $cron_secret) {
            header("HTTP/1.1 403 Forbidden");
            die('ERREUR: Cle secrete invalide ou non configuree.');
        }

        $params = $this->parametreModel->listerTousLesParametres();
        
        if (($params['backup_method'] ?? 'cron') !== 'cron' || ($params['backup_schedule'] ?? 'manual') === 'manual') {
            die('Sauvegarde CRON desactivee.');
        }

        $last_backup = (int)($params['last_auto_backup_timestamp'] ?? 0);
        $backup_time = $params['backup_time'] ?? '03:00';
        
        if ($this->isBackupDue($params['backup_schedule'], $last_backup, $backup_time)) {
            $jobId = $this->declencherSauvegardeAutomatique('Sauvegarde automatique (CRON)');
            if ($jobId) {
                $this->parametreModel->sauvegarderParametres(['last_auto_backup_timestamp' => time()]);
                echo "Sauvegarde CRON demarree. Job ID: " . $jobId;
            } else {
                echo "Echec de la planification du job de sauvegarde CRON.";
            }
        } else {
            echo "Pas encore l'heure pour la sauvegarde CRON.";
        }
        exit;
    }
// Handles the Google Drive authentication callback.


private function getGoogleClient() {
        // Define the direct path to the certificate bundle.
        $caBundle = __DIR__ . '/../core/cacert.pem';

        // First, check if the certificate file actually exists at that path.
        if (!file_exists($caBundle)) {
            // This will give a clear error if the file is missing.
            throw new Exception("FATAL ERROR: SSL Certificate bundle not found at: " . $caBundle);
        }

        // Create a new GuzzleHttp client and explicitly configure it to use our certificate file.
        $guzzleClient = new GuzzleHttpClient([
            'verify' => $caBundle,
            'timeout' => 30, // Add a timeout to prevent hangs
        ]);

        // Create the main Google Client
        $client = new Google_Client();
        
        // IMPORTANT: Inject our pre-configured Guzzle client into the Google Client.
        // This forces it to use our SSL settings.
        $client->setHttpClient($guzzleClient);

        // The rest of the configuration remains the same.
        $client->setClientId(get_param('google_client_id'));
        $client->setClientSecret(get_param('google_client_secret'));
        $client->setRedirectUri(URL_ROOT . '/backups/googleAuthCallback');
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');
        $client->setScopes(Google_Service_Drive::DRIVE_FILE);
        
        return $client;
    }


public function googleDriveAuth() {
    $client = $this->getGoogleClient();
    $authUrl = $client->createAuthUrl();
    header('Location: ' . filter_var($authUrl, FILTER_SANITIZE_URL));
    exit;
}

public function googleAuthCallback() {
    // Check if we have an authorization code from Google in the URL
    if (isset($_GET['code'])) {
        try {
            $client = $this->getGoogleClient();
            
            // Exchange the one-time authorization code for tokens.
            $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

            // --- Debug: Log the token response ---
            // error_log('Google token response: ' . print_r($token, true));

            // Check if we received the crucial refresh token.
            if (isset($token['refresh_token']) && !empty($token['refresh_token'])) {
                // SUCCESS: Save both tokens in a single call.
                $this->parametreModel->sauvegarderParametres([
                    'google_drive_refresh_token' => $token['refresh_token'],
                    'google_drive_access_token'  => $token['access_token']
                ]);
                
                // Redirect back to the main backup page.
                rediriger('backups');
            } else {
                // If no refresh token, it's likely a re-authorization, or Google did not return one.
                // Give the user a clear message.
                ?>
                <div style="max-width:500px;margin:80px auto;padding:2em;background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,.08);font-family:sans-serif;">
                    <h2 style="color:#dc3545;"><i class="bi bi-exclamation-triangle"></i> Échec de la connexion Google Drive</h2>
                    <p>Google n'a pas fourni de <strong>refresh token</strong>. Pour corriger cela&nbsp;:</p>
                    <ul>
                        <li>Ouvrez <a href="https://myaccount.google.com/permissions" target="_blank">vos autorisations Google</a>.</li>
                        <li>Révoquez l'accès à l'application associée à ce site.</li>
                        <li>Revenez ici et reconnectez votre compte Google Drive.</li>
                    </ul>
                    <p>Si le problème persiste, veillez à bien sélectionner l'option <strong>consentement</strong> lors de la connexion et à utiliser un compte Google valide.</p>
                    <p><a href="<?php url('backups'); ?>" class="btn btn-secondary">Retour à la gestion des sauvegardes</a></p>
                </div>
                <?php
                exit;
            }

        } catch (Exception $e) {
            ?>
            <div style="max-width:500px;margin:80px auto;padding:2em;background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,.08);font-family:sans-serif;">
                <h2 style="color:#dc3545;"><i class="bi bi-exclamation-triangle"></i> Erreur Google Drive</h2>
                <p>Une erreur est survenue lors de la communication avec Google:</p>
                <pre style="background:#f8d7da;padding:1em;border-radius:5px;white-space:pre-wrap;"><?php echo htmlspecialchars($e->getMessage()); ?></pre>
                <p><a href="<?php url('backups'); ?>" class="btn btn-secondary">Retour à la gestion des sauvegardes</a></p>
            </div>
            <?php
            exit;
        }
    } else {
        ?>
        <div style="max-width:500px;margin:80px auto;padding:2em;background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,.08);font-family:sans-serif;">
            <h2 style="color:#dc3545;"><i class="bi bi-exclamation-triangle"></i> Authentification annulée</h2>
            <p>L'authentification Google a échoué ou a été annulée.</p>
            <p><a href="<?php url('backups'); ?>" class="btn btn-secondary">Retour à la gestion des sauvegardes</a></p>
        </div>
        <?php
        exit;
    }
}
    
    /**
     * Handles the download of a specific backup file.
     * @param string $fileName The name of the file to download.
     */
    public function telecharger($fileName) {
        // Security: Use basename() to prevent directory traversal attacks.
        $this->backupManager->telechargerSauvegarde(basename($fileName));
    }

    /**
     * Placeholder for the restore functionality.
     * WARNING: This is a highly destructive operation and should be implemented with extreme care.
     */
    public function restaurer() {
        if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] == 0) {
            enregistrerLog("Tentative de restauration depuis le fichier: " . $_FILES['backup_file']['name'], "CRITICAL");
            // The implementation logic requires:
            // 1. Securely uploading the file to a temporary directory.
            // 2. Validating the file is a legitimate zip archive.
            // 3. Putting the application into maintenance mode.
            // 4. Extracting the SQL dump and files.
            // 5. Importing the SQL dump (which overwrites the entire database).
            // 6. Replacing the `/public/uploads` directory.
            // 7. Disabling maintenance mode.
            // 8. Cleaning up temporary files.
            die('La fonctionnalité de restauration est extrêmement dangereuse et doit être implémentée avec la plus grande prudence.');
        }
        rediriger('backups');
    }

    /**
     * Private helper to check if a request is an AJAX request.
     * @return bool
     */
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }

    /**
     * Determines if a scheduled backup is due based on the configured interval and time.
     * @param string $schedule 'daily', 'weekly', or 'monthly'.
     * @param int $lastTimestamp The timestamp of the last automatic backup.
     * @param string $backupTimeStr The time of day for the backup (e.g., '15:00').
     * @return bool
     */
    private function isBackupDue($schedule, $lastTimestamp, $backupTimeStr) {
        // S'il n'y a jamais eu de sauvegarde, elle est toujours due.
        if ($lastTimestamp == 0) {
            return true;
        }

        try {
            // Utilise DateTimeImmutable pour des opérations plus sûres (évite la modification accidentelle)
            $now = new DateTimeImmutable();
            
            // Crée un objet date pour la dernière sauvegarde, mais réinitialise son heure à minuit.
            // C'est le changement clé : on ne se soucie que de la date, pas de l'heure.
            $lastBackupDate = (new DateTimeImmutable())->setTimestamp($lastTimestamp)->setTime(0, 0, 0);

            // Détermine la prochaine date d'exécution en ajoutant l'intervalle
            switch ($schedule) {
                case 'daily':
                    $nextRunDate = $lastBackupDate->add(new DateInterval('P1D'));
                    break;
                case 'weekly':
                    $nextRunDate = $lastBackupDate->add(new DateInterval('P1W'));
                    break;
                case 'monthly':
                    $nextRunDate = $lastBackupDate->add(new DateInterval('P1M'));
                    break;
                default:
                    return false;
            }

            // Maintenant, crée l'heure exacte de la prochaine exécution planifiée.
            list($hour, $minute) = explode(':', $backupTimeStr);
            $nextScheduledRun = $nextRunDate->setTime((int)$hour, (int)$minute);

            // La sauvegarde est due si l'heure actuelle est égale ou supérieure à la prochaine heure d'exécution.
            return $now >= $nextScheduledRun;

        } catch (Exception $e) {
            enregistrerLog("Erreur de date dans la planification des sauvegardes: " . $e->getMessage(), "ERROR");
            return false;
        }
    }
    public function supprimer($fileName, $location = 'LOCAL') {
        $safeFileName = basename($fileName);
        
        if ($this->backupManager->supprimerSauvegarde($safeFileName, $location)) {
            enregistrerLog("Sauvegarde supprimée: " . $safeFileName . " de " . $location, "INFO");
        } else {
            enregistrerLog("Échec de la suppression de la sauvegarde: " . $safeFileName . " de " . $location, "WARNING");
        }
        
        rediriger('backups');
    }

public function confirmerRestauration($fileName, $is_local = 'false') {
    $data = [
        'titre'       => 'Confirmer la Restauration',
        'backup_file' => basename($fileName),
        'is_local'    => ($is_local === 'true') // Convert string 'true' to boolean true
    ];
    $this->view('backups/confirm_restore', $data);
}

 public function lancerRestauration() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['backup_file'])) {
            $fileName = basename($_POST['backup_file']);
            $is_local = isset($_POST['is_local']) && $_POST['is_local'] === 'true';

            $jobType = $is_local ? 'restaurer_backup' : 'telecharger_et_restaurer_backup';
            
            $jobId = $this->jobManager->ajouterJob($jobType, ['filename' => $fileName]);
            
            if ($jobId) {
                $this->triggerWorker();
                enregistrerLog("Planification de la restauration depuis le fichier: " . $fileName, "CRITICAL");
                rediriger('backups');
            } else {
                die('Impossible de planifier le job de restauration.');
            }
        } else {
            rediriger('backups');
        }
    }

     private function triggerWorker() {
        $url = URL_ROOT . '/worker/run'; // The URL to your worker controller
        $parts = parse_url($url);

        $host = $parts['host'];
        $path = $parts['path'] ?? '/';
        $port = $parts['scheme'] === 'https' ? 443 : 80;
        $scheme = $parts['scheme'] === 'https' ? 'ssl://' : '';

        // Open a socket connection without waiting for it to finish
        $fp = @fsockopen($scheme . $host, $port, $errno, $errstr, 1);

        if ($fp) {
            $out = "POST " . $path . " HTTP/1.1\r\n";
            $out .= "Host: " . $host . "\r\n";
            $out .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $out .= "Content-Length: 0\r\n";
            $out .= "Connection: Close\r\n";
            // Required header for the worker's security check
            $out .= "X-Requested-With: XMLHttpRequest\r\n"; 
            $out .= "\r\n";

            fwrite($fp, $out);
            fclose($fp);
        }
    }
}
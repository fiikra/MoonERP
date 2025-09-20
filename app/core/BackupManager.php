<?php
/**
 * /app/core/BackupManager.php
 *
 * Manages the creation, listing, and transfer of application backups.
 */

use Google\Client as Google_Client;
use Google\Service\Drive as Google_Service_Drive;
use Google\Service\Drive\DriveFile as Google_Service_Drive_DriveFile;
use GuzzleHttp\Client as GuzzleHttpClient;

class BackupManager {
    private $backupDir;
    private $mysqldumpPath;
    private $jobManager;
    private $jobId;
    private $googleDriveService = null; 

    public function __construct(JobManager $jobManager = null, $jobId = null) {
        $this->jobManager = $jobManager;
        $this->jobId = $jobId;
        
        $this->backupDir = APP_ROOT . '/app/backups/';
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
        $this->mysqldumpPath = $this->findMysqldumpPath();
    }
    
    /**
     * Updates the progress of an associated background job.
     *
     * @param int $progress The new progress percentage (0-100).
     * @param string $message The status message to display.
     */
    private function updateProgress($progress, $message) {
        if ($this->jobManager && $this->jobId) {
            $this->jobManager->updateJobProgress($this->jobId, $progress, $message);
        }
    }

    /**
     * Creates a complete backup of the database and uploaded files.
     * Can run synchronously (for manual backups) or asynchronously (via job queue).
     *
     * @param array|null $directPayload The configuration for a synchronous backup.
     * @return string The filename of the created backup archive.
     * @throws Exception on any critical failure.
     */
    public function creerSauvegarde(array $directPayload = null) {
        $payload = [];
        $backupType = 'AUTO'; // Default type for automated jobs

        if ($this->jobManager && $this->jobId) {
            // Asynchronous mode: Fetch settings from the job in the database.
            $this->updateProgress(5, "Récupération de la configuration du job...");
            $jobData = $this->jobManager->recupererJobParId($this->jobId);
            $payload = json_decode($jobData['payload'], true);
        } elseif ($directPayload !== null) {
            // Synchronous mode: Use settings passed directly to the method.
            $payload = $directPayload;
            $backupType = 'MANUAL';
        } else {
            throw new Exception("BackupManager a été appelé sans configuration de payload.");
        }

        // Determine backup destination for the filename
        $storageType = $payload['storage_type'] ?? 'local';
        $locationType = 'LOCAL';
        if ($storageType === 'ftp') {
            $locationType = 'FTP';
        } elseif ($storageType === 'google_drive') {
            $locationType = 'GOOGLE_DRIVE';
        }

        // Build a descriptive filename
        $timestamp = date('Y-m-d_H-i-s');
        $sanitizedComment = $this->sanitizeForFilename($payload['comment'] ?? '');
        
        $fileNameParts = [$backupType, $locationType, $timestamp];
        if (!empty($sanitizedComment)) {
            $fileNameParts[] = $sanitizedComment;
        }

        $this->updateProgress(10, "Vérification des prérequis...");
        if ($this->mysqldumpPath === false) {
            throw new Exception("mysqldump n'est pas trouvé. Veuillez configurer le chemin manuellement.");
        }

        $tempSqlFile = $this->backupDir . 'dump_' . uniqid() . '.sql';
        $finalZipFile = $this->backupDir . implode('-', $fileNameParts) . '.zip';

        try {
            $this->updateProgress(20, "Exportation de la base de données...");
            $this->dumpDatabase($tempSqlFile);

            $this->updateProgress(50, "Archivage des fichiers...");
            $this->createZipArchive($finalZipFile, $tempSqlFile);
            
            if ($storageType !== 'local') {
                $this->updateProgress(80, "Transfert vers le stockage distant (" . strtoupper($storageType) . ")...");
                $this->uploadToRemote($finalZipFile, $payload);
            }

        } catch (Exception $e) {
            // Ensure temporary files are deleted on failure.
            if (file_exists($tempSqlFile)) unlink($tempSqlFile);
            if (file_exists($finalZipFile)) unlink($finalZipFile);
            throw $e; // Re-throw exception to be caught by the caller.
        } finally {
            // Final cleanup of the temporary SQL dump.
            if (file_exists($tempSqlFile)) unlink($tempSqlFile);
        }
        
        $this->updateProgress(95, "Nettoyage et application de la politique de rétention...");
        $this->appliquerPolitiqueRetention();
        return basename($finalZipFile);
    }

    /**
     * Executes the mysqldump command to create a database snapshot.
     *
     * @param string $sqlDumpFile The path to write the SQL dump to.
     */
    private function dumpDatabase($sqlDumpFile) {
        $dbName = DB_NAME; $dbUser = DB_USER; $dbPass = DB_PASS; $dbHost = DB_HOST;
        
        $command = sprintf(
            '"%s" --host=%s --user=%s --password=%s  %s',
            $this->mysqldumpPath,
            escapeshellarg($dbHost),
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName)
        );

        $descriptorSpec = [
           0 => ["pipe", "r"],
           1 => ["file", $sqlDumpFile, "w"],
           2 => ["pipe", "w"],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes);

        if (is_resource($process)) {
            fclose($pipes[0]);
            $error_output = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $return_var = proc_close($process);

            if ($return_var !== 0) {
                $errorMessage = !empty($error_output) ? $error_output : "Erreur inconnue de mysqldump (exit code: $return_var).";
                throw new Exception("Erreur mysqldump: " . trim($errorMessage));
            }

            if (!file_exists($sqlDumpFile) || filesize($sqlDumpFile) === 0) {
                 throw new Exception("Le fichier dump est vide ou n'a pas pu être créé.");
            }
        } else {
            throw new Exception("Impossible de lancer le processus mysqldump.");
        }
    }

    /**
     * Creates a zip archive containing the SQL dump and uploaded files.
     *
     * @param string $zipFilePath The path for the final zip file.
     * @param string $sqlDumpFile The path of the temporary SQL dump.
     */
    private function createZipArchive($zipFilePath, $sqlDumpFile) {
        $zip = new ZipArchive();
        if ($zip->open($zipFilePath, ZipArchive::CREATE) !== TRUE) {
            throw new Exception("Impossible de créer l'archive ZIP.");
        }

        $zip->addFile($sqlDumpFile, 'dump.sql');

        $uploadDir = ROOT . '/public/uploads';
        if (is_dir($uploadDir)) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY);
            foreach ($files as $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = 'uploads/' . substr($filePath, strlen($uploadDir) + 1);
                    $zip->addFile($filePath, $relativePath);
                }
            }
        }
        $zip->close();
    }

    /**
     * Routes the backup file to the appropriate remote storage uploader.
     *
     * @param string $localFilePath Path to the local zip file.
     * @param array $payload The job payload containing storage credentials.
     */
    private function uploadToRemote($localFilePath, $payload) {
        $storageType = $payload['storage_type'] ?? 'local';
        if ($storageType === 'ftp') {
            $this->uploadViaFtp($localFilePath, $payload);
        } elseif ($storageType === 'google_drive') {
            $this->uploadToGoogleDrive($localFilePath);
        }
    }
    
    /**
     * Handles the file upload via FTP.
     */
    private function uploadViaFtp($localFilePath, $payload) {
        $this->updateProgress(85, "Connexion au serveur FTP...");
        $ftp_conn = ftp_connect($payload['ftp_host']);
        if (!$ftp_conn) throw new Exception("Connexion FTP à " . $payload['ftp_host'] . " impossible.");
        
        $login = @ftp_login($ftp_conn, $payload['ftp_user'], $payload['ftp_pass']);
        if (!$login) throw new Exception("Identifiants FTP incorrects pour " . $payload['ftp_user']);
        
        ftp_pasv($ftp_conn, true);
        
        $remotePath = rtrim($payload['ftp_path'], '/') . '/' . basename($localFilePath);
        $this->updateProgress(90, "Envoi du fichier vers " . $remotePath);
        
        if (!ftp_put($ftp_conn, $remotePath, $localFilePath, FTP_BINARY)) {
            ftp_close($ftp_conn);
            throw new Exception("Échec de l'envoi du fichier sur le serveur FTP.");
        }
        
        ftp_close($ftp_conn);
    }
    
    /**
     * Uploads a backup file to a specific folder ("Mon_Erp") in Google Drive.
     * Includes a robust connection method to handle SSL issues.
     *
     * @param string $localFilePath The path to the local backup file.
     */
    private function uploadToGoogleDrive($localFilePath) {
        $this->updateProgress(85, "Authentification avec Google Drive...");

        // Robust SSL connection logic to fix issues on local servers like XAMPP.
        $caBundle = APP_ROOT . '/app/core/cacert.pem';
        if (!file_exists($caBundle)) {
            throw new Exception("Fichier de certificat SSL (cacert.pem) est introuvable. La connexion à Google Drive est impossible.");
        }

        $guzzleClient = new GuzzleHttpClient([
            'verify' => $caBundle,
            'timeout' => 60, // Increased timeout for potentially large file uploads
        ]);

        $client = new Google_Client();
        $client->setHttpClient($guzzleClient); // Inject the pre-configured HTTP client

        $client->setClientId(get_param('google_client_id'));
        $client->setClientSecret(get_param('google_client_secret'));

        $refreshToken = get_param('google_drive_refresh_token');
        if (empty($refreshToken)) {
            throw new Exception("Compte Google Drive non connecté. Veuillez vous connecter depuis les paramètres.");
        }

        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);
        if (empty($token['access_token'])) {
            throw new Exception("Impossible d'obtenir le token d'accès Google Drive. Veuillez reconnecter le compte.");
        }
        $client->setAccessToken($token);

        $this->updateProgress(90, "Connexion à Google Drive...");
        $service = new Google_Service_Drive($client);

        // Find or create the 'Mon_Erp' folder.
        $folderName = 'Mon_Erp';
        $folderId = null;
        $this->updateProgress(92, "Recherche du dossier '$folderName'...");
        $query = "name = '$folderName' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        $response = $service->files->listFiles(['q' => $query, 'spaces' => 'drive', 'fields' => 'files(id)']);
        
        if (count($response->getFiles()) == 0) {
            $this->updateProgress(93, "Dossier non trouvé, création en cours...");
            $folderMetadata = new Google_Service_Drive_DriveFile(['name' => $folderName, 'mimeType' => 'application/vnd.google-apps.folder']);
            $folder = $service->files->create($folderMetadata, ['fields' => 'id']);
            $folderId = $folder->id;
        } else {
            $folderId = $response->getFiles()[0]->getId();
        }

        if (empty($folderId)) {
            throw new Exception("Impossible de trouver ou créer le dossier '$folderName' sur Google Drive.");
        }
        
        $this->updateProgress(95, "Envoi du fichier vers le dossier '$folderName'...");
        $fileMetadata = new Google_Service_Drive_DriveFile();
        $fileMetadata->setName(basename($localFilePath));
        $fileMetadata->setParents([$folderId]);

        $fileContent = file_get_contents($localFilePath);
        $createdFile = $service->files->create($fileMetadata, [
            'data' => $fileContent,
            'mimeType' => 'application/zip',
            'uploadType' => 'multipart'
        ]);

        if (!$createdFile || empty($createdFile->id)) {
            throw new Exception("L'envoi vers Google Drive a échoué.");
        }
    }
    
    /**
     * Lists all local backups from the backup directory, sorted by date.
     *
     * @return array
     */
    public function listerSauvegardes() {
        $files = array_diff(scandir($this->backupDir), ['.', '..', '.gitkeep']);
        $backups = [];
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) == 'zip') {
                $filePath = $this->backupDir . $file;
                $backups[] = ['name' => $file, 'size' => filesize($filePath), 'date' => filemtime($filePath)];
            }
        }
        usort($backups, fn($a, $b) => $b['date'] <=> $a['date']);
        return $backups;
    }

    /**
     * Lists all backups and determines their source from the filename for the paginated tab.
     *
     * @return array
     */
    // MODIFIED: listerToutesLesSauvegardes to fetch from remote sources
    public function listerToutesLesSauvegardes() {
        $localFiles = $this->listerSauvegardes(); 
        $ftpFiles = $this->listerSauvegardesFtp();
        $driveFiles = $this->listerSauvegardesGoogleDrive();

        $allFiles = array_merge($localFiles, $ftpFiles, $driveFiles);
        
        // Remove duplicates (prefer local copy if it exists)
        $uniqueFiles = [];
        foreach ($allFiles as $file) {
            $uniqueFiles[$file['name']] = $file;
        }

        // Add location details based on filename parsing
        $detailedBackups = [];
        foreach ($uniqueFiles as $file) {
            $parts = explode('-', $file['name']);
            $location = 'LOCAL';

            if (isset($parts[1])) {
                switch (strtoupper($parts[1])) {
                    case 'FTP': $location = 'FTP'; break;
                    case 'GOOGLE_DRIVE': $location = 'GOOGLE_DRIVE'; break;
                }
            }
            $file['location'] = $location;
            $file['is_local'] = file_exists($this->backupDir . $file['name']);
            $detailedBackups[] = $file;
        }
        
        // Sort by date, newest first
        usort($detailedBackups, fn($a, $b) => $b['date'] <=> $a['date']);
        
        return $detailedBackups;
    }

    /**
     * Deletes a specific backup file from the local storage.
     *
     * @param string $fileName The name of the file to delete.
     * @return bool True on success, false on failure.
     */
  public function supprimerSauvegarde($fileName, $location = 'LOCAL') {
        $location = strtoupper($location);
        if ($location === 'FTP') {
            return $this->supprimerSauvegardeFtp($fileName);
        }
        if ($location === 'GOOGLE_DRIVE') {
            return $this->supprimerSauvegardeGoogleDrive($fileName);
        }
        
        // Default to local deletion
        $filePath = $this->backupDir . basename($fileName);
        if (file_exists($filePath) && strpos(realpath($filePath), realpath($this->backupDir)) === 0) {
            return unlink($filePath);
        }
        return false;
    }


     // NEW: Download a file from a remote source to local backup directory
    public function telechargerDepuisDistant($fileName) {
        $this->updateProgress(10, "Téléchargement de la sauvegarde distante...");
        $localFilePath = $this->backupDir . basename($fileName);

        if (file_exists($localFilePath)) {
            $this->updateProgress(20, "Le fichier existe déjà localement.");
            return true; // Already exists
        }
        
        $parts = explode('-', $fileName);
        $location = 'LOCAL';
        if (isset($parts[1])) {
            $location = strtoupper($parts[1]);
        }

        if ($location === 'FTP') {
            $payload = [
                'ftp_host' => get_param('ftp_host'),
                'ftp_user' => get_param('ftp_user'),
                'ftp_pass' => get_param('ftp_pass'),
                'ftp_path' => get_param('ftp_path', '/backups'),
            ];
            $ftp_conn = ftp_connect($payload['ftp_host']);
            if (!$ftp_conn || !@ftp_login($ftp_conn, $payload['ftp_user'], $payload['ftp_pass'])) {
                throw new Exception("Connexion FTP impossible.");
            }
            ftp_pasv($ftp_conn, true);
            $remotePath = rtrim($payload['ftp_path'], '/') . '/' . basename($fileName);
            if (!ftp_get($ftp_conn, $localFilePath, $remotePath, FTP_BINARY)) {
                ftp_close($ftp_conn);
                throw new Exception("Échec du téléchargement du fichier depuis le FTP.");
            }
            ftp_close($ftp_conn);
            $this->updateProgress(50, "Fichier téléchargé depuis FTP.");
            return true;
        }

        if ($location === 'GOOGLE_DRIVE') {
            $service = $this->getGoogleDriveService();
            $fileId = $this->findGoogleDriveFileId(basename($fileName));
            if (!$fileId) throw new Exception("Fichier non trouvé sur Google Drive.");

            $content = $service->files->get($fileId, ['alt' => 'media']);
            file_put_contents($localFilePath, (string)$content);
            $this->updateProgress(50, "Fichier téléchargé depuis Google Drive.");
            return true;
        }

        throw new Exception("Type de stockage distant non supporté pour le téléchargement.");
    }

    // --- NEW HELPER METHODS FOR FTP ---
    private function listerSauvegardesFtp() {
        $backups = [];
        $payload = [
            'ftp_host' => get_param('ftp_host'),
            'ftp_user' => get_param('ftp_user'),
            'ftp_pass' => get_param('ftp_pass'),
            'ftp_path' => get_param('ftp_path', '/backups'),
        ];

        if (empty($payload['ftp_host']) || empty($payload['ftp_user'])) return [];
        
        $ftp_conn = @ftp_connect($payload['ftp_host']);
        if (!$ftp_conn || !@ftp_login($ftp_conn, $payload['ftp_user'], $payload['ftp_pass'])) return [];
        
        ftp_pasv($ftp_conn, true);
        $files = ftp_nlist($ftp_conn, $payload['ftp_path']);
        if ($files) {
            foreach ($files as $file) {
                $fileName = basename($file);
                if (pathinfo($fileName, PATHINFO_EXTENSION) === 'zip') {
                    $backups[] = [
                        'name' => $fileName,
                        'size' => ftp_size($ftp_conn, $file),
                        'date' => ftp_mdtm($ftp_conn, $file)
                    ];
                }
            }
        }
        ftp_close($ftp_conn);
        return $backups;
    }

    private function supprimerSauvegardeFtp($fileName) {
        $payload = [
            'ftp_host' => get_param('ftp_host'),
            'ftp_user' => get_param('ftp_user'),
            'ftp_pass' => get_param('ftp_pass'),
            'ftp_path' => get_param('ftp_path', '/backups'),
        ];
        $ftp_conn = @ftp_connect($payload['ftp_host']);
        if (!$ftp_conn || !@ftp_login($ftp_conn, $payload['ftp_user'], $payload['ftp_pass'])) return false;
        
        ftp_pasv($ftp_conn, true);
        $remotePath = rtrim($payload['ftp_path'], '/') . '/' . basename($fileName);
        $success = ftp_delete($ftp_conn, $remotePath);
        ftp_close($ftp_conn);
        return $success;
    }

    // --- NEW HELPER METHODS FOR GOOGLE DRIVE ---
    private function getGoogleDriveService() {
        if ($this->googleDriveService !== null) return $this->googleDriveService;

        $refreshToken = get_param('google_drive_refresh_token');
        if (empty($refreshToken)) throw new Exception("Compte Google Drive non connecté.");

        $caBundle = APP_ROOT . '/app/core/cacert.pem';
        if (!file_exists($caBundle)) throw new Exception("Fichier de certificat SSL (cacert.pem) introuvable.");

        $guzzleClient = new GuzzleHttpClient(['verify' => $caBundle, 'timeout' => 60]);
        $client = new Google_Client();
        $client->setHttpClient($guzzleClient);
        $client->setClientId(get_param('google_client_id'));
        $client->setClientSecret(get_param('google_client_secret'));

        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);
        if (empty($token['access_token'])) throw new Exception("Impossible d'obtenir le token d'accès Google Drive.");
        
        $client->setAccessToken($token);
        $this->googleDriveService = new Google_Service_Drive($client);
        return $this->googleDriveService;
    }

    private function findGoogleDriveFolderId($folderName = 'Mon_Erp') {
        $service = $this->getGoogleDriveService();
        $query = "name = '$folderName' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        $response = $service->files->listFiles(['q' => $query, 'spaces' => 'drive', 'fields' => 'files(id)']);
        return count($response->getFiles()) > 0 ? $response->getFiles()[0]->getId() : null;
    }

     private function findGoogleDriveFileId($fileName) {
        $service = $this->getGoogleDriveService();
        $folderId = $this->findGoogleDriveFolderId();
        if (!$folderId) return null;
        
        $query = "'$folderId' in parents and name = '" . addslashes($fileName) . "' and trashed = false";
        $response = $service->files->listFiles(['q' => $query, 'spaces' => 'drive', 'fields' => 'files(id)']);
        return count($response->getFiles()) > 0 ? $response->getFiles()[0]->getId() : null;
    }

    private function listerSauvegardesGoogleDrive() {
        try {
            $service = $this->getGoogleDriveService();
            $folderId = $this->findGoogleDriveFolderId();
            if (!$folderId) return [];

            $backups = [];
            $query = "'$folderId' in parents and mimeType = 'application/zip' and trashed = false";
            $response = $service->files->listFiles(['q' => $query, 'fields' => 'files(name, size, createdTime)']);

            foreach ($response->getFiles() as $file) {
                $backups[] = [
                    'name' => $file->getName(),
                    'size' => (int)$file->getSize(),
                    'date' => strtotime($file->getCreatedTime())
                ];
            }
            return $backups;
        } catch (Exception $e) {
            return []; // Return empty on connection error
        }
    }

    private function supprimerSauvegardeGoogleDrive($fileName) {
        $service = $this->getGoogleDriveService();
        $fileId = $this->findGoogleDriveFileId($fileName);
        if ($fileId) {
            $service->files->delete($fileId);
            return true;
        }
        return false;
    }

    /**
     * Provides a specific backup file for download.
     *
     * @param string $fileName The name of the file to download.
     */
    public function telechargerSauvegarde($fileName) {
        $filePath = $this->backupDir . basename($fileName);
        if (file_exists($filePath)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Content-Length: ' . filesize($filePath));
            ob_end_flush();
            readfile($filePath);
            exit;
        } else {
             http_response_code(404);
             die('Fichier non trouvé.');
        }
    }

    /**
     * Finds the executable path for mysqldump.
     */
    private function findMysqldumpPath() {
        $manual_path = get_param('backup_mysqldump_path');
        if (!empty($manual_path) && @is_executable($manual_path)) return $manual_path;
        
        $common_paths = ['mysqldump', 'C:\MoonERP\server\\mysql\bin\mysqldump.exe', '/usr/bin/mysqldump', '/usr/local/bin/mysqldump'];
        foreach ($common_paths as $path) {
            if (@is_executable($this->getCommandPath($path))) return $path;
        }
        return false;
    }

    /**
     * Gets the absolute path of a command.
     */
    private function getCommandPath($command) {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') return $command;
        $path = exec('which ' . escapeshellarg($command));
        return $path ?: $command;
    }

    /**
     * Deletes old backups based on the configured retention policy.
     */
    private function appliquerPolitiqueRetention() {
        $policyType = get_param('retention_policy_type');
        $policyValue = (int)get_param('retention_policy_value');

        if ($policyType === 'none' || $policyValue <= 0) {
            return;
        }

        $backups = $this->listerSauvegardes(); 

        if ($policyType === 'count') {
            if (count($backups) > $policyValue) {
                $backupsToDelete = array_slice($backups, $policyValue);
                foreach ($backupsToDelete as $backup) {
                    $this->supprimerSauvegarde($backup['name']);
                }
            }
        } elseif ($policyType === 'days') {
            $retentionDate = time() - ($policyValue * 86400); // 86400 seconds in a day
            foreach ($backups as $backup) {
                if ($backup['date'] < $retentionDate) {
                    $this->supprimerSauvegarde($backup['name']);
                }
            }
        }
    }
    
    /**
     * Sanitizes a string for use in a filename.
     *
     * @param string $string The input string.
     * @return string The sanitized string.
     */
    private function sanitizeForFilename($string) {
        if (empty($string)) return '';
        // Remove special characters that are problematic in filenames
        $string = preg_replace('/[^a-zA-Z0-9\s-]/', '', $string);
        // Replace spaces with hyphens
        $string = str_replace(' ', '-', $string);
        // Truncate to a reasonable length
        return substr($string, 0, 50);
    }

      public function restaurerSauvegarde($fileName) {
    $safeFileName = basename($fileName);
    $zipFilePath = $this->backupDir . $safeFileName;
    $maintenanceFlag = ROOT . '/maintenance.flag';

    enregistrerLog("Démarrage de la restauration pour le fichier : $safeFileName", "CRITICAL");
    if (!file_exists($zipFilePath)) {
        throw new Exception("Le fichier de sauvegarde '$safeFileName' est introuvable.");
    }

    $this->updateProgress(5, "Activation du mode maintenance...");
    file_put_contents($maintenanceFlag, 'Restauration en cours depuis ' . date('Y-m-d H:i:s'));

    $tempRestoreDir = $this->backupDir . 'restore_' . uniqid();
    $emergencyBackupFile = $this->backupDir . 'EMERGENCY_ROLLBACK_' . date('Y-m-d_H-i-s') . '.sql.gz';
    $oldUploadsDir = ROOT . '/public/uploads_old_' . time();
    
    if (!mkdir($tempRestoreDir, 0755, true)) {
        throw new Exception("Impossible de créer le répertoire temporaire pour la restauration.");
    }

    try {
        $this->updateProgress(15, "Création d'une sauvegarde d'urgence de la base de données actuelle...");
        $tempSqlFileForEmergency = $tempRestoreDir . '/emergency_dump.sql';
        $this->dumpDatabase($tempSqlFileForEmergency);
        $gzippedData = gzencode(file_get_contents($tempSqlFileForEmergency), 9);
        file_put_contents($emergencyBackupFile, $gzippedData);
        unlink($tempSqlFileForEmergency);
        $this->updateProgress(25, "Sauvegarde d'urgence créée : " . basename($emergencyBackupFile));

        $this->updateProgress(30, "Extraction de l'archive de sauvegarde...");
        $zip = new ZipArchive;
        if ($zip->open($zipFilePath) !== TRUE) throw new Exception("Impossible d'ouvrir l'archive.");
        $zip->extractTo($tempRestoreDir);
        $zip->close();

        $sqlDumpFileToRestore = $tempRestoreDir . '/dump.sql';
        if (!file_exists($sqlDumpFileToRestore)) throw new Exception("Le fichier dump.sql est introuvable dans l'archive.");
        $this->updateProgress(40, "Archive extraite. Démarrage de la restauration de la BDD...");

        $this->updateProgress(50, "Restauration de la base de données (cette étape peut être longue)...");
        $this->importDatabase($sqlDumpFileToRestore);
        $this->updateProgress(70, "Base de données restaurée.");

        $sourceUploadsDir = $tempRestoreDir . '/uploads';
        $targetUploadsDir = ROOT . '/public/uploads';

        if (is_dir($sourceUploadsDir)) {
            $this->updateProgress(80, "Restauration des fichiers...");
            if (is_dir($targetUploadsDir)) {
                if (!rename($targetUploadsDir, $oldUploadsDir)) {
                    throw new Exception("Impossible de renommer l'ancien dossier d'uploads.");
                }
            }
            if (!rename($sourceUploadsDir, $targetUploadsDir)) {
                if (is_dir($oldUploadsDir)) rename($oldUploadsDir, $targetUploadsDir);
                throw new Exception("Impossible de déplacer le nouveau dossier d'uploads.");
            }
            $this->updateProgress(90, "Fichiers restaurés.");
        }

        if (file_exists($emergencyBackupFile)) unlink($emergencyBackupFile);
        if (is_dir($oldUploadsDir)) $this->deleteDirectoryRecursively($oldUploadsDir);
        $this->updateProgress(95, "Nettoyage terminé.");

    } catch (Exception $e) {
        enregistrerLog("ÉCHEC CRITIQUE de la restauration: " . $e->getMessage(), "CRITICAL");
        throw new Exception(
            "La restauration a échoué : " . $e->getMessage() . 
            " | Une sauvegarde d'urgence a peut-être été créée dans /app/backups/. Le dossier uploads original a peut-être été renommé."
        );
    } finally {
        if (is_dir($tempRestoreDir)) {
            $this->deleteDirectoryRecursively($tempRestoreDir);
        }
        if (file_exists($maintenanceFlag)) {
            unlink($maintenanceFlag);
        }
        $this->updateProgress(98, "Mode maintenance désactivé.");
    }

    return true;
}
    /**
     * Imports an SQL dump file into the database using the mysql command-line client.
     *
     * @param string $sqlDumpFile Path to the .sql file.
     * @throws Exception If the import fails.
     */
      private function importDatabase($sqlDumpFile) {
        if (!defined('DB_HOST') || !defined('DB_USER') || !defined('DB_PASS') || !defined('DB_NAME')) {
            throw new Exception("Les constantes de base de données (DB_HOST, etc.) ne sont pas définies.");
        }

        // Find the mysql executable path, prioritizing the manual setting
        $manual_path = get_param('backup_mysql_path');
        $mysqlPath = 'mysql'; // Default command
        if (!empty($manual_path) && @is_executable($manual_path)) {
            $mysqlPath = $manual_path;
        } elseif (@is_executable('C:\MoonERP\server\\mysql\bin\mysql.exe')) {
            $mysqlPath = 'C:\MoonERP\server\\mysql\bin\mysql.exe';
        }

        $command = sprintf(
            '"%s" --host=%s --user=%s --password=%s %s < "%s"',
            $mysqlPath,
            escapeshellarg(DB_HOST),
            escapeshellarg(DB_USER),
            escapeshellarg(DB_PASS),
            escapeshellarg(DB_NAME),
            $sqlDumpFile // No escapeshellarg here because of the redirection
        );

        $descriptorSpec = [
           2 => ["pipe", "w"], // Capture stderr
        ];

        $process = proc_open($command, $descriptorSpec, $pipes);
        if (is_resource($process)) {
            $error_output = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $return_var = proc_close($process);

            if ($return_var !== 0) {
                $errorMessage = !empty($error_output) ? $error_output : "Erreur inconnue lors de l'importation.";
                throw new Exception("Erreur d'importation SQL: " . trim($errorMessage));
            }
        } else {
            throw new Exception("Impossible de lancer le processus d'importation de la base de données.");
        }
    }

    /**
     * Recursively deletes a directory and all of its contents.
     *
     * @param string $dir Path to the directory.
     * @return void
     */
    private function deleteDirectoryRecursively($dir) {
        if (!is_dir($dir)) {
            return;
        }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileinfo) {
            $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
            $todo($fileinfo->getRealPath());
        }

        rmdir($dir);
    }
}
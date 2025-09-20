<?php
// /app/core/JobManager.php

/**
 * Manages the job queue in the database.
 * Responsibilities: creating, retrieving, updating, and executing jobs.
 * It includes mechanisms for timeouts and atomic updates to ensure queue integrity.
 */
class JobManager {
    private $db;
    
    /**
     * Timeout in seconds. If a job is 'in_progress' for longer than this, it's marked as an error.
     */
    const JOB_TIMEOUT = 1800; // 30 minutes

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Adds a new job to the queue.
     * @param string $type The type of job (e.g., 'creer_backup').
     * @param array $payload Data required by the job runner, stored as JSON.
     * @return int|false The new job ID or false on failure.
     */
    public function ajouterJob($type, $payload = []) {
        $sql = "INSERT INTO jobs (type_job, payload, statut, cree_le, mis_a_jour_le) VALUES (:type, :payload, 'en_attente', NOW(), NOW())";
        $stmt = $this->db->prepare($sql);
        if ($stmt->execute([':type' => $type, ':payload' => json_encode($payload)])) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Atomically retrieves the next pending job from the queue for a worker.
     * It also checks for and fails any timed-out jobs before fetching a new one.
     * @return array|false The job data or false if no jobs are pending.
     */
    public function recupererProchainJob() {
        // First, fail any jobs that have been running for too long.
        $this->verifierTimeouts();

        $this->db->beginTransaction();
        try {
            // Lock the row to prevent other workers from picking up the same job.
            $sql = "SELECT * FROM jobs WHERE statut = 'en_attente' ORDER BY cree_le ASC LIMIT 1 FOR UPDATE";
            $stmt = $this->db->query($sql);
            $job = $stmt->fetch();

            if ($job) {
                // Immediately mark the job as in_progress so it's not picked up again.
                $this->marquerJob($job['id'], 'en_cours');
                $this->updateJobProgress($job['id'], 5, 'Worker a démarré le job...');
            }
            
            $this->db->commit();
            return $job ? $job : false;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobManager Error retrieving next job: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieves a specific job by its ID.
     * @param int $id The job ID.
     * @return mixed
     */
    public function recupererJobParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM jobs WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Lists all jobs of a specific type that are currently active (pending or running).
     * @param string $type The type of job to list.
     * @return array
     */
   public function listerJobsActifs($type = null) {
    $sql = "SELECT * FROM jobs WHERE statut IN ('en_cours', 'en_attente')";
    $params = [];
    if ($type) {
        $sql .= " AND type_job = :type";
        $params[':type'] = $type;
    }
    $sql .= " ORDER BY cree_le DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

    /**
     * Cancels a job if it is currently pending or running.
     * @param int $id The job ID.
     * @return bool True on success, false on failure.
     */
    public function annulerJob($id) {
        $sql = "UPDATE jobs SET statut = 'annule', status_message = 'Annulé manuellement par l\'utilisateur.', termine_le = NOW() WHERE id = :id AND statut IN ('en_attente', 'en_cours')";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Updates the status of a job (e.g., to 'en_cours', 'termine', 'erreur').
     * @param int $id The job ID.
     * @param string $statut The new status.
     */
    public function marquerJob($id, $statut) {
        $sql = "UPDATE jobs SET statut = :statut, termine_le = IF(statut IN ('termine', 'erreur', 'annule'), NOW(), NULL), mis_a_jour_le = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':statut' => $statut, ':id' => $id]);
    }

    /**
     * Updates the progress percentage and status message of a running job.
     * @param int $id The job ID.
     * @param int $progress The progress percentage (0-100).
     * @param string $message The status message to display.
     */
    public function updateJobProgress($id, $progress, $message = '') {
        $sql = "UPDATE jobs SET progress = :progress, status_message = :message, mis_a_jour_le = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':progress' => $progress, ':message' => $message, ':id' => $id]);
    }

    /**
     * Executes the logic for a given job.
     * This acts as a router, delegating the task to the appropriate manager class.
     * @param array $job The job data from the database.
     */
     // MODIFIED: executerJob() to add the new job type
    public function executerJob($job) {
        $payload = json_decode($job['payload'], true);
        $backupManager = new BackupManager($this, $job['id']);
        
        try {
            switch ($job['type_job']) {
                case 'creer_backup':
                    $backupFileName = $backupManager->creerSauvegarde();
                    if ($backupFileName) {
                        $this->updateJobProgress($job['id'], 100, "Sauvegarde terminée: " . $backupFileName);
                        $this->marquerJob($job['id'], 'termine');
                        enregistrerLog("Sauvegarde terminée (Job #" . $job['id'] . "). Fichier: " . $backupFileName);
                    } else {
                        throw new Exception("La création de la sauvegarde a échoué.");
                    }
                    break;
                
                case 'telecharger_et_restaurer_backup':
                    // This is the new job type
                    // Step 1: Download the file from remote storage
                    $backupManager->telechargerDepuisDistant($payload['filename']);
                    // Fall-through to the restore logic is intentional
                
                case 'restaurer_backup':
                    // Step 2: Restore the (now local) file
                    if ($backupManager->restaurerSauvegarde($payload['filename'])) {
                        $this->updateJobProgress($job['id'], 100, 'Restauration terminée.');
                        $this->marquerJob($job['id'], 'termine');
                        enregistrerLog("Restauration terminée (Job #" . $job['id'] . "). Fichier: " . $payload['filename'], "CRITICAL");
                    } else {
                        throw new Exception("La restauration a échoué.");
                    }
                    break;

                default:
                    throw new Exception("Type de job inconnu: " . $job['type_job']);
            }
        } catch (Exception $e) {
            $this->marquerJob($job['id'], 'erreur');
            $this->updateJobProgress($job['id'], 0, "Erreur: " . $e->getMessage());
            enregistrerLog("ERREUR (Job #" . $job['id'] . "): " . $e->getMessage(), "CRITICAL");
        }
    }
    
    /**
     * Finds jobs that are 'in_progress' but haven't been updated recently and marks them as 'erreur'.
     */
    private function verifierTimeouts() {
        $timeout_threshold = date('Y-m-d H:i:s', time() - self::JOB_TIMEOUT);
        $sql = "UPDATE jobs SET statut = 'erreur', status_message = 'Le job a dépassé le temps maximum d\'exécution.' WHERE statut = 'en_cours' AND mis_a_jour_le < :timeout";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':timeout' => $timeout_threshold]);
    }

     public function listerJobsArchives($limit = 25) {
        $sql = "SELECT * FROM jobs 
                WHERE statut IN ('termine', 'erreur', 'annule') 
                ORDER BY termine_le DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        // Bind the limit as an integer
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
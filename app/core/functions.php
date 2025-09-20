<?php
function get_param($cle) {
    static $parametres = null;

    if ($parametres === null) {
        $db = Database::getInstance()->getConnection();
        $results = $db->query("SELECT cle, valeur FROM parametres")->fetchAll(PDO::FETCH_KEY_PAIR);
        $parametres = $results;
    }
    
    return $parametres[$cle] ?? null;
}

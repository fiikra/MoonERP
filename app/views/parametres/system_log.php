<?php
$logFile = "C:\\MoonERP\\server\\moon_erp.log";

if (file_exists($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "<h2>MoonERP System Log</h2>";
    echo "<pre style='background:#111;color:#0f0;padding:10px;border-radius:8px;max-height:600px;overflow:auto;'>";
    foreach ($lines as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    echo "</pre>";
} else {
    echo "<p style='color:red;'>❌ Log file not found at $logFile</p>";
}
?>


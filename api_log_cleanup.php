<?php
// api_log_cleanup.php - Clean old API logs
include 'includes/db_config.php';

$days_to_keep = 7; // Keep logs for 7 days

$sql = "DELETE FROM api_log WHERE log_time < DATE_SUB(NOW(), INTERVAL $days_to_keep DAY)";
$result = $conn->query($sql);

echo "Cleaned " . $conn->affected_rows . " old log entries.\n";

// Also clean log file
$logFile = 'api_log.txt';
if (file_exists($logFile)) {
    $lines = file($logFile);
    $recentLines = array_slice($lines, -1000); // Keep last 1000 lines
    file_put_contents($logFile, $recentLines);
    echo "Cleaned log file.\n";
}

$conn->close();
?>
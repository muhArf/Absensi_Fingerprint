<?php
// mode_api.php - Simple mode API
include 'includes/db_config.php';

header('Content-Type: text/plain');

// Get current mode
$result = $conn->query("SELECT mode_scan, finger_buffer, finger_id_buffer FROM pengaturan WHERE id=1");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "MODE:" . $row['mode_scan'] . "\n";
    echo "BUFFER:" . ($row['finger_buffer'] ? 'YES' : 'NO') . "\n";
    echo "FINGER_ID:" . $row['finger_id_buffer'] . "\n";
    echo "TIME:" . date('H:i:s') . "\n";
} else {
    echo "MODE:absensi\n";
    echo "BUFFER:NO\n";
    echo "FINGER_ID:0\n";
    echo "TIME:" . date('H:i:s') . "\n";
}

$conn->close();
?>
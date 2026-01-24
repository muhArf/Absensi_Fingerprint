<?php
// force_daftar.php
include 'includes/db_config.php';

// Force mode to 'daftar' and clear buffer
$sql = "UPDATE pengaturan SET 
        mode_scan = 'daftar',
        finger_buffer = 'RESET_" . date('YmdHis') . "',
        finger_id_buffer = 0,
        updated_at = NOW()
        WHERE id=1";

if ($conn->query($sql)) {
    echo "<h2>✅ Mode changed to DAFTAR!</h2>";
    echo "<p>Buffer has been reset.</p>";
} else {
    echo "<h2>❌ Error!</h2>";
    echo "<p>" . $conn->error . "</p>";
}

// Check current status
$result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
$row = $result->fetch_assoc();

echo "<h3>Current Status:</h3>";
echo "<p>Mode: " . $row['mode_scan'] . "</p>";
echo "<p>Buffer: " . ($row['finger_buffer'] ? 'YES' : 'NO') . "</p>";
echo "<p>Finger ID Buffer: " . $row['finger_id_buffer'] . "</p>";

$conn->close();

echo "<p><a href='debug_database.php'>Debug Database</a></p>";
echo "<p><a href='fingerprint.php'>Go to Fingerprint Page</a></p>";
?>
<?php
// debug_database.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 Debug Database & Buffer</h2>";

include 'includes/db_config.php';

echo "<h3>1. Database Connection</h3>";
echo "Connection: " . ($conn->ping() ? "✅ OK" : "❌ FAILED") . "<br>";
echo "Database: absensi_fingerprint_db<br>";

echo "<h3>2. Check Tables</h3>";
$tables = ['pengaturan', 'fingerprint', 'pegawai'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    echo "$table: " . ($result->num_rows > 0 ? "✅ EXISTS" : "❌ MISSING") . "<br>";
}

echo "<h3>3. Check Pengaturan Table Structure</h3>";
$result = $conn->query("DESCRIBE pengaturan");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>4. Current Settings</h3>";
$result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "ID: " . $row['id'] . "<br>";
    echo "Mode: " . $row['mode_scan'] . "<br>";
    echo "Buffer: " . ($row['finger_buffer'] ? "✅ YES" : "❌ NO") . "<br>";
    echo "Finger ID Buffer: " . $row['finger_id_buffer'] . "<br>";
    echo "Updated: " . $row['updated_at'] . "<br>";
} else {
    echo "❌ No settings found!<br>";
}

echo "<h3>5. Test Buffer Update</h3>";
$test_data = "TEST_" . date('YmdHis');
$sql = "UPDATE pengaturan SET 
        finger_buffer = '$test_data',
        finger_id_buffer = 99,
        updated_at = NOW()
        WHERE id=1";

echo "SQL: " . htmlspecialchars($sql) . "<br>";

if ($conn->query($sql)) {
    echo "✅ Update SUCCESS<br>";
    
    // Verify
    $result = $conn->query("SELECT finger_buffer FROM pengaturan WHERE id=1");
    $row = $result->fetch_assoc();
    echo "New Buffer: " . $row['finger_buffer'] . "<br>";
} else {
    echo "❌ Update FAILED: " . $conn->error . "<br>";
}

echo "<h3>6. Check Permissions</h3>";
echo "Checking write permissions...<br>";

// Test insert into fingerprint table
$test_sql = "INSERT INTO fingerprint (finger_id, template_data) VALUES (999, 'TEST_DATA') 
             ON DUPLICATE KEY UPDATE template_data = 'TEST_DATA'";
             
echo "Test SQL: " . htmlspecialchars($test_sql) . "<br>";

if ($conn->query($test_sql)) {
    echo "✅ Fingerprint table write OK<br>";
    // Clean up
    $conn->query("DELETE FROM fingerprint WHERE finger_id = 999");
} else {
    echo "❌ Fingerprint table write FAILED: " . $conn->error . "<br>";
}

$conn->close();

echo "<h3>✅ Debug Complete</h3>";
echo "<p><a href='force_daftar.php'>Force Mode DAFTAR</a></p>";
echo "<p><a href='fingerprint.php'>Go to Fingerprint Page</a></p>";
?>
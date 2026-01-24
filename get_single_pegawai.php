<?php
include 'includes/db_config.php';
$result = $conn->query("SELECT id_pegawai FROM pegawai WHERE status='aktif' ORDER BY id_pegawai ASC LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo $row['id_pegawai'];
} else {
    echo "0";
}
$conn->close();
?>
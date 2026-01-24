<?php
// get_pegawai_count.php
include 'includes/db_config.php';

$result = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'");
$row = $result->fetch_assoc();

echo $row['total'];

$conn->close();
?>
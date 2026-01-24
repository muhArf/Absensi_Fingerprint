<?php
// ajax/refresh_attendance.php
require_once '../includes/db_config.php';

header('Content-Type: application/json');

$response = [
    'success' => true,
    'stats' => [],
    'current_time' => date('H:i:s'),
    'new_attendance' => false
];

try {
    // Get statistics
    $total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
    $hadir_hari_ini = $conn->query("SELECT COUNT(DISTINCT id_pegawai) as total FROM absensi WHERE DATE(waktu_scan) = CURDATE() AND tipe='masuk'")->fetch_assoc()['total'];
    $total_fingerprint = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE status='aktif'")->fetch_assoc()['total'];
    $absensi_hari_ini = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(waktu_scan) = CURDATE()")->fetch_assoc()['total'];
    
    $response['stats'] = [
        'total_pegawai' => $total_pegawai,
        'hadir_hari_ini' => $hadir_hari_ini,
        'total_fingerprint' => $total_fingerprint,
        'absensi_hari_ini' => $absensi_hari_ini
    ];
    
    // Cek apakah ada absensi baru dalam 10 detik terakhir
    $last_minute = date('Y-m-d H:i:s', strtotime('-10 seconds'));
    $new_check = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE waktu_scan > '$last_minute'")->fetch_assoc()['total'];
    
    if ($new_check > 0) {
        $response['new_attendance'] = true;
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>
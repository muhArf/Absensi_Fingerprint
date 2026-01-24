<?php
// api/realtime.php
include '../include/db_config.php';

// Set header JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$response = [];

try {
    // Ambil data dengan parameter keamanan
    $limit = 15;
    $sql = "SELECT a.waktu_scan, a.tipe, p.nama, a.status_absensi 
            FROM absensi a 
            JOIN pegawai p ON a.id_pegawai = p.id_pegawai
            WHERE DATE(a.waktu_scan) = CURDATE() AND p.status = 'aktif'
            ORDER BY a.waktu_scan DESC 
            LIMIT ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $data[] = [
                'nama' => htmlspecialchars($row['nama']),
                'waktu' => date('H:i:s', strtotime($row['waktu_scan'])),
                'tipe' => $row['tipe'],
                'status' => $row['status_absensi'] ?: 'tepat_waktu'
            ];
        }
        $response = [
            'success' => true,
            'data' => $data,
            'count' => count($data),
            'timestamp' => date('Y-m-d H:i:s')
        ];
    } else {
        $response = [
            'success' => true,
            'data' => [],
            'message' => 'Belum ada absensi hari ini',
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

echo json_encode($response);
$conn->close();
?>
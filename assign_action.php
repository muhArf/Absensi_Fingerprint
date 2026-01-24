<?php
include 'includes/db_config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $finger_id = isset($_POST['finger_id']) ? intval($_POST['finger_id']) : 0;
    $id_pegawai = isset($_POST['id_pegawai']) ? intval($_POST['id_pegawai']) : 0;
    
    if ($finger_id > 0 && $id_pegawai > 0) {
        $sql = "UPDATE fingerprint SET id_pegawai = $id_pegawai, updated_at = NOW() WHERE finger_id = $finger_id";
        
        if ($conn->query($sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Fingerprint berhasil diassign']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . $conn->error]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan']);
}

$conn->close();
?>
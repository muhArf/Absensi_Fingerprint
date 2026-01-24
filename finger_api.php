<?php
// finger_api.php
include 'db_config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action == 'get_buffer') {
    // Ambil template dari buffer
    $res = $conn->query("SELECT finger_buffer, finger_id_buffer FROM pengaturan WHERE id=1");
    $data = $res->fetch_assoc();
    
    header('Content-Type: application/json');
    echo json_encode([
        'template' => $data['finger_buffer'],
        'finger_id' => $data['finger_id_buffer']
    ]);
    
} elseif ($action == 'clear_buffer') {
    // Kosongkan buffer
    $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0 WHERE id=1");
    echo "Buffer cleared";
    
} elseif ($action == 'verify') {
    // Verifikasi fingerprint
    if (isset($_POST['template'])) {
        $template = $conn->real_escape_string($_POST['template']);
        
        $sql = "SELECT f.*, p.nama FROM fingerprint f 
                JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
                WHERE f.template_data = '$template' AND f.status = 'aktif'";
        
        $result = $conn->query($sql);
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            echo json_encode([
                'verified' => true,
                'id_pegawai' => $data['id_pegawai'],
                'nama' => $data['nama'],
                'finger_id' => $data['finger_id']
            ]);
        } else {
            echo json_encode(['verified' => false]);
        }
    }
} elseif ($action == 'get_count') {
    // Ambil jumlah fingerprint terdaftar
    $result = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE status = 'aktif'");
    $data = $result->fetch_assoc();
    echo $data['total'];
} else {
    http_response_code(400);
    echo "Invalid action";
}

$conn->close();
?>
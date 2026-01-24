<?php
require_once 'includes/db_config.php';

// Enable CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: text/plain; charset=utf-8');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Test endpoint
if (isset($_GET['test'])) {
    echo "=== ABSENSI FINGERPRINT API ===\n";
    echo "Status: ACTIVE\n";
    echo "Time: " . date('Y-m-d H:i:s') . "\n";
    
    // Check database
    if ($conn->ping()) {
        echo "Database: CONNECTED\n";
        
        // Get mode
        $mode_result = $conn->query("SELECT mode_scan FROM pengaturan WHERE id=1");
        if ($mode_result && $mode_result->num_rows > 0) {
            $mode = $mode_result->fetch_assoc()['mode_scan'];
            echo "Mode: " . $mode . "\n";
        } else {
            echo "Mode: absensi (default)\n";
        }
        
        // Count data
        $pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
        $fingerprint = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE status='aktif'")->fetch_assoc()['total'];
        echo "Pegawai Aktif: " . $pegawai . "\n";
        echo "Fingerprint: " . $fingerprint . "\n";
    } else {
        echo "Database: DISCONNECTED\n";
    }
    
    echo "API Ready: YES\n";
    exit;
}

// Main API endpoint
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get POST data
    $template = isset($_POST['template']) ? trim($_POST['template']) : '';
    $finger_id = isset($_POST['finger_id']) ? intval($_POST['finger_id']) : 0;
    
    // Log request
    $log_data = date('Y-m-d H:i:s') . " | Template: " . substr($template, 0, 50) . " | Finger ID: " . $finger_id . "\n";
    file_put_contents("api_log.txt", $log_data, FILE_APPEND);
    
    if (empty($template) || strlen($template) < 10) {
        echo "ERROR: Template tidak valid\n";
        exit;
    }
    
    // Clean template
    $template_clean = $conn->real_escape_string(preg_replace('/\s+/', ' ', $template));
    
    // Get system mode
    $mode_result = $conn->query("SELECT mode_scan FROM pengaturan WHERE id=1");
    $mode = 'absensi';
    if ($mode_result && $mode_result->num_rows > 0) {
        $mode = $mode_result->fetch_assoc()['mode_scan'];
    }
    
    if ($mode == 'daftar') {
        // Registration mode
        $sql = "UPDATE pengaturan SET 
                finger_buffer = '$template_clean', 
                finger_id_buffer = $finger_id,
                updated_at = NOW()
                WHERE id=1";
        
        if ($conn->query($sql)) {
            echo "TEMPLATE_TERIMA:$finger_id\n";
        } else {
            echo "ERROR: Gagal menyimpan template\n";
        }
        exit;
    }
    
    // Attendance mode
    // Search for matching template
    $sql = "SELECT f.id_pegawai, p.nama 
            FROM fingerprint f 
            JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
            WHERE f.template_data LIKE '%" . substr($template_clean, 0, 100) . "%'
            AND f.status = 'aktif' 
            AND p.status = 'aktif' 
            LIMIT 1";
    
    $result = $conn->query($sql);
    
    if (!$result || $result->num_rows == 0) {
        echo "FINGERPRINT_TIDAK_TERDAFTAR\n";
        exit;
    }
    
    $data = $result->fetch_assoc();
    $id_pegawai = $data['id_pegawai'];
    $nama = $data['nama'];
    $waktu = date('Y-m-d H:i:s');
    
    // Check last attendance
    $check_sql = "SELECT tipe FROM absensi 
                  WHERE id_pegawai = $id_pegawai 
                  AND DATE(waktu_scan) = CURDATE() 
                  ORDER BY waktu_scan DESC 
                  LIMIT 1";
    
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows == 0) {
        // First attendance - MASUK
        $tipe = 'masuk';
        $status = 'tepat_waktu';
        $response = "MASUK:$nama:$status";
    } else {
        $last = $check_result->fetch_assoc();
        
        if ($last['tipe'] == 'masuk') {
            // Already checked in - PULANG
            $tipe = 'pulang';
            $status = 'tepat_waktu';
            $response = "PULANG:$nama:$status";
        } else {
            // Already checked out - MASUK again
            $tipe = 'masuk';
            $status = 'tepat_waktu';
            $response = "MASUK:$nama:$status";
        }
    }
    
    // Save attendance
    $insert_sql = "INSERT INTO absensi (id_pegawai, waktu_scan, tipe, status_absensi) 
                   VALUES ($id_pegawai, '$waktu', '$tipe', '$status')";
    
    if ($conn->query($insert_sql)) {
        echo $response . "\n";
    } else {
        echo "ERROR: Gagal menyimpan absensi\n";
    }
    
} else {
    echo "ERROR: Metode tidak diizinkan. Gunakan POST.\n";
}

$conn->close();
?>
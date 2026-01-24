<?php
// pengaturan_action.php - FIXED VERSION
session_start();
include 'includes/db_config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

try {
    if ($action == 'set_mode' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $mode = isset($_POST['mode']) ? $conn->real_escape_string($_POST['mode']) : '';
        
        if ($mode === 'absensi' || $mode === 'daftar') {
            $sql = "UPDATE pengaturan SET 
                    mode_scan = '$mode',
                    updated_at = NOW()
                    WHERE id = 1";
            
            if ($conn->query($sql)) {
                $response = ['status' => 'success', 'message' => "Mode changed to $mode"];
            } else {
                $response = ['status' => 'error', 'message' => 'Database error: ' . $conn->error];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid mode'];
        }
        
    } elseif ($action == 'save_settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validate and sanitize inputs
        $jam_masuk_mulai = isset($_POST['jam_masuk_mulai']) ? $_POST['jam_masuk_mulai'] . ':00' : '07:00:00';
        $jam_masuk_akhir = isset($_POST['jam_masuk_akhir']) ? $_POST['jam_masuk_akhir'] . ':00' : '09:00:00';
        $jam_pulang_mulai = isset($_POST['jam_pulang_mulai']) ? $_POST['jam_pulang_mulai'] . ':00' : '16:00:00';
        $jam_pulang_akhir = isset($_POST['jam_pulang_akhir']) ? $_POST['jam_pulang_akhir'] . ':00' : '18:00:00';
        $toleransi_terlambat = isset($_POST['toleransi_terlambat']) ? intval($_POST['toleransi_terlambat']) : 30;
        $toleransi_pulang_cepat = isset($_POST['toleransi_pulang_cepat']) ? intval($_POST['toleransi_pulang_cepat']) : 30;
        
        // Validate time format
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $jam_masuk_mulai) ||
            !preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $jam_masuk_akhir) ||
            !preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $jam_pulang_mulai) ||
            !preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $jam_pulang_akhir)) {
            throw new Exception('Invalid time format');
        }
        
        $sql = "UPDATE pengaturan SET 
                jam_masuk_mulai = '$jam_masuk_mulai',
                jam_masuk_akhir = '$jam_masuk_akhir',
                jam_pulang_mulai = '$jam_pulang_mulai',
                jam_pulang_akhir = '$jam_pulang_akhir',
                toleransi_terlambat = $toleransi_terlambat,
                toleransi_pulang_cepat = $toleransi_pulang_cepat,
                updated_at = NOW()
                WHERE id = 1";
        
        if ($conn->query($sql)) {
            $response = ['status' => 'success', 'message' => 'Settings saved successfully'];
        } else {
            $response = ['status' => 'error', 'message' => 'Database error: ' . $conn->error];
        }
        
    } elseif ($action == 'reset_buffer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $sql = "UPDATE pengaturan SET 
                finger_buffer = NULL,
                finger_id_buffer = 0,
                updated_at = NOW()
                WHERE id = 1";
        
        if ($conn->query($sql)) {
            $response = ['status' => 'success', 'message' => 'Buffer reset successfully'];
        } else {
            $response = ['status' => 'error', 'message' => 'Database error: ' . $conn->error];
        }
        
    } elseif ($action == 'clear_fingerprints' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';
        
        if ($confirm === 'YA') {
            // Delete all fingerprints
            $delete_sql = "DELETE FROM fingerprint";
            
            if ($conn->query($delete_sql)) {
                $response = ['status' => 'success', 'message' => 'All fingerprints deleted'];
            } else {
                $response = ['status' => 'error', 'message' => 'Delete error: ' . $conn->error];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Confirmation required'];
        }
        
    } elseif ($action == 'get_status' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get current settings
        $result = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
        
        if ($result && $result->num_rows > 0) {
            $settings = $result->fetch_assoc();
            
            // Get system stats
            $total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
            $total_fingerprints = $conn->query("SELECT COUNT(*) as total FROM fingerprint")->fetch_assoc()['total'];
            $today_absensi = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];
            
            $response = [
                'status' => 'success',
                'data' => [
                    'settings' => $settings,
                    'stats' => [
                        'total_pegawai' => $total_pegawai,
                        'total_fingerprints' => $total_fingerprints,
                        'today_absensi' => $today_absensi
                    ]
                ]
            ];
        } else {
            $response = ['status' => 'error', 'message' => 'No settings found'];
        }
        
    } else {
        $response = ['status' => 'error', 'message' => 'Invalid action or method'];
    }
    
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => 'Exception: ' . $e->getMessage()];
}

echo json_encode($response, JSON_PRETTY_PRINT);
$conn->close();
?>
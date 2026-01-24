<?php
// absensi_api.php - FIXED VERSION
include 'includes/db_config.php';

// Enable error logging for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers
header('Content-Type: text/plain; charset=utf-8');

// Log untuk debugging - DIBUAT LEBIH AMAN
$log_file = 'api_debug.log';
$log_message = date('Y-m-d H:i:s') . " | REQUEST: " . $_SERVER['REQUEST_METHOD'] . " | ";
$log_message .= "POST_DATA: " . json_encode($_POST) . " | ";
$log_message .= "GET_DATA: " . json_encode($_GET) . " | ";
$log_message .= "IP: " . $_SERVER['REMOTE_ADDR'] . "\n";

// TAMBAHKAN ERROR HANDLING UNTUK FILE LOG
if (is_writable($log_file) || is_writable('.')) {
    @file_put_contents($log_file, $log_message, FILE_APPEND);
}

// ========== TEST ENDPOINT ==========
if (isset($_GET['test'])) {
    echo "=== ABSENSI FINGERPRINT API ===\n";
    echo "Status: ACTIVE\n";
    echo "Time: " . date('Y-m-d H:i:s') . "\n";
    echo "Database: " . ($conn->ping() ? "CONNECTED" : "DISCONNECTED") . "\n";
    
    // Get current settings
    $result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "Mode: " . ($row['mode_scan'] ?? 'absensi') . "\n";
        echo "Buffer ID: " . ($row['finger_id_buffer'] ?? 0) . "\n";
    }
    
    // Show all fingerprints with assignment
    echo "\n=== FINGERPRINTS IN DATABASE ===\n";
    $fp_result = $conn->query("
        SELECT f.finger_id, f.id_pegawai, p.nama, f.status as fp_status
        FROM fingerprint f 
        LEFT JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
        ORDER BY f.finger_id
    ");
    
    $assigned_count = 0;
    $unassigned_count = 0;
    
    while ($fp = $fp_result->fetch_assoc()) {
        $status = $fp['id_pegawai'] ? "ASSIGNED to " . ($fp['nama'] ?? 'Unknown') : "UNASSIGNED";
        echo "Finger ID: " . $fp['finger_id'] . " | " . $status . " | Status: " . $fp['fp_status'] . "\n";
        
        if ($fp['id_pegawai']) {
            $assigned_count++;
        } else {
            $unassigned_count++;
        }
    }
    
    echo "\n=== SUMMARY ===\n";
    echo "Total: " . ($assigned_count + $unassigned_count) . "\n";
    echo "Assigned: " . $assigned_count . "\n";
    echo "Unassigned: " . $unassigned_count . "\n";
    
    exit;
}

// ========== HANDLE GET REQUEST ==========
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // Clear buffer request
    if (isset($_GET['clear_buffer'])) {
        $sql = "UPDATE pengaturan SET 
                finger_buffer = NULL,
                finger_id_buffer = 0,
                updated_at = NOW()
                WHERE id=1";
        
        if ($conn->query($sql)) {
            echo "BUFFER_CLEARED\n";
            // Log tanpa error
            if (is_writable($log_file) || is_writable('.')) {
                @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Buffer cleared\n", FILE_APPEND);
            }
        } else {
            echo "ERROR:CLEAR_FAILED\n";
        }
        exit;
    }
    
    // Get current settings (for Arduino mode check)
    $result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        echo "MODE:" . ($row['mode_scan'] ?? 'absensi') . "\n";
        echo "BUFFER:" . (!empty($row['finger_buffer']) ? 'YES' : 'NO') . "\n";
        echo "FINGER_ID:" . ($row['finger_id_buffer'] ?? 0) . "\n";
        echo "TIME:" . date('H:i:s') . "\n";
        
    } else {
        // Return default values
        echo "MODE:absensi\n";
        echo "BUFFER:NO\n";
        echo "FINGER_ID:0\n";
        echo "TIME:" . date('H:i:s') . "\n";
    }
    
    exit;
}

// ========== HANDLE POST REQUEST ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $finger_id = isset($_POST['finger_id']) ? intval($_POST['finger_id']) : 0;
    $test_mode = isset($_POST['test']) ? true : false;
    
    // Log incoming request - DENGAN ERROR HANDLING
    if (is_writable($log_file) || is_writable('.')) {
        @file_put_contents($log_file, date('Y-m-d H:i:s') . " | POST finger_id=$finger_id, test_mode=" . ($test_mode ? 'YES' : 'NO') . "\n", FILE_APPEND);
    }
    
    // Validate finger_id
    if ($finger_id < 1 || $finger_id > 127) {
        echo "ERROR:INVALID_FINGER_ID\n";
        if (is_writable($log_file) || is_writable('.')) {
            @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Error: Invalid finger_id=$finger_id\n", FILE_APPEND);
        }
        exit;
    }
    
    // Get current mode from database
    $mode_result = $conn->query("SELECT mode_scan FROM pengaturan WHERE id=1");
    
    if (!$mode_result || $mode_result->num_rows == 0) {
        // Create default settings if not exist
        $conn->query("INSERT INTO pengaturan (id, mode_scan) VALUES (1, 'absensi')");
        $mode = 'absensi';
    } else {
        $mode_row = $mode_result->fetch_assoc();
        $mode = $mode_row['mode_scan'];
    }
    
    if (is_writable($log_file) || is_writable('.')) {
        @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Current mode: $mode\n", FILE_APPEND);
    }
    
    if ($mode == 'daftar') {
        // ========== MODE DAFTAR (Enrollment) ==========
        
        // Check if finger_id already exists
        $check_sql = "SELECT id_fingerprint, id_pegawai FROM fingerprint WHERE finger_id = " . $finger_id;
        $check_result = $conn->query($check_sql);
        
        if ($check_result && $check_result->num_rows > 0) {
            // Update existing fingerprint
            $update_sql = "UPDATE fingerprint SET 
                          updated_at = NOW(),
                          status = 'aktif'
                          WHERE finger_id = " . $finger_id;
            
            if ($conn->query($update_sql)) {
                // Update buffer
                $update_buffer = "UPDATE pengaturan SET 
                                 finger_id_buffer = " . $finger_id . ",
                                 finger_buffer = 'SCAN_" . date('His') . "',
                                 updated_at = NOW()
                                 WHERE id=1";
                $conn->query($update_buffer);
                
                echo "TEMPLATE_UPDATED_BUFFER:" . $finger_id . "\n";
                if (is_writable($log_file) || is_writable('.')) {
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Updated fingerprint ID: $finger_id (buffer updated)\n", FILE_APPEND);
                }
            } else {
                echo "ERROR:FP_UPDATE_FAILED\n";
                if (is_writable($log_file) || is_writable('.')) {
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Update failed: " . $conn->error . "\n", FILE_APPEND);
                }
            }
        } else {
            // Insert new fingerprint (belum di-assign ke pegawai)
            $template_data = "SENSOR_ID_" . $finger_id . "_" . date('YmdHis');
            $insert_sql = "INSERT INTO fingerprint (finger_id, template_data, created_at, status) 
                          VALUES (" . $finger_id . ", '" . $conn->real_escape_string($template_data) . "', NOW(), 'aktif')";
            
            if ($conn->query($insert_sql)) {
                // Update buffer untuk assign manual di web
                $update_buffer = "UPDATE pengaturan SET 
                                 finger_id_buffer = " . $finger_id . ",
                                 finger_buffer = 'SCAN_" . date('His') . "',
                                 updated_at = NOW()
                                 WHERE id=1";
                $conn->query($update_buffer);
                
                echo "TEMPLATE_SAVED_BUFFER:" . $finger_id . "\n";
                if (is_writable($log_file) || is_writable('.')) {
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Saved new fingerprint ID: $finger_id (buffer updated)\n", FILE_APPEND);
                }
                
            } else {
                echo "ERROR:FP_INSERT_FAILED\n";
                if (is_writable($log_file) || is_writable('.')) {
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Insert failed: " . $conn->error . "\n", FILE_APPEND);
                }
            }
        }
        
    } else {
        // ========== MODE ABSENSI (Attendance) ==========
        
        if (is_writable($log_file) || is_writable('.')) {
            @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Attendance check for finger_id: $finger_id\n", FILE_APPEND);
        }
        
        // FIXED QUERY: Check if fingerprint exists AND is assigned to an active employee
        $sql = "SELECT 
                f.id_pegawai, 
                p.nama, 
                p.status as pegawai_status,
                f.status as fingerprint_status
                FROM fingerprint f
                LEFT JOIN pegawai p ON f.id_pegawai = p.id_pegawai
                WHERE f.finger_id = " . $finger_id . "
                AND f.status = 'aktif'
                AND (f.id_pegawai IS NOT NULL AND f.id_pegawai > 0)  -- IMPORTANT: Must be assigned
                LIMIT 1";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $id_pegawai = $data['id_pegawai'] ?? 0;
            $nama = $data['nama'] ?? '';
            $pegawai_status = $data['pegawai_status'] ?? '';
            $fingerprint_status = $data['fingerprint_status'] ?? '';
            
            if (is_writable($log_file) || is_writable('.')) {
                @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Found: id_pegawai=$id_pegawai, nama=$nama, pegawai_status=$pegawai_status, fp_status=$fingerprint_status\n", FILE_APPEND);
            }
            
            if ($id_pegawai > 0) {
                if ($pegawai_status == 'aktif') {
                    // Check today's attendance
                    $today = date('Y-m-d');
                    $check_sql = "SELECT tipe 
                                 FROM absensi 
                                 WHERE id_pegawai = " . $id_pegawai . "
                                 AND DATE(waktu_scan) = '" . $today . "'
                                 ORDER BY waktu_scan DESC
                                 LIMIT 1";
                    
                    $check_result = $conn->query($check_sql);
                    
                    $current_time = date('H:i:s');
                    $attendance_type = '';
                    $response_message = '';
                    
                    if ($check_result && $check_result->num_rows > 0) {
                        $attendance = $check_result->fetch_assoc();
                        
                        // If already has 'masuk', then this is 'pulang'
                        if ($attendance['tipe'] == 'masuk') {
                            $attendance_type = 'pulang';
                            $response_message = "PULANG_SUCCESS:" . $nama;
                        } else {
                            $attendance_type = 'masuk';
                            $response_message = "MASUK_SUCCESS:" . $nama;
                        }
                    } else {
                        // No attendance today, this is 'masuk'
                        $attendance_type = 'masuk';
                        $response_message = "MASUK_SUCCESS:" . $nama;
                    }
                    
                    // PERBAIKAN: Output hanya response bersih, tanpa HTML tags
                    // Save attendance
                    $insert_sql = "INSERT INTO absensi (id_pegawai, waktu_scan, tipe) 
                                   VALUES (" . $id_pegawai . ", NOW(), '" . $attendance_type . "')";
                    
                    if ($conn->query($insert_sql)) {
                        // PERBAIKAN PENTING: TIDAK ADA OUTPUT HTML WARNING
                        // Bersihkan output buffer sebelum echo
                        ob_clean();
                        
                        if ($test_mode) {
                            echo "TEST_SUCCESS:" . $nama . "|" . $attendance_type . "|" . $current_time . "\n";
                        } else {
                            echo $response_message . "\n";
                        }
                        
                        if (is_writable($log_file) || is_writable('.')) {
                            @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Attendance saved: $response_message\n", FILE_APPEND);
                        }
                    } else {
                        echo "ERROR:ABSENSI_SAVE_FAILED\n";
                        if (is_writable($log_file) || is_writable('.')) {
                            @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Attendance save failed: " . $conn->error . "\n", FILE_APPEND);
                        }
                    }
                    
                } else {
                    echo "ERROR:EMPLOYEE_INACTIVE\n";
                    if (is_writable($log_file) || is_writable('.')) {
                        @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Employee inactive: $id_pegawai\n", FILE_APPEND);
                    }
                }
            } else {
                // This shouldn't happen with our fixed query, but just in case
                echo "FINGERPRINT_NOT_ASSIGNED\n";
                if (is_writable($log_file) || is_writable('.')) {
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Fingerprint ID $finger_id not assigned to any employee\n", FILE_APPEND);
                }
            }
            
        } else {
            // Fingerprint not found or not assigned
            echo "FINGERPRINT_NOT_REGISTERED\n";
            if (is_writable($log_file) || is_writable('.')) {
                @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Fingerprint ID $finger_id not found OR not assigned in database\n", FILE_APPEND);
                
                // Log more details for debugging
                $debug_sql = "SELECT * FROM fingerprint WHERE finger_id = " . $finger_id;
                $debug_result = $conn->query($debug_sql);
                if ($debug_result && $debug_result->num_rows > 0) {
                    $debug = $debug_result->fetch_assoc();
                    @file_put_contents($log_file, date('Y-m-d H:i:s') . " | Debug - Found but not assigned: " . json_encode($debug) . "\n", FILE_APPEND);
                }
            }
        }
    }
}

$conn->close();
?>
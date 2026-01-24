<?php
// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'absensi_fingerprint_db';

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Create tables if not exist
$tables = [
    // Table pegawai
    "CREATE TABLE IF NOT EXISTS pegawai (
        id_pegawai INT PRIMARY KEY AUTO_INCREMENT,
        nama VARCHAR(100) NOT NULL,
        nip VARCHAR(20),
        jabatan VARCHAR(100),
        status ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Table fingerprint - PERBAIKAN: id_pegawai bisa NULL
    "CREATE TABLE IF NOT EXISTS fingerprint (
        id_fingerprint INT PRIMARY KEY AUTO_INCREMENT,
        id_pegawai INT DEFAULT NULL,  -- CHANGED: NULLABLE
        template_data LONGTEXT NOT NULL,
        finger_id INT NOT NULL,
        status ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE SET NULL,  -- CHANGED: SET NULL
        UNIQUE KEY unique_finger_id (finger_id),  -- CHANGED: hanya finger_id saja
        INDEX idx_status (status),
        INDEX idx_id_pegawai (id_pegawai)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Table absensi
    "CREATE TABLE IF NOT EXISTS absensi (
        id_absensi INT PRIMARY KEY AUTO_INCREMENT,
        id_pegawai INT NOT NULL,
        waktu_scan DATETIME NOT NULL,
        tipe ENUM('masuk','pulang') NOT NULL,
        status_absensi VARCHAR(50) DEFAULT 'tepat_waktu',
        keterangan TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE CASCADE,
        INDEX idx_waktu (waktu_scan),
        INDEX idx_tipe (tipe)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Table pengaturan
    "CREATE TABLE IF NOT EXISTS pengaturan (
        id INT PRIMARY KEY DEFAULT 1,
        mode_scan ENUM('absensi','daftar') DEFAULT 'absensi',
        jam_masuk_mulai TIME DEFAULT '07:00:00',
        jam_masuk_akhir TIME DEFAULT '09:00:00',
        jam_pulang_mulai TIME DEFAULT '16:00:00',
        jam_pulang_akhir TIME DEFAULT '18:00:00',
        toleransi_terlambat INT DEFAULT 30,
        toleransi_pulang_cepat INT DEFAULT 30,
        finger_buffer LONGTEXT,
        finger_id_buffer INT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $sql) {
    if (!$conn->query($sql)) {
        error_log("Table creation error: " . $conn->error);
        // Continue anyway
    }
}

// Insert default settings if not exist
$check = $conn->query("SELECT COUNT(*) as cnt FROM pengaturan WHERE id=1");
if ($check && $check->fetch_assoc()['cnt'] == 0) {
    $conn->query("INSERT INTO pengaturan (id, mode_scan) VALUES (1, 'absensi')");
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

// Debug mode
$debug_mode = true;
if ($debug_mode) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
?>
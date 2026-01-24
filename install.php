<?php
echo '<!DOCTYPE html>
<html>
<head>
    <title>Instalasi Sistem Absensi Fingerprint</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 50px 0; }
        .install-card { background: white; border-radius: 15px; padding: 40px; max-width: 800px; margin: 0 auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .step { display: flex; align-items: center; margin-bottom: 20px; padding: 15px; border-radius: 10px; background: #f8f9fa; }
        .step-number { width: 40px; height: 40px; background: #0d6efd; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="install-card">
            <h1 class="text-center mb-4"><i class="fas fa-fingerprint"></i> Instalasi Sistem Absensi Fingerprint</h1>
            <hr>
            <div id="install-progress">';

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'absensi_fingerprint_db';

// Step 1: Connect to MySQL
echo '<div class="step">
        <div class="step-number">1</div>
        <div>
            <h5 class="mb-1">Koneksi ke MySQL</h5>
            <p class="mb-0">Mencoba menghubungkan ke database...</p>
        </div>
    </div>';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die('<div class="alert alert-danger">Koneksi MySQL gagal: ' . $conn->connect_error . '</div>');
} else {
    echo '<div class="alert alert-success">✓ Koneksi MySQL berhasil</div>';
}

// Step 2: Create database
echo '<div class="step">
        <div class="step-number">2</div>
        <div>
            <h5 class="mb-1">Membuat Database</h5>
            <p class="mb-0">Membuat database ' . $dbname . '...</p>
        </div>
    </div>';

$sql = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) === TRUE) {
    echo '<div class="alert alert-success">✓ Database berhasil dibuat</div>';
} else {
    echo '<div class="alert alert-danger">✗ Gagal membuat database: ' . $conn->error . '</div>';
}

// Select database
$conn->select_db($dbname);

// Step 3: Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS pegawai (
        id_pegawai INT PRIMARY KEY AUTO_INCREMENT,
        nama VARCHAR(100) NOT NULL,
        nip VARCHAR(20),
        jabatan VARCHAR(100),
        status ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS fingerprint (
        id_fingerprint INT PRIMARY KEY AUTO_INCREMENT,
        id_pegawai INT NOT NULL,
        template_data TEXT NOT NULL,
        finger_id INT NOT NULL,
        status ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE CASCADE,
        UNIQUE KEY unique_finger (id_pegawai, finger_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS absensi (
        id_absensi INT PRIMARY KEY AUTO_INCREMENT,
        id_pegawai INT NOT NULL,
        waktu_scan DATETIME NOT NULL,
        tipe ENUM('masuk','pulang') NOT NULL,
        status_absensi VARCHAR(50) DEFAULT 'tepat_waktu',
        keterangan TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS pengaturan (
        id INT PRIMARY KEY DEFAULT 1,
        mode_scan ENUM('absensi','daftar') DEFAULT 'absensi',
        jam_masuk_mulai TIME DEFAULT '07:00:00',
        jam_masuk_akhir TIME DEFAULT '09:00:00',
        jam_pulang_mulai TIME DEFAULT '16:00:00',
        jam_pulang_akhir TIME DEFAULT '18:00:00',
        toleransi_terlambat INT DEFAULT 30,
        toleransi_pulang_cepat INT DEFAULT 30,
        finger_buffer TEXT,
        finger_id_buffer INT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

echo '<div class="step">
        <div class="step-number">3</div>
        <div>
            <h5 class="mb-1">Membuat Tabel Database</h5>
            <p class="mb-0">Membuat tabel-tabel sistem...</p>
        </div>
    </div>';

foreach ($tables as $i => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo '<div class="alert alert-success">✓ Tabel ' . ($i+1) . ' berhasil dibuat</div>';
    } else {
        echo '<div class="alert alert-danger">✗ Error membuat tabel: ' . $conn->error . '</div>';
    }
}

// Step 4: Insert default data
echo '<div class="step">
        <div class="step-number">4</div>
        <div>
            <h5 class="mb-1">Data Awal</h5>
            <p class="mb-0">Menambahkan data default...</p>
        </div>
    </div>';

// Insert default settings
$conn->query("INSERT IGNORE INTO pengaturan (id) VALUES (1)");
echo '<div class="alert alert-success">✓ Pengaturan default ditambahkan</div>';

// Insert sample employees
$conn->query("INSERT IGNORE INTO pegawai (nama, nip, jabatan) VALUES 
    ('Administrator', '001', 'Admin Sistem'),
    ('Budi Santoso', '002', 'Staff IT'),
    ('Siti Aminah', '003', 'HRD'),
    ('Ahmad Fauzi', '004', 'Staff Operasional'),
    ('Dewi Lestari', '005', 'Akuntan')");
echo '<div class="alert alert-success">✓ Data contoh pegawai ditambahkan</div>';

$conn->close();

echo '</div>
        <hr>
        <div class="alert alert-success text-center">
            <h4><i class="fas fa-check-circle"></i> Instalasi Berhasil!</h4>
            <p>Sistem Absensi Fingerprint telah siap digunakan.</p>
        </div>
        
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-play-circle"></i> Mulai Menggunakan Sistem
            </a>
        </div>
        
        <div class="mt-4 p-3 bg-light rounded">
            <h6><i class="fas fa-lightbulb"></i> Informasi Login:</h6>
            <ul class="mb-0">
                <li>Akses dashboard: <strong>index.php</strong></li>
                <li>API absensi: <strong>absensi.php</strong></li>
                <li>API mode: <strong>mode_api.php</strong></li>
                <li>Test API: <code>absensi.php?test=1</code></li>
                <li>Database: ' . $dbname . '</li>
            </ul>
        </div>
        
        <div class="mt-4 text-center text-muted">
            <small>Sistem Absensi Fingerprint v1.0 | ESP8266 + Fingerprint Sensor</small>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>';
?>
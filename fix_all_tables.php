<?php
// fix_all_tables.php
include 'includes/db_config.php';

echo "<h2>🔧 Fix All Database Tables</h2>";

// ========== PERBAIKI TABEL PENGATURAN ==========
echo "<h3>1. Fixing pengaturan table...</h3>";

// Cek struktur
$result = $conn->query("DESCRIBE pengaturan");
$columns = [];
while($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}

echo "Current columns: " . implode(", ", $columns) . "<br>";

// Tambah kolom yang missing
$missing_columns = [];

if (!in_array('updated_at', $columns)) {
    echo "Adding 'updated_at' column... ";
    $sql = "ALTER TABLE pengaturan ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    if ($conn->query($sql)) {
        echo "✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

if (!in_array('finger_buffer', $columns)) {
    echo "Adding 'finger_buffer' column... ";
    $sql = "ALTER TABLE pengaturan ADD COLUMN finger_buffer LONGTEXT";
    if ($conn->query($sql)) {
        echo "✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

if (!in_array('finger_id_buffer', $columns)) {
    echo "Adding 'finger_id_buffer' column... ";
    $sql = "ALTER TABLE pengaturan ADD COLUMN finger_id_buffer INT DEFAULT 0";
    if ($conn->query($sql)) {
        echo "✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

// ========== PERBAIKI TABEL FINGERPRINT ==========
echo "<h3>2. Fixing fingerprint table...</h3>";

// Cek struktur fingerprint
$result = $conn->query("DESCRIBE fingerprint");
$fp_columns = [];
while($row = $result->fetch_assoc()) {
    $fp_columns[] = $row['Field'];
}

echo "Current columns: " . implode(", ", $fp_columns) . "<br>";

// Pastikan id_pegawai bisa NULL
$result = $conn->query("SHOW COLUMNS FROM fingerprint WHERE Field = 'id_pegawai'");
if ($result->num_rows > 0) {
    $col = $result->fetch_assoc();
    if ($col['Null'] == 'NO') {
        echo "Making id_pegawai nullable... ";
        
        // Drop foreign key constraint if exists
        $fk_result = $conn->query("SELECT CONSTRAINT_NAME 
                                 FROM information_schema.KEY_COLUMN_USAGE 
                                 WHERE TABLE_SCHEMA = DATABASE() 
                                 AND TABLE_NAME = 'fingerprint' 
                                 AND COLUMN_NAME = 'id_pegawai' 
                                 AND REFERENCED_TABLE_NAME IS NOT NULL");
        
        if ($fk_result->num_rows > 0) {
            $fk_name = $fk_result->fetch_assoc()['CONSTRAINT_NAME'];
            $conn->query("ALTER TABLE fingerprint DROP FOREIGN KEY $fk_name");
        }
        
        $sql = "ALTER TABLE fingerprint MODIFY COLUMN id_pegawai INT DEFAULT NULL";
        if ($conn->query($sql)) {
            echo "✅<br>";
            
            // Add foreign key back
            $conn->query("ALTER TABLE fingerprint ADD FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE SET NULL");
        } else {
            echo "❌ " . $conn->error . "<br>";
        }
    }
}

// Tambah updated_at jika belum ada
if (!in_array('updated_at', $fp_columns)) {
    echo "Adding 'updated_at' to fingerprint... ";
    $sql = "ALTER TABLE fingerprint ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    if ($conn->query($sql)) {
        echo "✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

// ========== BUAT TABEL JIKA BELUM ADA ==========
echo "<h3>3. Creating missing tables...</h3>";

// Table pengaturan jika belum ada
$result = $conn->query("SHOW TABLES LIKE 'pengaturan'");
if ($result->num_rows == 0) {
    echo "Creating pengaturan table... ";
    $sql = "CREATE TABLE pengaturan (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql)) {
        echo "✅<br>";
        // Insert default
        $conn->query("INSERT INTO pengaturan (id, mode_scan) VALUES (1, 'absensi')");
        echo "Inserted default settings ✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

// Table fingerprint jika belum ada
$result = $conn->query("SHOW TABLES LIKE 'fingerprint'");
if ($result->num_rows == 0) {
    echo "Creating fingerprint table... ";
    $sql = "CREATE TABLE fingerprint (
        id_fingerprint INT PRIMARY KEY AUTO_INCREMENT,
        id_pegawai INT DEFAULT NULL,
        template_data LONGTEXT NOT NULL,
        finger_id INT NOT NULL,
        status ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_finger_id (finger_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql)) {
        echo "✅<br>";
    } else {
        echo "❌ " . $conn->error . "<br>";
    }
}

// ========== UPDATE DATA DEFAULT ==========
echo "<h3>4. Updating default data...</h3>";

// Cek jika ada data di pengaturan
$result = $conn->query("SELECT COUNT(*) as cnt FROM pengaturan WHERE id=1");
$row = $result->fetch_assoc();

if ($row['cnt'] == 0) {
    echo "Inserting default settings... ";
    $sql = "INSERT INTO pengaturan (id, mode_scan) VALUES (1, 'daftar')";
    if ($conn->query($sql)) {
        echo "✅<br>";
    }
} else {
    echo "Settings already exist ✅<br>";
    
    // Update mode to daftar
    $conn->query("UPDATE pengaturan SET mode_scan = 'daftar', updated_at = NOW() WHERE id=1");
    echo "Set mode to DAFTAR ✅<br>";
}

// ========== TEST SISTEM ==========
echo "<h3>5. Testing system...</h3>";

// Test 1: Update buffer
echo "Test 1: Update buffer... ";
$test_data = "TEST_" . date('YmdHis');
$sql = "UPDATE pengaturan SET 
        finger_buffer = '$test_data',
        finger_id_buffer = 99,
        updated_at = NOW()
        WHERE id=1";

if ($conn->query($sql)) {
    echo "✅<br>";
} else {
    echo "❌ " . $conn->error . "<br>";
}

// Test 2: Insert fingerprint tanpa id_pegawai
echo "Test 2: Insert fingerprint... ";
$sql = "INSERT INTO fingerprint (finger_id, template_data) VALUES (999, 'TEST_DATA')
        ON DUPLICATE KEY UPDATE template_data = 'TEST_DATA'";

if ($conn->query($sql)) {
    echo "✅<br>";
    // Clean up
    $conn->query("DELETE FROM fingerprint WHERE finger_id = 999");
} else {
    echo "❌ " . $conn->error . "<br>";
}

// Tampilkan status akhir
echo "<h3>6. Final Status:</h3>";

$result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
$settings = $result->fetch_assoc();

echo "<strong>Mode:</strong> " . $settings['mode_scan'] . "<br>";
echo "<strong>Buffer:</strong> " . ($settings['finger_buffer'] ? 'YES' : 'NO') . "<br>";
echo "<strong>Finger ID Buffer:</strong> " . $settings['finger_id_buffer'] . "<br>";
echo "<strong>Updated:</strong> " . $settings['updated_at'] . "<br>";

$conn->close();

echo "<hr>";
echo "<h2>✅ Database Fix Complete!</h2>";
echo "<p><a href='pengaturan.php'>Go to Settings Page</a></p>";
echo "<p><a href='fingerprint.php'>Go to Fingerprint Page</a></p>";
echo "<p><a href='absensi_api.php?test=1'>Test API</a></p>";
?>
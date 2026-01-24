<?php
// fix_database.php
include 'includes/db_config.php';

echo "<h3>Perbaikan Struktur Database</h3>";

// 1. Ubah struktur tabel fingerprint jika perlu
$result = $conn->query("SHOW COLUMNS FROM fingerprint LIKE 'id_pegawai'");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    if ($row['Null'] == 'NO') {
        echo "Memperbaiki struktur tabel fingerprint...<br>";
        
        // Drop foreign key first
        $conn->query("ALTER TABLE fingerprint DROP FOREIGN KEY fingerprint_ibfk_1");
        
        // Modify column to allow NULL
        $conn->query("ALTER TABLE fingerprint MODIFY id_pegawai INT DEFAULT NULL");
        
        // Add foreign key back
        $conn->query("ALTER TABLE fingerprint ADD FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE SET NULL");
        
        echo "Struktur fingerprint diperbaiki<br>";
    } else {
        echo "Tabel fingerprint sudah benar (id_pegawai bisa NULL)<br>";
    }
}

// 2. Cek unique constraint
$result = $conn->query("SHOW INDEX FROM fingerprint WHERE Key_name = 'unique_finger'");
if ($result && $result->num_rows > 0) {
    echo "Menghapus constraint unique_finger yang salah...<br>";
    $conn->query("ALTER TABLE fingerprint DROP INDEX unique_finger");
}

// 3. Buat unique constraint yang benar (hanya finger_id)
$result = $conn->query("SHOW INDEX FROM fingerprint WHERE Key_name = 'unique_finger_id'");
if (!$result || $result->num_rows == 0) {
    echo "Membuat unique constraint untuk finger_id...<br>";
    $conn->query("ALTER TABLE fingerprint ADD UNIQUE KEY unique_finger_id (finger_id)");
}

// 4. Tambah kolom updated_at jika belum ada
$result = $conn->query("SHOW COLUMNS FROM fingerprint LIKE 'updated_at'");
if (!$result || $result->num_rows == 0) {
    echo "Menambah kolom updated_at...<br>";
    $conn->query("ALTER TABLE fingerprint ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
}

echo "<h3>Perbaikan selesai!</h3>";
echo "<a href='fingerprint.php'>Kembali ke Fingerprint Management</a>";

$conn->close();
?>
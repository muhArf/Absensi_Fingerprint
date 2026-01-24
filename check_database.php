<?php
// check_database.php - Cek status database
include 'include/db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Status Database</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body class='bg-light'>
    <div class='container mt-5'>
        <div class='card'>
            <div class='card-header bg-primary text-white'>
                <h4><i class='bi bi-database'></i> Status Database Sistem</h4>
            </div>
            <div class='card-body'>
                <table class='table table-striped'>
                    <tr>
                        <th>Komponen</th>
                        <th>Status</th>
                        <th>Jumlah Data</th>
                    </tr>";

// Cek tabel dan jumlah data
$tables = ['pegawai', 'fingerprint', 'absensi', 'pengaturan'];
$total_tables = 0;
$total_data = 0;

foreach ($tables as $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    $exists = ($check->num_rows > 0) ? '✓ Ada' : '✗ Tidak Ada';
    
    if ($check->num_rows > 0) {
        $count = $conn->query("SELECT COUNT(*) as total FROM $table");
        $row = $count->fetch_assoc();
        $jumlah = $row['total'];
        $total_data += $jumlah;
        $total_tables++;
    } else {
        $jumlah = 0;
    }
    
    echo "<tr>
            <td>Tabel $table</td>
            <td><span class='badge " . (($check->num_rows > 0) ? 'bg-success' : 'bg-danger') . "'>$exists</span></td>
            <td>$jumlah</td>
          </tr>";
}

echo "</table>
        <div class='alert " . (($total_tables == 4) ? 'alert-success' : 'alert-warning') . "'>
            <h5>Ringkasan:</h5>
            <ul>
                <li>Tabel yang tersedia: $total_tables/4</li>
                <li>Total data: $total_data</li>
                <li>Waktu Server: " . date('Y-m-d H:i:s') . "</li>
                <li>Status Koneksi: " . (($conn->connect_error) ? 'Error' : 'Connected') . "</li>
            </ul>
        </div>
        
        <div class='text-center'>
            <a href='index.php' class='btn btn-primary'>Kembali ke Dashboard</a>";
            
if ($total_tables < 4) {
    echo " <a href='install.php' class='btn btn-warning'>Jalankan Instalasi</a>";
}

echo "   </div>
        </div>
    </div>
</body>
</html>";
?>
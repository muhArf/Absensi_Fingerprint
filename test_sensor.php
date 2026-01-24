<?php
include 'includes/db_config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Sensor Fingerprint</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">
    <h2>🧪 Test Sensor Fingerprint</h2>
    
    <?php
    // Check current buffer
    $result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
    $row = $result->fetch_assoc();
    ?>
    
    <div class="card mt-3">
        <div class="card-header">Current Settings</div>
        <div class="card-body">
            <p><strong>Mode:</strong> <?php echo $row['mode_scan'] ?? 'absensi'; ?></p>
            <p><strong>Buffer Status:</strong> <?php echo !empty($row['finger_buffer']) ? 'ADA' : 'KOSONG'; ?></p>
            <p><strong>Finger ID Buffer:</strong> <?php echo $row['finger_id_buffer'] ?? 0; ?></p>
            <p><strong>Last Update:</strong> <?php echo $row['updated_at'] ?? '-'; ?></p>
        </div>
    </div>
    
    <div class="card mt-3">
        <div class="card-header">Database Stats</div>
        <div class="card-body">
            <?php
            $fps = $conn->query("SELECT COUNT(*) as total FROM fingerprint")->fetch_assoc()['total'];
            $assigned = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE id_pegawai > 0")->fetch_assoc()['total'];
            $pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
            ?>
            <p>Total Fingerprints: <?php echo $fps; ?></p>
            <p>Assigned Fingerprints: <?php echo $assigned; ?></p>
            <p>Active Employees: <?php echo $pegawai; ?></p>
        </div>
    </div>
    
    <div class="card mt-3">
        <div class="card-header">Test Actions</div>
        <div class="card-body">
            <a href="fingerprint.php?force_mode=daftar" class="btn btn-warning">Force Mode Daftar</a>
            <a href="fingerprint.php?force_mode=absensi" class="btn btn-success">Force Mode Absensi</a>
            <a href="absensi_api.php?clear_buffer=1" class="btn btn-danger">Clear Buffer</a>
            <a href="absensi_api.php?test=1" class="btn btn-info" target="_blank">Test API</a>
            <a href="fingerprint.php" class="btn btn-primary">Back to Fingerprint</a>
        </div>
    </div>
    
    <div class="card mt-3">
        <div class="card-header">Recent API Logs</div>
        <div class="card-body">
            <?php
            $logs = $conn->query("SELECT * FROM api_log ORDER BY id DESC LIMIT 10");
            if ($logs->num_rows > 0) {
                echo '<div style="max-height: 300px; overflow-y: auto;">';
                while($log = $logs->fetch_assoc()) {
                    echo '<div class="border-bottom py-2">';
                    echo '<small class="text-muted">' . $log['log_time'] . '</small><br>';
                    echo htmlspecialchars($log['log_message']);
                    if ($log['finger_id'] > 0) {
                        echo ' <span class="badge bg-info">ID: ' . $log['finger_id'] . '</span>';
                    }
                    echo '</div>';
                }
                echo '</div>';
            } else {
                echo '<p>No logs found</p>';
            }
            ?>
        </div>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>
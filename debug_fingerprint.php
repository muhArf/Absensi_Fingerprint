<?php
// debug_fingerprint.php - ENHANCED VERSION
include 'includes/db_config.php';

$page_title = "Debug Fingerprint System";

// Handle actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'reset_buffer':
            $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0 WHERE id=1");
            header("Location: debug_fingerprint.php?msg=Buffer reset");
            exit;
            
        case 'test_mode_daftar':
            $conn->query("UPDATE pengaturan SET mode_scan = 'daftar' WHERE id=1");
            header("Location: debug_fingerprint.php?msg=Mode set to DAFTAR");
            exit;
            
        case 'test_mode_absensi':
            $conn->query("UPDATE pengaturan SET mode_scan = 'absensi' WHERE id=1");
            header("Location: debug_fingerprint.php?msg=Mode set to ABSENSI");
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        body { background: #f8f9fa; padding: 20px; }
        .card { margin-bottom: 20px; border-radius: 10px; }
        .status-badge { font-size: 12px; padding: 3px 8px; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4"><i class="bi bi-bug"></i> Debug Fingerprint System</h1>
        
        <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($_GET['msg']); ?></div>
        <?php endif; ?>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <a href="debug_fingerprint.php?action=reset_buffer" class="btn btn-warning btn-sm w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset Buffer
                        </a>
                    </div>
                    <div class="col-md-4 mb-2">
                        <a href="debug_fingerprint.php?action=test_mode_daftar" class="btn btn-info btn-sm w-100">
                            <i class="bi bi-plus-circle"></i> Set Mode DAFTAR
                        </a>
                    </div>
                    <div class="col-md-4 mb-2">
                        <a href="debug_fingerprint.php?action=test_mode_absensi" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-check-circle"></i> Set Mode ABSENSI
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- System Status -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-speedometer2"></i> System Status</h5>
            </div>
            <div class="card-body">
                <?php
                // Get system status
                $status_sql = "SELECT * FROM pengaturan WHERE id=1";
                $status_result = $conn->query($status_sql);
                $status = $status_result->fetch_assoc();
                
                // Count data
                $fingerprint_count = $conn->query("SELECT COUNT(*) as total FROM fingerprint")->fetch_assoc()['total'];
                $assigned_count = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE id_pegawai IS NOT NULL AND id_pegawai > 0")->fetch_assoc()['total'];
                $pegawai_count = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
                $today = date('Y-m-d');
                $attendance_count = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(waktu_scan) = '$today'")->fetch_assoc()['total'];
                ?>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6>Current Mode</h6>
                                <h3 class="<?php echo ($status['mode_scan'] == 'daftar') ? 'text-info' : 'text-success'; ?>">
                                    <?php echo strtoupper($status['mode_scan']); ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6>Fingerprints</h6>
                                <h3 class="text-primary"><?php echo $fingerprint_count; ?></h3>
                                <small><?php echo $assigned_count; ?> assigned</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6>Active Employees</h6>
                                <h3 class="text-success"><?php echo $pegawai_count; ?></h3>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6>Today's Attendance</h6>
                                <h3 class="text-warning"><?php echo $attendance_count; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-3">
                    <h6>Buffer Status:</h6>
                    <p>
                        Finger ID Buffer: <strong><?php echo $status['finger_id_buffer'] ?: 'None'; ?></strong>
                        <?php if ($status['finger_buffer']): ?>
                        | Has Buffer: <span class="badge bg-warning">Yes</span>
                        <?php endif; ?>
                    </p>
                    <p>Last Updated: <?php echo $status['updated_at']; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Fingerprint Details -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-fingerprint"></i> Fingerprint Details</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Finger ID</th>
                                <th>Employee</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT f.*, p.nama, p.status as pegawai_status 
                                    FROM fingerprint f 
                                    LEFT JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
                                    ORDER BY f.finger_id";
                            
                            $result = $conn->query($sql);
                            
                            if ($result->num_rows > 0):
                                while($row = $result->fetch_assoc()):
                            ?>
                            <tr>
                                <td><?php echo $row['id_fingerprint']; ?></td>
                                <td>
                                    <strong><?php echo $row['finger_id']; ?></strong>
                                    <?php if ($row['finger_id'] == $status['finger_id_buffer']): ?>
                                    <span class="badge bg-warning status-badge">Buffer</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['nama']): ?>
                                        <?php echo htmlspecialchars($row['nama']); ?>
                                        <br><small class="text-muted">Status: <?php echo $row['pegawai_status']; ?></small>
                                    <?php else: ?>
                                        <span class="text-danger">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo ($row['status'] == 'aktif') ? 'success' : 'danger'; ?> status-badge">
                                        <?php echo strtoupper($row['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <a href="assign_fingerprint.php?id=<?php echo $row['id_fingerprint']; ?>" 
                                       class="btn btn-sm btn-primary" title="Assign">
                                        <i class="bi bi-link"></i>
                                    </a>
                                    <a href="debug_fingerprint.php?test_id=<?php echo $row['finger_id']; ?>" 
                                       class="btn btn-sm btn-info" title="Test">
                                        <i class="bi bi-play-circle"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            else: 
                            ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">
                                    No fingerprints found in database.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Test Specific Finger ID -->
        <?php if (isset($_GET['test_id'])): 
            $test_id = intval($_GET['test_id']);
            $test_sql = "SELECT f.*, p.nama, p.status as pegawai_status 
                        FROM fingerprint f 
                        LEFT JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
                        WHERE f.finger_id = $test_id";
            $test_result = $conn->query($test_sql);
        ?>
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-play-circle"></i> Testing Finger ID: <?php echo $test_id; ?></h5>
            </div>
            <div class="card-body">
                <?php if ($test_result->num_rows > 0): 
                    $test_row = $test_result->fetch_assoc();
                ?>
                <div class="alert alert-success">
                    <h6><i class="bi bi-check-circle"></i> Found in Database</h6>
                    <p><strong>Finger ID:</strong> <?php echo $test_row['finger_id']; ?></p>
                    <p><strong>Assigned to:</strong> 
                        <?php if ($test_row['nama']): ?>
                            <?php echo htmlspecialchars($test_row['nama']); ?>
                            <span class="badge bg-<?php echo ($test_row['pegawai_status'] == 'aktif') ? 'success' : 'danger'; ?>">
                                <?php echo $test_row['pegawai_status']; ?>
                            </span>
                        <?php else: ?>
                            <span class="text-danger">Not Assigned</span>
                        <?php endif; ?>
                    </p>
                    <p><strong>Fingerprint Status:</strong> 
                        <span class="badge bg-<?php echo ($test_row['status'] == 'aktif') ? 'success' : 'danger'; ?>">
                            <?php echo $test_row['status']; ?>
                        </span>
                    </p>
                    
                    <hr>
                    
                    <h6>Expected API Response:</h6>
                    <div class="alert alert-secondary">
                        <code>
                            <?php
                            if ($test_row['id_pegawai'] > 0 && $test_row['pegawai_status'] == 'aktif' && $test_row['status'] == 'aktif') {
                                echo "MASUK_SUCCESS: " . $test_row['nama'] . "\n";
                                echo "or PULANG_SUCCESS: " . $test_row['nama'];
                            } else if ($test_row['id_pegawai'] == 0) {
                                echo "FINGERPRINT_NOT_ASSIGNED";
                            } else if ($test_row['pegawai_status'] != 'aktif') {
                                echo "ERROR:EMPLOYEE_INACTIVE";
                            } else if ($test_row['status'] != 'aktif') {
                                echo "FINGERPRINT_NOT_REGISTERED";
                            } else {
                                echo "FINGERPRINT_NOT_REGISTERED";
                            }
                            ?>
                        </code>
                    </div>
                    
                    <p>
                        <a href="assign_fingerprint.php?id=<?php echo $test_row['id_fingerprint']; ?>" 
                           class="btn btn-primary">
                            <i class="bi bi-link"></i> Assign to Employee
                        </a>
                        <a href="debug_fingerprint.php" class="btn btn-secondary">Back to List</a>
                    </p>
                    
                <?php else: ?>
                <div class="alert alert-danger">
                    <h6><i class="bi bi-exclamation-triangle"></i> Not Found in Database</h6>
                    <p>Finger ID <?php echo $test_id; ?> is not registered in the system.</p>
                    <p>Possible reasons:</p>
                    <ul>
                        <li>Fingerprint not enrolled properly</li>
                        <li>Database not updated after enrollment</li>
                        <li>Wrong finger_id stored in sensor</li>
                    </ul>
                    <p>
                        <a href="debug_fingerprint.php" class="btn btn-secondary">Back to List</a>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- API Test -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-terminal"></i> API Test</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <a href="absensi_api.php?test=1" target="_blank" class="btn btn-outline-primary">
                        <i class="bi bi-plug"></i> Test API Connection
                    </a>
                </div>
                
                <h6>Test Manual API Calls:</h6>
                <div class="alert alert-light">
                    <p><strong>Check Mode:</strong> <code>absensi_api.php</code> (GET)</p>
                    <p><strong>Test Finger ID 1:</strong> <code>absensi_api.php?finger_info=1</code> (GET)</p>
                    <p><strong>Force Mode Daftar:</strong> <code>absensi_api.php?force_mode=daftar</code> (GET)</p>
                    <p><strong>Clear Buffer:</strong> <code>absensi_api.php?clear_buffer=1</code> (GET)</p>
                </div>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="card">
            <div class="card-body text-center">
                <a href="fingerprint.php" class="btn btn-primary me-2">
                    <i class="bi bi-list"></i> Fingerprint Management
                </a>
                <a href="pegawai.php" class="btn btn-success me-2">
                    <i class="bi bi-people"></i> Employee Management
                </a>
                <a href="absensi.php" class="btn btn-warning">
                    <i class="bi bi-calendar-check"></i> Attendance Report
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
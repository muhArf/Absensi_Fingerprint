<?php
// fingerprint.php - SAME LOGIC, SAME SIDEBAR AS INDEX.PHP
session_start();
require_once 'includes/db_config.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$page_title = "Manajemen Fingerprint";

// Initialize variables
$current_mode = 'absensi';
$has_buffer = false;
$buffer_finger_id = 0;
$error_msg = '';
$success_msg = '';

// Handle GET parameters for messages
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'mode_changed') {
        $success_msg = "Mode berhasil diubah";
    } elseif ($_GET['msg'] == 'deleted') {
        $success_msg = "Fingerprint berhasil dihapus";
    } elseif ($_GET['msg'] == 'assigned') {
        $success_msg = "Fingerprint berhasil diassign ke pegawai";
    }
}

try {
    // Get current mode and buffer
    $settings_result = $conn->query("SELECT mode_scan, finger_buffer, finger_id_buffer FROM pengaturan WHERE id=1");
    
    if ($settings_result && $settings_result->num_rows > 0) {
        $settings = $settings_result->fetch_assoc();
        $current_mode = $settings['mode_scan'] ?? 'absensi';
        $has_buffer = !empty($settings['finger_buffer']);
        $buffer_finger_id = $settings['finger_id_buffer'] ?? 0;
    } else {
        $conn->query("INSERT IGNORE INTO pengaturan (id, mode_scan) VALUES (1, 'absensi')");
    }

    // Handle mode change
    if (isset($_POST['change_mode'])) {
        $new_mode = ($current_mode == 'absensi') ? 'daftar' : 'absensi';
        $sql = "UPDATE pengaturan SET mode_scan = '" . $conn->real_escape_string($new_mode) . "' WHERE id=1";
        
        if ($conn->query($sql)) {
            if ($new_mode == 'absensi') {
                $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0 WHERE id=1");
            }
            
            header("Location: fingerprint.php?msg=mode_changed");
            exit();
        } else {
            $error_msg = "Gagal mengubah mode: " . $conn->error;
        }
    }

    // Handle fingerprint registration
    if (isset($_POST['register_finger'])) {
        $id_pegawai = intval($_POST['id_pegawai']);
        $finger_id = intval($_POST['finger_id']);
        
        if ($id_pegawai > 0 && $finger_id > 0) {
            $buffer_result = $conn->query("SELECT finger_buffer FROM pengaturan WHERE id=1");
            
            if ($buffer_result && $buffer_result->num_rows > 0) {
                $buffer_data = $buffer_result->fetch_assoc();
                $buffer = $buffer_data['finger_buffer'];
                
                if (!empty($buffer)) {
                    $check = $conn->query("SELECT id_fingerprint FROM fingerprint WHERE finger_id = $finger_id");
                    
                    if ($check->num_rows > 0) {
                        $sql = "UPDATE fingerprint SET 
                                id_pegawai = $id_pegawai,
                                template_data = '" . $conn->real_escape_string($buffer) . "',
                                updated_at = NOW()
                                WHERE finger_id = $finger_id";
                    } else {
                        $sql = "INSERT INTO fingerprint (id_pegawai, finger_id, template_data) 
                                VALUES ($id_pegawai, $finger_id, '" . $conn->real_escape_string($buffer) . "')";
                    }
                    
                    if ($conn->query($sql)) {
                        $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0 WHERE id=1");
                        $success_msg = "Fingerprint berhasil didaftarkan!";
                        $has_buffer = false;
                        $buffer_finger_id = 0;
                    } else {
                        $error_msg = "Error: " . $conn->error;
                    }
                } else {
                    $error_msg = "Tidak ada data fingerprint di buffer!";
                }
            }
        } else {
            $error_msg = "Pilih pegawai dan jari terlebih dahulu!";
        }
    }

    // Handle delete
    if (isset($_GET['delete'])) {
        $id = intval($_GET['delete']);
        $conn->query("DELETE FROM fingerprint WHERE id_fingerprint = $id");
        header("Location: fingerprint.php?msg=deleted");
        exit();
    }

    // Handle quick assign
    if (isset($_POST['quick_assign'])) {
        $id_fingerprint = intval($_POST['id_fingerprint']);
        $id_pegawai = intval($_POST['id_pegawai']);
        
        if ($id_pegawai > 0) {
            $sql = "UPDATE fingerprint SET 
                    id_pegawai = $id_pegawai,
                    updated_at = NOW()
                    WHERE id_fingerprint = $id_fingerprint";
            
            if ($conn->query($sql)) {
                $success_msg = "Fingerprint berhasil diassign!";
            }
        }
    }

    // Get statistics
    $total_fingerprints = 0;
    $assigned_fingerprints = 0;
    
    $result = $conn->query("SELECT COUNT(*) as total FROM fingerprint");
    if ($result) {
        $row = $result->fetch_assoc();
        $total_fingerprints = $row['total'] ?? 0;
    }
    
    $result = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE id_pegawai IS NOT NULL AND id_pegawai > 0");
    if ($result) {
        $row = $result->fetch_assoc();
        $assigned_fingerprints = $row['total'] ?? 0;
    }
    
    $unassigned_fingerprints = $total_fingerprints - $assigned_fingerprints;

} catch (Exception $e) {
    $error_msg = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Absensi Fingerprint</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* ========== COPY PASTE STYLE DARI INDEX.PHP ========== */
        :root {
            --primary: #4e73df;
            --primary-dark: #2e59d9;
            --secondary: #858796;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
            --sidebar-width: 250px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        /* ========== SIDEBAR - SAMA PERSIS DENGAN INDEX.PHP ========== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            padding: 1.5rem 1rem;
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-brand h3 {
            font-weight: 700;
            font-size: 1.5rem;
            margin: 0;
        }
        
        .sidebar-brand .logo-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .sidebar-nav {
            padding: 1.5rem 0;
        }
        
        .nav-item {
            margin-bottom: 5px;
            padding: 0 0.75rem;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.85rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            font-weight: 500;
        }
        
        .nav-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }
        
        .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .nav-link i {
            width: 25px;
            font-size: 1.1rem;
            margin-right: 10px;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
        }
        
        .sidebar-footer i {
            color: var(--warning);
            margin-right: 5px;
        }
        
        /* ========== MAIN CONTENT - SAMA PERSIS ========== */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
        }
        
        /* ========== STYLE LAMA UNTUK CONTENT FINGERPRINT ========== */
        /* Tidak diubah agar logika tetap bekerja */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            font-weight: 600;
            padding: 1rem 1.5rem;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .mode-indicator {
            font-size: 3rem;
            text-align: center;
            margin: 10px 0;
        }
        
        .mode-absensi { color: #28a745; }
        .mode-daftar { color: #ffc107; }
        
        .template-preview {
            background: #f8f9fa;
            border: 1px dashed #dee2e6;
            border-radius: 5px;
            padding: 10px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            max-height: 100px;
            overflow-y: auto;
            word-break: break-all;
        }
        
        .buffer-alert {
            border: 2px solid #28a745;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }
        
        .status-badge {
            font-size: 12px;
            padding: 3px 8px;
        }
        
        /* ========== BADGES ========== */
        .badge {
            padding: 0.5em 1em;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
        }
        
        .badge-primary { background: var(--primary); }
        .badge-success { background: var(--success); }
        .badge-warning { background: var(--warning); }
        .badge-danger { background: var(--danger); }
        .badge-info { background: var(--info); }
        
        /* ========== BUTTONS ========== */
        .btn {
            border-radius: 10px;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(78, 115, 223, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #17a673 100%);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #c82333 100%);
        }
        
        /* ========== ANIMATIONS ========== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body>
    <!-- ========== SIDEBAR - COPY PASTE DARI INDEX.PHP ========== -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-icon">
                <i class="fas fa-fingerprint"></i>
            </div>
            <h3>Absensi<br>Fingerprint</h3>
        </div>
        
        <div class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pegawai.php">
                        <i class="fas fa-users"></i> Data Pegawai
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="fingerprint.php">
                        <i class="fas fa-fingerprint"></i> Fingerprint
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="laporan.php">
                        <i class="fas fa-chart-bar"></i> Laporan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pengaturan.php">
                        <i class="fas fa-cog"></i> Pengaturan
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-footer">
            <div><i class="fas fa-microchip"></i> ESP8266 System</div>
            <div class="mt-2">v1.0.1 | Fingerprint Edition</div>
        </div>
    </div>

    <!-- ========== MAIN CONTENT - LOGIKA LAMA TETAP SAMA ========== -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">
                <i class="fas fa-fingerprint text-primary me-2"></i> Manajemen Fingerprint
            </h1>
            <div>
                <span class="badge bg-light text-dark me-2">
                    <i class="fas fa-calendar me-1"></i> <?php echo date('d/m/Y'); ?>
                </span>
                <button class="btn btn-sm btn-outline-info" onclick="checkApiStatus()">
                    <i class="fas fa-sync"></i> Cek Status
                </button>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Mode Control Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-toggle-on me-2"></i> Kontrol Mode Sistem</h5>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-4 text-center">
                        <div class="mode-indicator <?php echo 'mode-' . $current_mode; ?>">
                            <?php if ($current_mode == 'absensi'): ?>
                                <i class="fas fa-user-clock"></i>
                            <?php else: ?>
                                <i class="fas fa-user-plus"></i>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-<?php echo ($current_mode == 'absensi') ? 'success' : 'warning'; ?>">
                            <?php echo strtoupper($current_mode); ?>
                        </h3>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="alert alert-<?php echo ($current_mode == 'absensi') ? 'success' : 'warning'; ?>">
                            <h6><i class="fas fa-info-circle me-2"></i> Mode Saat Ini:</h6>
                            <p class="mb-0">
                                <?php if ($current_mode == 'absensi'): ?>
                                    <strong>MODE ABSENSI:</strong> Sistem siap untuk scan fingerprint absensi harian.
                                <?php else: ?>
                                    <strong>MODE DAFTAR:</strong> Sistem siap menerima fingerprint baru.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="col-md-4 text-center">
                        <form method="POST" class="d-inline-block">
                            <button type="submit" name="change_mode" 
                                    class="btn btn-lg btn-<?php echo ($current_mode == 'absensi') ? 'warning' : 'success'; ?> px-4 py-3">
                                <i class="fas fa-exchange-alt me-2"></i>
                                <strong>
                                    <?php echo ($current_mode == 'absensi') ? 
                                        'AKTIFKAN MODE DAFTAR' : 
                                        'AKTIFKAN MODE ABSENSI'; ?>
                                </strong>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($current_mode == 'daftar'): ?>
        <!-- Registration Section -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-fingerprint me-2"></i> Pendaftaran Fingerprint</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-7">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i> Cara Pendaftaran:</h6>
                            <ol class="mb-0">
                                <li>Pastikan mode <strong>DAFTAR</strong> aktif</li>
                                <li>Tempelkan jari di sensor fingerprint</li>
                                <li>Tunggu hingga data muncul di panel kanan</li>
                                <li>Pilih pegawai dan konfirmasi jari</li>
                                <li>Klik SIMPAN - Selesai!</li>
                            </ol>
                        </div>
                        
                        <form method="POST" id="registerForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Pilih Pegawai *</label>
                                    <select name="id_pegawai" class="form-control" id="pegawaiSelect" required>
                                        <option value="">-- Pilih Pegawai --</option>
                                        <?php
                                        $pegawai = $conn->query("SELECT id_pegawai, nama FROM pegawai WHERE status='aktif' ORDER BY nama");
                                        if ($pegawai) {
                                            while($row = $pegawai->fetch_assoc()) {
                                                echo "<option value='{$row['id_pegawai']}'>{$row['nama']}</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Konfirmasi Jari *</label>
                                    <select name="finger_id" class="form-control" id="fingerSelect" required>
                                        <?php if ($has_buffer && $buffer_finger_id > 0): ?>
                                        <option value="<?php echo $buffer_finger_id; ?>">
                                            Auto-detect (ID: <?php echo $buffer_finger_id; ?>)
                                        </option>
                                        <?php endif; ?>
                                        <option value="1">Telunjuk Kanan (ID:1)</option>
                                        <option value="2">Telunjuk Kiri (ID:2)</option>
                                        <option value="5">Jempol Kanan (ID:5)</option>
                                        <option value="6">Jempol Kiri (ID:6)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" name="register_finger" 
                                        class="btn btn-primary btn-lg px-4"
                                        id="saveButton" <?php echo !$has_buffer ? 'disabled' : ''; ?>>
                                    <i class="fas fa-save me-2"></i> Simpan Fingerprint
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-lg px-4 ms-2" onclick="checkBuffer()">
                                    <i class="fas fa-sync-alt me-2"></i> Refresh
                                </button>
                                <button type="button" class="btn btn-warning btn-lg px-4 ms-2" onclick="clearBuffer()">
                                    <i class="fas fa-trash me-2"></i> Clear
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="col-md-5">
                        <div class="card <?php echo $has_buffer ? 'buffer-alert' : ''; ?>">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-eye me-2"></i> Status Scanner</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($has_buffer): ?>
                                <div class="alert alert-success">
                                    <h6><i class="fas fa-check-circle me-2"></i> Data Diterima!</h6>
                                    <p class="mb-1">Finger ID: <strong><?php echo $buffer_finger_id; ?></strong></p>
                                    <p class="mb-1">Status: <span class="badge bg-success">SIAP DISIMPAN</span></p>
                                </div>
                                
                                <div class="template-preview">
                                    <?php 
                                    if (isset($settings['finger_buffer'])) {
                                        $preview = substr($settings['finger_buffer'], 0, 100);
                                        echo htmlspecialchars($preview) . (strlen($settings['finger_buffer']) > 100 ? '...' : ''); 
                                    }
                                    ?>
                                </div>
                                
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-success w-100" onclick="autoAssign()">
                                        <i class="fas fa-bolt me-1"></i> Auto-Assign ke Pegawai Terpilih
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-clock me-2"></i> Menunggu Data...</h6>
                                    <p class="mb-0">Belum ada data fingerprint diterima</p>
                                    <p class="mb-0 small text-muted">Tempelkan jari di scanner</p>
                                </div>
                                
                                <div class="text-center py-3">
                                    <i class="fas fa-fingerprint fa-3x text-muted"></i>
                                    <p class="text-muted mt-2">Scanner siap menerima data</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Fingerprint List -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i> Daftar Fingerprint</h5>
                <div>
                    <span class="badge bg-primary me-1">Total: <?php echo $total_fingerprints; ?></span>
                    <span class="badge bg-success me-1">Terassign: <?php echo $assigned_fingerprints; ?></span>
                    <span class="badge bg-warning">Belum: <?php echo $unassigned_fingerprints; ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($total_fingerprints > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pegawai</th>
                                <th>Jari</th>
                                <th>Finger ID</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT f.*, p.nama 
                                    FROM fingerprint f 
                                    LEFT JOIN pegawai p ON f.id_pegawai = p.id_pegawai 
                                    ORDER BY f.created_at DESC";
                            $result = $conn->query($sql);
                            
                            if ($result) {
                                while($row = $result->fetch_assoc()):
                                    $jari_names = [
                                        1 => 'Telunjuk Kanan',
                                        2 => 'Telunjuk Kiri',
                                        5 => 'Jempol Kanan', 
                                        6 => 'Jempol Kiri'
                                    ];
                                    $jari_name = isset($jari_names[$row['finger_id']]) ? 
                                                $jari_names[$row['finger_id']] : 
                                                'Jari ' . $row['finger_id'];
                            ?>
                            <tr>
                                <td><?php echo $row['id_fingerprint']; ?></td>
                                <td>
                                    <?php if (empty($row['id_pegawai']) || $row['id_pegawai'] == 0): ?>
                                        <span class="badge bg-warning">BELUM DIASSIGN</span>
                                        <form method="POST" class="mt-1 d-flex">
                                            <input type="hidden" name="id_fingerprint" value="<?php echo $row['id_fingerprint']; ?>">
                                            <select name="id_pegawai" class="form-control form-control-sm me-2" required style="width: 150px;">
                                                <option value="">-- Pilih --</option>
                                                <?php
                                                $employees = $conn->query("SELECT id_pegawai, nama FROM pegawai WHERE status='aktif' ORDER BY nama");
                                                if ($employees) {
                                                    while($emp = $employees->fetch_assoc()):
                                                ?>
                                                <option value="<?php echo $emp['id_pegawai']; ?>">
                                                    <?php echo htmlspecialchars($emp['nama']); ?>
                                                </option>
                                                <?php endwhile; } ?>
                                            </select>
                                            <button type="submit" name="quick_assign" class="btn btn-success btn-sm">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $jari_name; ?>
                                    </span>
                                </td>
                                <td><code><?php echo $row['finger_id']; ?></code></td>
                                <td>
                                    <span class="badge bg-<?php echo ($row['id_pegawai'] > 0) ? 'success' : 'secondary'; ?>">
                                        <?php echo ($row['id_pegawai'] > 0) ? 'TERDAFTAR' : 'BELUM'; ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <a href="fingerprint.php?delete=<?php echo $row['id_fingerprint']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Hapus fingerprint ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php
                                endwhile;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-fingerprint fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada fingerprint terdaftar</h5>
                    <p class="text-muted">Aktifkan mode pendaftaran untuk menambahkan fingerprint</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- JavaScript - SAMA PERSIS DENGAN SEBELUMNYA -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Enable/disable save button
        <?php if ($has_buffer): ?>
        $('#saveButton').prop('disabled', false);
        <?php endif; ?>
        
        // Auto-check buffer every 3 seconds in daftar mode
        <?php if ($current_mode == 'daftar'): ?>
        setInterval(checkBufferStatus, 3000);
        <?php endif; ?>
        
        function checkBufferStatus() {
            $.get('absensi_api.php', function(response) {
                try {
                    const lines = response.split('\n');
                    let buffer = '', fingerId = '';
                    
                    lines.forEach(line => {
                        if (line.startsWith('BUFFER:')) buffer = line.substring(7);
                        if (line.startsWith('FINGER_ID:')) fingerId = line.substring(10);
                    });
                    
                    if (buffer === 'YES' && fingerId > 0) {
                        if (!window.hasBufferData) {
                            location.reload();
                        }
                    }
                } catch (e) {
                    console.log('Buffer check error:', e);
                }
            }).fail(function() {
                console.log('Failed to check buffer');
            });
        }
        
        function checkBuffer() {
            $.get('absensi_api.php', function(response) {
                try {
                    const lines = response.split('\n');
                    let buffer = '', fingerId = '', mode = '';
                    
                    lines.forEach(line => {
                        if (line.startsWith('BUFFER:')) buffer = line.substring(7);
                        if (line.startsWith('FINGER_ID:')) fingerId = line.substring(10);
                        if (line.startsWith('MODE:')) mode = line.substring(5);
                    });
                    
                    alert(`Status:\nMode: ${mode}\nBuffer: ${buffer}\nFinger ID: ${fingerId}`);
                    
                    if (buffer === 'YES') {
                        location.reload();
                    }
                } catch (e) {
                    alert('Error reading response');
                }
            }).fail(function() {
                alert('Tidak bisa menghubungi server');
            });
        }
        
        function clearBuffer() {
            if (confirm('Hapus data buffer? Fingerprint yang belum disimpan akan hilang.')) {
                $.get('absensi_api.php?clear_buffer=1', function(response) {
                    alert('Buffer cleared');
                    location.reload();
                }).fail(function() {
                    alert('Gagal menghapus buffer');
                });
            }
        }
        
        function checkApiStatus() {
            $.get('absensi_api.php?test=1', function(response) {
                alert('API Status:\n' + response);
            }).fail(function() {
                alert('API tidak merespon');
            });
        }
        
        function autoAssign() {
            const pegawaiId = $('#pegawaiSelect').val();
            const fingerId = $('#fingerSelect').val();
            
            if (!pegawaiId) {
                alert('Pilih pegawai terlebih dahulu!');
                $('#pegawaiSelect').focus();
                return;
            }
            
            $('#registerForm').submit();
        }
        
        // Initialize
        $(document).ready(function() {
            window.hasBufferData = <?php echo $has_buffer ? 'true' : 'false'; ?>;
            
            <?php if ($has_buffer): ?>
            $.get('get_pegawai_count.php', function(count) {
                if (count == 1) {
                    $('#pegawaiSelect option:eq(1)').prop('selected', true);
                }
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
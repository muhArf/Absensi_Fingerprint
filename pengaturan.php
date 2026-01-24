<?php
require_once 'includes/db_config.php';

$page_title = "Pengaturan Sistem";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$message = '';
$message_type = '';
$settings = [];
$total_pegawai = 0;
$total_fingerprints = 0;
$total_absensi = 0;
$database_size = 0;

try {
    // Get current settings with fallback
    $settings_result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
    
    if ($settings_result && $settings_result->num_rows > 0) {
        $settings = $settings_result->fetch_assoc();
    } else {
        // Create default settings if not exist
        $conn->query("INSERT INTO pengaturan (id, mode_scan) VALUES (1, 'absensi')");
        $settings_result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
        $settings = $settings_result->fetch_assoc();
    }
    
    // Set default values if empty
    $defaults = [
        'mode_scan' => 'absensi',
        'jam_masuk_mulai' => '07:00:00',
        'jam_masuk_akhir' => '09:00:00',
        'jam_pulang_mulai' => '16:00:00',
        'jam_pulang_akhir' => '18:00:00',
        'toleransi_terlambat' => 30,
        'toleransi_pulang_cepat' => 30,
        'finger_buffer' => '',
        'finger_id_buffer' => 0,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    foreach ($defaults as $key => $default) {
        if (!isset($settings[$key]) || empty($settings[$key])) {
            $settings[$key] = $default;
        }
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['save_settings'])) {
            // Save time settings
            $jam_masuk_mulai = $_POST['jam_masuk_mulai'] . ':00';
            $jam_masuk_akhir = $_POST['jam_masuk_akhir'] . ':00';
            $jam_pulang_mulai = $_POST['jam_pulang_mulai'] . ':00';
            $jam_pulang_akhir = $_POST['jam_pulang_akhir'] . ':00';
            $toleransi_terlambat = intval($_POST['toleransi_terlambat']);
            $toleransi_pulang_cepat = intval($_POST['toleransi_pulang_cepat']);
            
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
                $message = "Pengaturan jam kerja berhasil disimpan!";
                $message_type = "success";
                
                // Refresh settings
                $settings_result = $conn->query("SELECT * FROM pengaturan WHERE id=1");
                $settings = $settings_result->fetch_assoc();
            } else {
                $message = "Error: " . $conn->error;
                $message_type = "danger";
            }
        }
        
        if (isset($_POST['reset_buffer'])) {
            // Reset fingerprint buffer
            $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0, updated_at = NOW() WHERE id=1");
            $message = "Buffer fingerprint berhasil direset!";
            $message_type = "info";
            
            // Refresh settings
            $settings['finger_buffer'] = '';
            $settings['finger_id_buffer'] = 0;
        }
        
        if (isset($_POST['clear_all_fingerprints'])) {
            // Clear all fingerprints (with confirmation)
            $confirm_clear = isset($_POST['confirm_clear']) ? $_POST['confirm_clear'] : '';
            
            if ($confirm_clear == 'YA') {
                $conn->query("DELETE FROM fingerprint");
                $message = "Semua data fingerprint berhasil dihapus!";
                $message_type = "warning";
            } else {
                $message = "Konfirmasi gagal! Ketik 'YA' untuk menghapus.";
                $message_type = "danger";
            }
        }
        
        if (isset($_POST['change_mode'])) {
            $new_mode = ($settings['mode_scan'] == 'absensi') ? 'daftar' : 'absensi';
            $conn->query("UPDATE pengaturan SET mode_scan = '$new_mode', updated_at = NOW() WHERE id=1");
            
            $message = "Mode berhasil diubah menjadi " . strtoupper($new_mode) . "!";
            $message_type = "success";
            
            // Refresh settings
            $settings['mode_scan'] = $new_mode;
        }
    }
    
    // Get system statistics
    $total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
    $total_fingerprints = $conn->query("SELECT COUNT(*) as total FROM fingerprint")->fetch_assoc()['total'];
    $total_absensi = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];
    
    // Get database size
    $size_result = $conn->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb 
                                FROM information_schema.tables 
                                WHERE table_schema = DATABASE()");
    if ($size_result) {
        $database_size = $size_result->fetch_assoc()['size_mb'] ?? 0;
    }
    
} catch (Exception $e) {
    $message = "System error: " . $e->getMessage();
    $message_type = "danger";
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
        
        /* ========== SIDEBAR ========== */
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
        
        /* ========== MAIN CONTENT ========== */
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
        
        /* ========== TOP BAR ========== */
        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            color: var(--dark);
            font-weight: 700;
            margin: 0;
            font-size: 1.8rem;
        }
        
        .page-title p {
            color: var(--secondary);
            margin: 5px 0 0 0;
            font-size: 0.9rem;
        }
        
        .time-info {
            text-align: right;
        }
        
        .current-time {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            font-family: 'Courier New', monospace;
        }
        
        .current-date {
            color: var(--secondary);
            font-size: 0.9rem;
        }
        
        /* ========== CARDS ========== */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #eef1f6;
            padding: 1.5rem;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .card-header h5 {
            margin: 0;
            color: var(--dark);
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        .card-header h5 i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        /* ========== STATS CARDS ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.primary::before { background: var(--primary); }
        .stat-card.success::before { background: var(--success); }
        .stat-card.warning::before { background: var(--warning); }
        .stat-card.info::before { background: var(--info); }
        .stat-card.danger::before { background: var(--danger); }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 1.8rem;
            color: white;
        }
        
        .stat-card.primary .stat-icon { background: var(--primary); }
        .stat-card.success .stat-icon { background: var(--success); }
        .stat-card.warning .stat-icon { background: var(--warning); }
        .stat-card.info .stat-icon { background: var(--info); }
        .stat-card.danger .stat-icon { background: var(--danger); }
        
        .stat-content h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .stat-content p {
            color: var(--secondary);
            margin: 0;
            font-size: 0.9rem;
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
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning) 0%, #e4b51c 100%);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info) 0%, #258c9e 100%);
        }
        
        /* ========== DANGER ZONE ========== */
        .danger-zone {
            border: 2px solid var(--danger);
            background: #fff5f5;
        }
        
        .danger-zone .card-header {
            background: var(--danger);
            color: white;
        }
        
        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            .time-info {
                text-align: center;
            }
        }
        
        /* ========== ANIMATIONS ========== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        /* ========== UTILITIES ========== */
        .text-primary { color: var(--primary) !important; }
        .text-success { color: var(--success) !important; }
        .text-warning { color: var(--warning) !important; }
        .text-danger { color: var(--danger) !important; }
        .text-info { color: var(--info) !important; }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
        }
        
        .shadow-sm { box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important; }
        .shadow { box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important; }
        .shadow-lg { box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175) !important; }
        
        /* ========== FORM CONTROLS ========== */
        .time-input-group {
            max-width: 200px;
        }
        
        .mode-indicator {
            padding: 20px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            display: inline-block;
        }
        
        .system-info-card {
            border-left: 4px solid;
            transition: all 0.3s;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .system-info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-icon" style="
                background-image: url('assets/logo.png');
                background-size: contain;
                background-repeat: no-repeat;
                background-position: center;
                width: 60px;
                height: 60px;
                margin: 0 auto 10px auto;">
                <!-- Kosongkan konten div ini -->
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
                    <a class="nav-link" href="fingerprint.php">
                        <i class="fas fa-fingerprint"></i> Fingerprint
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="laporan.php">
                        <i class="fas fa-chart-bar"></i> Laporan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="pengaturan.php">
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

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar fade-in">
            <div class="page-title">
                <h1>Pengaturan Sistem</h1>
                <p>Konfigurasi dan pengaturan sistem absensi fingerprint</p>
            </div>
            <div class="time-info">
                <div class="current-date">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo date('l, d F Y'); ?>
                </div>
                <div class="current-time" id="currentTime"><?php echo date('H:i:s'); ?></div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show fade-in" role="alert">
            <div class="d-flex align-items-center">
                <?php 
                $icon = '';
                if ($message_type == 'success') $icon = 'check-circle';
                elseif ($message_type == 'danger') $icon = 'exclamation-triangle';
                elseif ($message_type == 'warning') $icon = 'exclamation-circle';
                elseif ($message_type == 'info') $icon = 'info-circle';
                ?>
                <i class="fas fa-<?php echo $icon; ?> me-2"></i>
                <div><?php echo $message; ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- System Statistics -->
        <div class="stats-grid fade-in">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-database"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($database_size, 2); ?></h3>
                    <p>Database Size (MB)</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_pegawai; ?></h3>
                    <p>Pegawai Aktif</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-fingerprint"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_fingerprints; ?></h3>
                    <p>Fingerprint Terdaftar</p>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_absensi; ?></h3>
                    <p>Absensi Hari Ini</p>
                </div>
            </div>
        </div>

        <!-- Mode Control -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-toggle-on"></i> Kontrol Mode Sistem</h5>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-4 text-center">
                        <div class="mode-indicator">
                            <?php if ($settings['mode_scan'] == 'absensi'): ?>
                                <i class="fas fa-user-clock fa-3x text-success"></i>
                            <?php else: ?>
                                <i class="fas fa-user-plus fa-3x text-warning"></i>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-<?php echo ($settings['mode_scan'] == 'absensi') ? 'success' : 'warning'; ?> mt-2">
                            <?php echo strtoupper($settings['mode_scan']); ?>
                        </h3>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="alert alert-<?php echo ($settings['mode_scan'] == 'absensi') ? 'success' : 'warning'; ?>">
                            <h6><i class="fas fa-info-circle me-2"></i> Mode Saat Ini:</h6>
                            <p class="mb-0">
                                <?php if ($settings['mode_scan'] == 'absensi'): ?>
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
                                    class="btn btn-lg btn-<?php echo ($settings['mode_scan'] == 'absensi') ? 'warning' : 'success'; ?> px-4 py-3">
                                <i class="fas fa-exchange-alt me-2"></i>
                                <strong>
                                    <?php echo ($settings['mode_scan'] == 'absensi') ? 
                                        'AKTIFKAN MODE DAFTAR' : 
                                        'AKTIFKAN MODE ABSENSI'; ?>
                                </strong>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jam Kerja Settings -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Pengaturan Jam Kerja</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-sign-in-alt me-2"></i> Jam Masuk</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Mulai (Batas Awal)</label>
                                    <input type="time" name="jam_masuk_mulai" 
                                           class="form-control time-input-group" 
                                           value="<?php echo substr($settings['jam_masuk_mulai'], 0, 5); ?>"
                                           required>
                                    <div class="form-text">Jam mulai diperbolehkan absen</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Akhir (Batas Akhir)</label>
                                    <input type="time" name="jam_masuk_akhir" 
                                           class="form-control time-input-group" 
                                           value="<?php echo substr($settings['jam_masuk_akhir'], 0, 5); ?>"
                                           required>
                                    <div class="form-text">Jam akhir diperbolehkan absen</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-sign-out-alt me-2"></i> Jam Pulang</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Mulai (Batas Awal)</label>
                                    <input type="time" name="jam_pulang_mulai" 
                                           class="form-control time-input-group" 
                                           value="<?php echo substr($settings['jam_pulang_mulai'], 0, 5); ?>"
                                           required>
                                    <div class="form-text">Jam mulai diperbolehkan pulang</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Akhir (Batas Akhir)</label>
                                    <input type="time" name="jam_pulang_akhir" 
                                           class="form-control time-input-group" 
                                           value="<?php echo substr($settings['jam_pulang_akhir'], 0, 5); ?>"
                                           required>
                                    <div class="form-text">Jam akhir diperbolehkan pulang</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-hourglass-half me-2"></i> Toleransi</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Toleransi Keterlambatan (menit)</label>
                                    <input type="number" name="toleransi_terlambat" 
                                           class="form-control" 
                                           value="<?php echo $settings['toleransi_terlambat']; ?>"
                                           min="0" max="120" required>
                                    <div class="form-text">Setelah jam masuk akhir</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Toleransi Pulang Cepat (menit)</label>
                                    <input type="number" name="toleransi_pulang_cepat" 
                                           class="form-control" 
                                           value="<?php echo $settings['toleransi_pulang_cepat']; ?>"
                                           min="0" max="120" required>
                                    <div class="form-text">Sebelum jam pulang mulai</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-info-circle me-2"></i> Informasi</h6>
                            <div class="alert alert-info">
                                <h6><i class="fas fa-lightbulb me-2"></i> Cara Kerja Sistem:</h6>
                                <ul class="mb-0">
                                    <li><strong>Jam Masuk:</strong> <?php echo substr($settings['jam_masuk_mulai'], 0, 5); ?> - <?php echo substr($settings['jam_masuk_akhir'], 0, 5); ?></li>
                                    <li><strong>Jam Pulang:</strong> <?php echo substr($settings['jam_pulang_mulai'], 0, 5); ?> - <?php echo substr($settings['jam_pulang_akhir'], 0, 5); ?></li>
                                    <li><strong>Toleransi Terlambat:</strong> <?php echo $settings['toleransi_terlambat']; ?> menit</li>
                                    <li><strong>Toleransi Pulang Cepat:</strong> <?php echo $settings['toleransi_pulang_cepat']; ?> menit</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="submit" name="save_settings" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-2"></i> Simpan Pengaturan
                                    </button>
                                    <button type="submit" name="reset_buffer" class="btn btn-outline-warning px-4 ms-2">
                                        <i class="fas fa-redo me-2"></i> Reset Buffer
                                    </button>
                                </div>
                                <div class="text-muted small">
                                    Terakhir update: <?php echo date('d/m/Y H:i', strtotime($settings['updated_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="card danger-zone fade-in">
            <div class="card-header">
                <h5><i class="fas fa-exclamation-triangle"></i> Zona Berbahaya</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-danger">
                    <h6><i class="fas fa-radiation me-2"></i> PERINGATAN!</h6>
                    <p class="mb-2">Tindakan berikut akan menghapus data secara permanen dan tidak dapat dikembalikan.</p>
                </div>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Hapus Semua Data Fingerprint</label>
                        <p class="text-muted small">Aksi ini akan menghapus semua data fingerprint dari database.</p>
                        
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" class="form-control" name="confirm_clear" 
                                   placeholder="Ketik 'YA' untuk konfirmasi" required>
                            <button type="submit" name="clear_all_fingerprints" 
                                    class="btn btn-danger"
                                    onclick="return confirm('Yakin hapus SEMUA data fingerprint?')">
                                <i class="fas fa-trash me-2"></i> Hapus
                            </button>
                        </div>
                        <div class="form-text">Ketik huruf kapital YA untuk menghapus</div>
                    </div>
                </form>
            </div>
        </div>

        <!-- System Tools -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-tools"></i> Alat Sistem</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="absensi_api.php
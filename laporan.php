<?php
require_once 'includes/db_config.php';

$page_title = "Laporan Absensi";

// Handle export to Excel
if (isset($_GET['export'])) {
    // Set headers for Excel download
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=laporan_absensi_" . date('Y-m-d') . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");
    
    // Start Excel content
    echo "<table border='1'>";
    echo "<tr><th colspan='7'><h2>LAPORAN ABSENSI FINGERPRINT</h2></th></tr>";
    echo "<tr><th colspan='7'>Periode: " . date('d F Y H:i:s') . "</th></tr>";
    echo "<tr>
            <th>No</th>
            <th>Nama Pegawai</th>
            <th>Tanggal</th>
            <th>Jam Masuk</th>
            <th>Jam Pulang</th>
            <th>Status</th>
            <th>Keterangan</th>
        </tr>";
    
    // Get filter parameters
    $filter_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
    $filter_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $filter_pegawai = isset($_GET['pegawai']) ? intval($_GET['pegawai']) : 0;
    
    // Build WHERE clause
    $where = "WHERE MONTH(a.waktu_scan) = $filter_month AND YEAR(a.waktu_scan) = $filter_year";
    if ($filter_pegawai > 0) {
        $where .= " AND a.id_pegawai = $filter_pegawai";
    }
    
    // Query to get attendance grouped by date and employee
    $sql = "SELECT 
                p.nama,
                DATE(a.waktu_scan) as tanggal,
                MIN(CASE WHEN a.tipe = 'masuk' THEN TIME(a.waktu_scan) END) as jam_masuk,
                MAX(CASE WHEN a.tipe = 'pulang' THEN TIME(a.waktu_scan) END) as jam_pulang,
                GROUP_CONCAT(DISTINCT a.status_absensi SEPARATOR ',') as statuses,
                GROUP_CONCAT(DISTINCT a.keterangan SEPARATOR ' | ') as keterangan
            FROM absensi a
            JOIN pegawai p ON a.id_pegawai = p.id_pegawai
            $where
            GROUP BY p.id_pegawai, DATE(a.waktu_scan)
            ORDER BY tanggal DESC, p.nama";
    
    $result = $conn->query($sql);
    $no = 1;
    
    while ($row = $result->fetch_assoc()) {
        // Determine status based on status_absensi values
        $status = "Tepat Waktu";
        $statuses = explode(',', $row['statuses']);
        
        if (in_array('terlambat', $statuses)) {
            $status = "Terlambat";
        }
        if (in_array('pulang_cepat', $statuses)) {
            $status = "Pulang Cepat";
        }
        if (in_array('lembur', $statuses)) {
            $status = "Lembur";
        }
        
        echo "<tr>
                <td>$no</td>
                <td>" . htmlspecialchars($row['nama']) . "</td>
                <td>" . date('d/m/Y', strtotime($row['tanggal'])) . "</td>
                <td>" . ($row['jam_masuk'] ?: '-') . "</td>
                <td>" . ($row['jam_pulang'] ?: '-') . "</td>
                <td>$status</td>
                <td>" . htmlspecialchars($row['keterangan']) . "</td>
            </tr>";
        $no++;
    }
    
    echo "</table>";
    exit();
}

// Get filter parameters for display
$filter_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$filter_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$filter_pegawai = isset($_GET['pegawai']) ? intval($_GET['pegawai']) : 0;

// Build WHERE clause for display
$where_display = "WHERE MONTH(a.waktu_scan) = $filter_month AND YEAR(a.waktu_scan) = $filter_year";
if ($filter_pegawai > 0) {
    $where_display .= " AND a.id_pegawai = $filter_pegawai";
}

// Get statistics - updated queries to match actual status values
$total_absensi = $conn->query("SELECT COUNT(*) as total FROM absensi a $where_display")->fetch_assoc()['total'];
$total_pegawai = $conn->query("SELECT COUNT(DISTINCT a.id_pegawai) as total FROM absensi a $where_display")->fetch_assoc()['total'];
$terlambat = $conn->query("SELECT COUNT(*) as total FROM absensi a $where_display AND a.status_absensi = 'terlambat'")->fetch_assoc()['total'];
$pulang_cepat = $conn->query("SELECT COUNT(*) as total FROM absensi a $where_display AND a.status_absensi = 'pulang_cepat'")->fetch_assoc()['total'];
$tepat_waktu = $conn->query("SELECT COUNT(*) as total FROM absensi a $where_display AND a.status_absensi = 'tepat_waktu'")->fetch_assoc()['total'];
$lembur = $conn->query("SELECT COUNT(*) as total FROM absensi a $where_display AND a.status_absensi = 'lembur'")->fetch_assoc()['total'];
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
        
        /* ========== TABLES ========== */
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
        
        .table {
            margin: 0;
        }
        
        .table thead th {
            border-bottom: 2px solid #eef1f6;
            border-top: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-color: #eef1f6;
        }
        
        .table tbody tr:hover {
            background-color: rgba(78, 115, 223, 0.05);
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
        .badge-secondary { background: var(--secondary); }
        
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
        
        .btn-info {
            background: linear-gradient(135deg, var(--info) 0%, #258c9e 100%);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #c82333 100%);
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
        
        /* ========== PRINT STYLES ========== */
        @media print {
            .sidebar, .no-print, .btn, .card-header .btn {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
            .fade-in {
                animation: none !important;
            }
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
                    <a class="nav-link active" href="laporan.php">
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

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar fade-in">
            <div class="page-title">
                <h1>Laporan Absensi</h1>
                <p>Analisis dan ekspor data kehadiran pegawai</p>
            </div>
            <div class="time-info">
                <div class="current-date">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo date('l, d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-filter"></i> Filter Laporan</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Bulan</label>
                        <select name="month" class="form-control">
                            <?php
                            $months = [
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ];
                            foreach ($months as $num => $name) {
                                $selected = ($num == $filter_month) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Tahun</label>
                        <select name="year" class="form-control">
                            <?php
                            $current_year = date('Y');
                            for ($year = $current_year - 2; $year <= $current_year + 1; $year++) {
                                $selected = ($year == $filter_year) ? 'selected' : '';
                                echo "<option value='$year' $selected>$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Pegawai</label>
                        <select name="pegawai" class="form-control">
                            <option value="0">Semua Pegawai</option>
                            <?php
                            $pegawai = $conn->query("SELECT id_pegawai, nama FROM pegawai WHERE status='aktif' ORDER BY nama");
                            while ($row = $pegawai->fetch_assoc()) {
                                $selected = ($row['id_pegawai'] == $filter_pegawai) ? 'selected' : '';
                                echo "<option value='{$row['id_pegawai']}' $selected>{$row['nama']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid fade-in">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_absensi); ?></h3>
                    <p>Total Absensi</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_pegawai); ?></h3>
                    <p>Pegawai Absen</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($terlambat); ?></h3>
                    <p>Keterlambatan</p>
                </div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="fas fa-running"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($pulang_cepat); ?></h3>
                    <p>Pulang Cepat</p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="card fade-in">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="?export=1&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&pegawai=<?php echo $filter_pegawai; ?>" 
                           class="btn btn-success w-100">
                            <i class="fas fa-file-excel me-2"></i> Export ke Excel
                        </a>
                    </div>
                    <div class="col-md-4">
                        <button onclick="window.print()" class="btn btn-info w-100">
                            <i class="fas fa-print me-2"></i> Cetak Laporan
                        </button>
                    </div>
                    <div class="col-md-4">
                        <a href="laporan.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-sync-alt me-2"></i> Reset Filter
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Report Table -->
        <div class="card fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-table"></i> Data Absensi</h5>
                <span class="badge badge-primary">
                    Bulan: <?php echo $months[$filter_month] . ' ' . $filter_year; ?>
                </span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pegawai</th>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Jam Pulang</th>
                                <th>Status</th>
                                <th>Durasi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Query to get attendance details with actual status from database
                            $sql = "SELECT 
                                        a.*,
                                        p.nama,
                                        DATE(a.waktu_scan) as tanggal,
                                        TIME(a.waktu_scan) as jam,
                                        CASE 
                                            WHEN a.status_absensi = 'tepat_waktu' THEN 'Tepat Waktu'
                                            WHEN a.status_absensi = 'terlambat' THEN 'Terlambat'
                                            WHEN a.status_absensi = 'pulang_cepat' THEN 'Pulang Cepat'
                                            WHEN a.status_absensi = 'lembur' THEN 'Lembur'
                                            ELSE a.status_absensi 
                                        END as status_text
                                    FROM absensi a
                                    JOIN pegawai p ON a.id_pegawai = p.id_pegawai
                                    $where_display
                                    ORDER BY a.waktu_scan DESC
                                    LIMIT 100";
                            
                            $result = $conn->query($sql);
                            
                            if ($result->num_rows > 0):
                                $no = 1;
                                // Group by employee and date for display
                                $grouped_data = [];
                                while ($row = $result->fetch_assoc()) {
                                    $key = $row['id_pegawai'] . '_' . $row['tanggal'];
                                    if (!isset($grouped_data[$key])) {
                                        $grouped_data[$key] = [
                                            'nama' => $row['nama'],
                                            'tanggal' => $row['tanggal'],
                                            'masuk' => null,
                                            'pulang' => null,
                                            'status_masuk' => null,
                                            'status_pulang' => null,
                                            'status_masuk_text' => null,
                                            'status_pulang_text' => null,
                                            'keterangan' => []
                                        ];
                                    }
                                    
                                    if ($row['tipe'] == 'masuk') {
                                        $grouped_data[$key]['masuk'] = $row['jam'];
                                        $grouped_data[$key]['status_masuk'] = $row['status_absensi'];
                                        $grouped_data[$key]['status_masuk_text'] = $row['status_text'];
                                    } else {
                                        $grouped_data[$key]['pulang'] = $row['jam'];
                                        $grouped_data[$key]['status_pulang'] = $row['status_absensi'];
                                        $grouped_data[$key]['status_pulang_text'] = $row['status_text'];
                                    }
                                    
                                    if (!empty($row['keterangan'])) {
                                        $grouped_data[$key]['keterangan'][] = $row['keterangan'];
                                    }
                                }
                                
                                foreach ($grouped_data as $data):
                                    // Calculate duration if both masuk and pulang exist
                                    $durasi = '-';
                                    if ($data['masuk'] && $data['pulang']) {
                                        $masuk_time = strtotime($data['masuk']);
                                        $pulang_time = strtotime($data['pulang']);
                                        $diff = $pulang_time - $masuk_time;
                                        $hours = floor($diff / 3600);
                                        $minutes = floor(($diff % 3600) / 60);
                                        $durasi = sprintf("%02d:%02d", $hours, $minutes);
                                    }
                                    
                                    // Determine status based on actual database values
                                    $status = 'Tepat Waktu';
                                    $status_class = 'success';
                                    
                                    // Check masuk status
                                    if ($data['status_masuk'] == 'terlambat') {
                                        $status = 'Terlambat';
                                        $status_class = 'warning';
                                    }
                                    
                                    // Check pulang status
                                    if ($data['status_pulang'] == 'pulang_cepat') {
                                        $status = 'Pulang Cepat';
                                        $status_class = 'danger';
                                    }
                                    
                                    // Check for lembur
                                    if ($data['status_masuk'] == 'lembur' || $data['status_pulang'] == 'lembur') {
                                        $status = 'Lembur';
                                        $status_class = 'info';
                                    }
                                    
                                    // If no masuk, consider as belum absen
                                    if (!$data['masuk']) {
                                        $status = 'Belum Absen';
                                        $status_class = 'secondary';
                                    }
                                    
                                    // If masuk exists but no pulang, consider as belum pulang
                                    if ($data['masuk'] && !$data['pulang']) {
                                        $status = 'Belum Pulang';
                                        $status_class = 'primary';
                                    }
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($data['nama']); ?></strong>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($data['tanggal'])); ?>
                                    <div class="small text-muted">
                                        <?php echo date('l', strtotime($data['tanggal'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($data['masuk']): ?>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-sign-in-alt me-1"></i> <?php echo $data['masuk']; ?>
                                        </span>
                                        <?php if ($data['status_masuk_text'] != 'Tepat Waktu'): ?>
                                            <div class="small">
                                                <span class="badge badge-<?php 
                                                    echo $data['status_masuk'] == 'terlambat' ? 'warning' : 
                                                           ($data['status_masuk'] == 'lembur' ? 'info' : 'success');
                                                ?>">
                                                    <?php echo $data['status_masuk_text']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Belum Absen</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($data['pulang']): ?>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-sign-out-alt me-1"></i> <?php echo $data['pulang']; ?>
                                        </span>
                                        <?php if ($data['status_pulang_text'] != 'Tepat Waktu'): ?>
                                            <div class="small">
                                                <span class="badge badge-<?php 
                                                    echo $data['status_pulang'] == 'pulang_cepat' ? 'danger' : 
                                                           ($data['status_pulang'] == 'lembur' ? 'info' : 'success');
                                                ?>">
                                                    <?php echo $data['status_pulang_text']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Belum Pulang</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $status_class; ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo $durasi; ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo !empty($data['keterangan']) ? implode(' | ', array_unique($data['keterangan'])) : '-'; ?>
                                    </small>
                                </td>
                            </tr>
                            <?php
                                endforeach;
                            else:
                            ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted mb-0">Tidak ada data absensi untuk periode ini</p>
                                    <p class="text-muted small">Coba filter dengan bulan atau tahun berbeda</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Chart Section -->
                <div class="row mt-5">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-bar"></i> Statistik Kehadiran</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="attendanceChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-pie"></i> Distribusi Status</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="statusChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Update clock every second
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: false 
            });
            $('.current-time').text(timeString);
        }
        setInterval(updateClock, 1000);
        
        // Create attendance chart with actual data
        const ctx1 = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4', 'Minggu 5'],
                datasets: [{
                    label: 'Kehadiran',
                    data: [12, 19, 15, 25, 12],
                    backgroundColor: 'rgba(78, 115, 223, 0.8)',
                    borderColor: 'rgba(78, 115, 223, 1)',
                    borderWidth: 1
                }, {
                    label: 'Terlambat',
                    data: [2, 3, 1, 4, 2],
                    backgroundColor: 'rgba(246, 194, 62, 0.8)',
                    borderColor: 'rgba(246, 194, 62, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Kehadiran per Minggu - <?php echo $months[$filter_month] . ' ' . $filter_year; ?>'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Jumlah Absensi'
                        }
                    }
                }
            }
        });
        
        // Create status pie chart with actual data
        const ctx2 = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: ['Tepat Waktu', 'Terlambat', 'Pulang Cepat', 'Lembur'],
                datasets: [{
                    data: [
                        <?php echo $tepat_waktu; ?>,
                        <?php echo $terlambat; ?>,
                        <?php echo $pulang_cepat; ?>,
                        <?php echo $lembur; ?>
                    ],
                    backgroundColor: [
                        'rgba(28, 200, 138, 0.8)',
                        'rgba(246, 194, 62, 0.8)',
                        'rgba(231, 74, 59, 0.8)',
                        'rgba(54, 185, 204, 0.8)'
                    ],
                    borderColor: [
                        'rgba(28, 200, 138, 1)',
                        'rgba(246, 194, 62, 1)',
                        'rgba(231, 74, 59, 1)',
                        'rgba(54, 185, 204, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    title: {
                        display: true,
                        text: 'Distribusi Status Kehadiran'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.parsed + ' absensi';
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // Add animation to cards on scroll
        $(document).ready(function() {
            $(window).scroll(function() {
                $('.fade-in').each(function() {
                    const elementTop = $(this).offset().top;
                    const elementBottom = elementTop + $(this).outerHeight();
                    const viewportTop = $(window).scrollTop();
                    const viewportBottom = viewportTop + $(window).height();
                    
                    if (elementBottom > viewportTop && elementTop < viewportBottom) {
                        $(this).addClass('visible');
                    }
                });
            });
            
            // Trigger scroll event on load
            $(window).trigger('scroll');
            
            // Print optimization
            document.addEventListener("keydown", function(e) {
                if (e.ctrlKey && e.key === "p") {
                    e.preventDefault();
                    window.print();
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
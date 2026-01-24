<?php
require_once 'includes/db_config.php';

// Fungsi untuk menghitung status absensi berdasarkan pengaturan
function calculateAttendanceStatus($waktu_scan, $tipe, $conn) {
    // Ambil pengaturan waktu dari database
    $settings = $conn->query("SELECT * FROM pengaturan WHERE id=1")->fetch_assoc();
    
    if (!$settings) {
        return 'tepat_waktu';
    }
    
    // Ekstrak jam dari waktu scan
    $scan_time = date('H:i:s', strtotime($waktu_scan));
    $scan_hour = date('H', strtotime($waktu_scan));
    $scan_minute = date('i', strtotime($waktu_scan));
    
    // Konversi semua waktu ke menit untuk perbandingan
    $scan_in_minutes = ($scan_hour * 60) + $scan_minute;
    
    if ($tipe == 'masuk') {
        $start_time = $settings['jam_masuk_mulai'];
        $end_time = $settings['jam_masuk_akhir'];
        $toleransi = $settings['toleransi_terlambat'];
        
        // Konversi waktu mulai dan akhir ke menit
        $start_in_minutes = (date('H', strtotime($start_time)) * 60) + date('i', strtotime($start_time));
        $end_in_minutes = (date('H', strtotime($end_time)) * 60) + date('i', strtotime($end_time));
        
        // Cek status
        if ($scan_in_minutes < $start_in_minutes) {
            return 'tepat_waktu';
        } elseif ($scan_in_minutes <= ($start_in_minutes + $toleransi)) {
            return 'terlambat';
        } else {
            return 'terlambat';
        }
        
    } elseif ($tipe == 'pulang') {
        $start_time = $settings['jam_pulang_mulai'];
        $end_time = $settings['jam_pulang_akhir'];
        $toleransi = $settings['toleransi_pulang_cepat'];
        
        // Konversi waktu mulai dan akhir ke menit
        $start_in_minutes = (date('H', strtotime($start_time)) * 60) + date('i', strtotime($start_time));
        $end_in_minutes = (date('H', strtotime($end_time)) * 60) + date('i', strtotime($end_time));
        
        // Cek status
        if ($scan_in_minutes < $start_in_minutes) {
            return 'pulang_cepat';
        } elseif ($scan_in_minutes <= ($end_in_minutes + $toleransi)) {
            return 'tepat_waktu';
        } else {
            return 'lembur';
        }
    }
    
    return 'tepat_waktu';
}

function getAttendanceDescription($status) {
    $descriptions = [
        'tepat_waktu' => 'Tepat Waktu',
        'terlambat' => 'Terlambat',
        'pulang_cepat' => 'Pulang Cepat',
        'lembur' => 'Lembur'
    ];
    
    return isset($descriptions[$status]) ? $descriptions[$status] : $status;
}

function getAttendanceBadgeClass($status) {
    $classes = [
        'tepat_waktu' => 'success',
        'terlambat' => 'warning',
        'pulang_cepat' => 'danger',
        'lembur' => 'info'
    ];
    
    return isset($classes[$status]) ? $classes[$status] : 'secondary';
}

$page_title = "Dashboard Absensi Fingerprint";

// Get statistics
$total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status='aktif'")->fetch_assoc()['total'];
$hadir_hari_ini = $conn->query("SELECT COUNT(DISTINCT id_pegawai) as total FROM absensi WHERE DATE(waktu_scan) = CURDATE() AND tipe='masuk'")->fetch_assoc()['total'];
$total_fingerprint = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE status='aktif'")->fetch_assoc()['total'];
$absensi_hari_ini = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(waktu_scan) = CURDATE()")->fetch_assoc()['total'];
$mode_sistem = $conn->query("SELECT mode_scan FROM pengaturan WHERE id=1")->fetch_assoc()['mode_scan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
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
        
        /* HILANGKAN HOVER PADA CARD STATISTIK */
        .stat-card.no-hover:hover {
            transform: none;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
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
        
        /* ========== SLIDER STYLES ========== */
        .absensi-slider-container {
            position: relative;
            overflow: hidden;
        }
        
        .absensi-slider {
            display: flex;
            transition: transform 0.5s ease;
        }
        
        .absensi-slide {
            min-width: 100%;
            padding: 0;
        }
        
        .slider-controls {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 20px;
            gap: 10px;
        }
        
        .slider-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .slider-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }
        
        .slider-btn:disabled {
            background: var(--secondary);
            cursor: not-allowed;
            opacity: 0.5;
        }
        
        .slide-indicator {
            font-size: 0.9rem;
            color: var(--dark);
            font-weight: 500;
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
        
        /* ========== NOTIFICATION ========== */
        .custom-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideInRight 0.3s ease-out;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .custom-notification .alert {
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            border-radius: 10px;
            border: none;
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
                    <a class="nav-link active" href="index.php">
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
                <h1>Dashboard Absensi</h1>
                <p>Monitor kehadiran pegawai secara real-time</p>
            </div>
            <div class="time-info">
                <div class="current-time" id="currentTime"><?php echo date('H:i:s'); ?></div>
                <div class="current-date"><?php echo date('l, d F Y'); ?></div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid fade-in">
            <!-- TAMBAHKAN CLASS "no-hover" PADA KEEMPAT CARD INI -->
            <div class="stat-card primary no-hover">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_pegawai; ?></h3>
                    <p>Total Pegawai Aktif</p>
                </div>
            </div>
            
            <div class="stat-card success no-hover">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $hadir_hari_ini; ?></h3>
                    <p>Hadir Hari Ini</p>
                </div>
            </div>
            
            <div class="stat-card warning no-hover">
                <div class="stat-icon">
                    <i class="fas fa-fingerprint"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_fingerprint; ?></h3>
                    <p>Fingerprint Terdaftar</p>
                </div>
            </div>
            
            <div class="stat-card info no-hover">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $absensi_hari_ini; ?></h3>
                    <p>Total Absensi Hari Ini</p>
                </div>
            </div>
        </div>

        <!-- Recent Attendance Slider -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> Absensi Terbaru</h5>
            </div>
            <div class="card-body">
                <?php
                // Ambil semua absensi hari ini
                $sql = "SELECT a.*, p.nama FROM absensi a 
                        JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                        WHERE DATE(a.waktu_scan) = CURDATE()
                        ORDER BY a.waktu_scan DESC";
                $result = $conn->query($sql);
                
                if ($result->num_rows > 0) {
                    $absensi_data = array();
                    $no = 1;
                    
                    // Simpan semua data ke array
                    while($row = $result->fetch_assoc()) {
                        // Hitung status berdasarkan jadwal
                        $row['calculated_status'] = calculateAttendanceStatus($row['waktu_scan'], $row['tipe'], $conn);
                        $absensi_data[] = $row;
                    }
                    
                    // Bagi data menjadi kelompok 5 per slide
                    $slides = array_chunk($absensi_data, 5);
                    $total_slides = count($slides);
                    
                    if ($total_slides > 0) {
                        ?>
                        <div class="absensi-slider-container">
                            <div class="absensi-slider" id="absensiSlider">
                                <?php foreach($slides as $slide_index => $slide_data): ?>
                                <div class="absensi-slide" data-slide="<?php echo $slide_index; ?>">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Pegawai</th>
                                                    <th>Waktu</th>
                                                    <th>Tipe</th>
                                                    <th>Status</th>
                                                    <th>Keterangan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $slide_no = ($slide_index * 5) + 1;
                                                foreach($slide_data as $row):
                                                    $tipe_badge = ($row['tipe'] == 'masuk') ? 'primary' : 'success';
                                                    $waktu = date('H:i:s', strtotime($row['waktu_scan']));
                                                    $tanggal = date('d/m/Y', strtotime($row['waktu_scan']));
                                                    
                                                    // Gunakan status yang sudah dihitung
                                                    $status = $row['calculated_status'];
                                                    $status_color = getAttendanceBadgeClass($status);
                                                    $status_desc = getAttendanceDescription($status);
                                                ?>
                                                <tr>
                                                    <td><?php echo $slide_no++; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                                        <div class="small text-muted"><?php echo $tanggal; ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-light text-dark">
                                                            <i class="fas fa-clock me-1"></i> <?php echo $waktu; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-<?php echo $tipe_badge; ?>">
                                                            <?php echo strtoupper($row['tipe']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-<?php echo $status_color; ?>">
                                                            <?php echo $status_desc; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($status == 'terlambat'): ?>
                                                            <small class="text-warning"><i class="fas fa-clock me-1"></i> Scan melewati batas waktu masuk</small>
                                                        <?php elseif ($status == 'pulang_cepat'): ?>
                                                            <small class="text-danger"><i class="fas fa-running me-1"></i> Scan sebelum waktu pulang</small>
                                                        <?php elseif ($status == 'lembur'): ?>
                                                            <small class="text-info"><i class="fas fa-moon me-1"></i> Bekerja di luar jam normal</small>
                                                        <?php else: ?>
                                                            <small class="text-muted"><i class="fas fa-check me-1"></i> Sesuai jadwal</small>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if ($total_slides > 1): ?>
                            <div class="slider-controls">
                                <button class="slider-btn" id="prevSlide">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="slide-indicator">
                                    <span id="currentSlide">1</span> / <span id="totalSlides"><?php echo $total_slides; ?></span>
                                </div>
                                <button class="slider-btn" id="nextSlide">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                        <p class="text-muted">Belum ada data absensi hari ini</p>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>

        <!-- System Status -->
        <div class="row fade-in">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Informasi Sistem</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Ambil pengaturan waktu untuk ditampilkan
                        $pengaturan = $conn->query("SELECT * FROM pengaturan WHERE id=1")->fetch_assoc();
                        ?>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Mode Sistem</span>
                                <span class="badge badge-<?php echo ($mode_sistem == 'absensi') ? 'success' : 'warning'; ?>">
                                    <?php echo strtoupper($mode_sistem); ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Jam Masuk</span>
                                <span class="text-primary"><?php echo date('H:i', strtotime($pengaturan['jam_masuk_mulai'])); ?> - <?php echo date('H:i', strtotime($pengaturan['jam_masuk_akhir'])); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Jam Pulang</span>
                                <span class="text-primary"><?php echo date('H:i', strtotime($pengaturan['jam_pulang_mulai'])); ?> - <?php echo date('H:i', strtotime($pengaturan['jam_pulang_akhir'])); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Toleransi Telat</span>
                                <span><?php echo $pengaturan['toleransi_terlambat']; ?> menit</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Toleransi Pulang Cepat</span>
                                <span><?php echo $pengaturan['toleransi_pulang_cepat']; ?> menit</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <a href="pegawai.php" class="btn btn-primary w-100">
                                    <i class="fas fa-user-plus me-2"></i> Tambah Pegawai
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="fingerprint.php" class="btn btn-success w-100">
                                    <i class="fas fa-fingerprint me-2"></i> Daftarkan Fingerprint
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="absensi.php?test=1" class="btn btn-warning w-100">
                                    <i class="fas fa-test me-2"></i> Test Absensi
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="laporan.php" class="btn btn-info w-100">
                                    <i class="fas fa-download me-2"></i> Export Laporan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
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
            $('#currentTime').text(timeString);
        }
        setInterval(updateClock, 1000);
        
        // Absensi Slider Functionality
        $(document).ready(function() {
            const slider = $('#absensiSlider');
            const totalSlides = <?php echo isset($total_slides) ? $total_slides : 0; ?>;
            let currentSlide = 0;
            
            // Update slider buttons state
            function updateSliderButtons() {
                $('#prevSlide').prop('disabled', currentSlide === 0);
                $('#nextSlide').prop('disabled', currentSlide === totalSlides - 1 || totalSlides <= 1);
                $('#currentSlide').text(currentSlide + 1);
            }
            
            // Initialize slider
            if (totalSlides > 0) {
                updateSliderButtons();
                
                // Next slide button
                $('#nextSlide').click(function() {
                    if (currentSlide < totalSlides - 1) {
                        currentSlide++;
                        slider.css('transform', `translateX(-${currentSlide * 100}%)`);
                        updateSliderButtons();
                    }
                });
                
                // Previous slide button
                $('#prevSlide').click(function() {
                    if (currentSlide > 0) {
                        currentSlide--;
                        slider.css('transform', `translateX(-${currentSlide * 100}%)`);
                        updateSliderButtons();
                    }
                });
            }
            
            // Auto refresh dashboard every 10 seconds
            setInterval(function() {
                $.ajax({
                    url: 'ajax/refresh_attendance.php',
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            // Update statistics
                            $('.stat-card.primary h3').text(data.stats.total_pegawai);
                            $('.stat-card.success h3').text(data.stats.hadir_hari_ini);
                            $('.stat-card.warning h3').text(data.stats.total_fingerprint);
                            $('.stat-card.info h3').text(data.stats.absensi_hari_ini);
                            
                            // Update time
                            $('#currentTime').text(data.current_time);
                            
                            // Update recent attendance table jika ada data baru
                            if (data.new_attendance) {
                                // Tampilkan notifikasi
                                showNotification('Absensi baru direkam', 'success');
                                // Refresh halaman untuk data terbaru
                                setTimeout(function() {
                                    location.reload();
                                }, 3000);
                            }
                        }
                    },
                    error: function() {
                        console.log('Error refreshing data');
                    }
                });
            }, 10000); // Refresh setiap 10 detik
            
            // Toggle sidebar on mobile
            function toggleSidebar() {
                $('.sidebar').toggleClass('show');
            }
            
            // Handle responsive sidebar
            $(window).resize(function() {
                if ($(window).width() > 768) {
                    $('.sidebar').removeClass('show');
                }
            });
            
            // Smooth scroll and animations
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
        });
        
        // Fungsi untuk menampilkan notifikasi
        function showNotification(message, type) {
            // Hapus notifikasi sebelumnya
            $('.custom-notification').remove();
            
            // Buat notifikasi baru
            const notification = $('<div class="custom-notification"></div>');
            notification.html(`
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="fas fa-bell me-2"></i> ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            
            // Tambahkan ke body
            $('body').append(notification);
            
            // Hapus otomatis setelah 5 detik
            setTimeout(function() {
                notification.remove();
            }, 5000);
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
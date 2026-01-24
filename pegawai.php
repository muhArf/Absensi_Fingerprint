<?php
require_once 'includes/db_config.php';

$page_title = "Data Pegawai";

// Handle actions
$message = '';
$message_type = '';

// Add employee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_employee'])) {
    $nama = sanitize($_POST['nama']);
    $nip = sanitize($_POST['nip']);
    $jabatan = sanitize($_POST['jabatan']);
    
    $sql = "INSERT INTO pegawai (nama, nip, jabatan) VALUES ('$nama', '$nip', '$jabatan')";
    if ($conn->query($sql)) {
        $message = "Pegawai berhasil ditambahkan!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "danger";
    }
}

// Delete employee
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if employee has fingerprint
    $check = $conn->query("SELECT COUNT(*) as cnt FROM fingerprint WHERE id_pegawai = $id");
    $row = $check->fetch_assoc();
    
    if ($row['cnt'] > 0) {
        $message = "Pegawai memiliki data fingerprint. Hapus fingerprint terlebih dahulu!";
        $message_type = "warning";
    } else {
        if ($conn->query("DELETE FROM pegawai WHERE id_pegawai = $id")) {
            $message = "Pegawai berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Error: " . $conn->error;
            $message_type = "danger";
        }
    }
}

// Toggle status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $current = $conn->query("SELECT status FROM pegawai WHERE id_pegawai = $id")->fetch_assoc()['status'];
    $new_status = ($current == 'aktif') ? 'nonaktif' : 'aktif';
    
    $conn->query("UPDATE pegawai SET status = '$new_status' WHERE id_pegawai = $id");
    $message = "Status pegawai berhasil diubah!";
    $message_type = "info";
}

// Search functionality
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$where = '';
if (!empty($search)) {
    $where = " WHERE (nama LIKE '%$search%' OR nip LIKE '%$search%' OR jabatan LIKE '%$search%')";
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Get total records
$total_result = $conn->query("SELECT COUNT(*) as total FROM pegawai $where");
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Get employees
$sql = "SELECT * FROM pegawai $where ORDER BY nama LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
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
        
        /* ========== TABLES ========== */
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
        @media (max-width: 576px) {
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
                    <a class="nav-link active" href="pegawai.php">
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
                <h1>Data Pegawai</h1>
                <p>Kelola data pegawai sistem absensi</p>
            </div>
            <div class="time-info">
                <div class="current-date">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo date('l, d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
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

        <!-- Add Employee Card -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-user-plus"></i> Tambah Pegawai Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama pegawai" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" class="form-control" placeholder="Nomor Induk Pegawai">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jabatan</label>
                        <input type="text" name="jabatan" class="form-control" placeholder="Posisi/jabatan">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" name="add_employee" class="btn btn-primary w-100">
                            <i class="fas fa-save me-2"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="card fade-in">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <form method="GET" class="d-flex">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" name="search" class="form-control" placeholder="Cari nama, NIP, atau jabatan..." value="<?php echo htmlspecialchars($search); ?>">
                                <?php if ($search): ?>
                                <a href="pegawai.php" class="btn btn-outline-secondary" title="Reset pencarian">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> Cari
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="text-muted me-3">
                            Total: <strong><?php echo $total_records; ?></strong> pegawai
                        </span>
                        <a href="pegawai.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employees Table -->
        <div class="card fade-in">
            <div class="card-header">
                <h5><i class="fas fa-list"></i> Daftar Pegawai</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIP</th>
                                <th>Jabatan</th>
                                <th>Status</th>
                                <th>Fingerprint</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php 
                                $counter = ($page - 1) * $limit + 1;
                                while($row = $result->fetch_assoc()): 
                                    
                                    // Count fingerprints
                                    $finger_count = $conn->query("SELECT COUNT(*) as cnt FROM fingerprint WHERE id_pegawai = {$row['id_pegawai']} AND status='aktif'")->fetch_assoc()['cnt'];
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                        <div class="small text-muted">
                                            ID: <?php echo $row['id_pegawai']; ?> | 
                                            Terdaftar: <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td><?php echo $row['nip'] ?: '<span class="text-muted">-</span>'; ?></td>
                                    <td><?php echo htmlspecialchars($row['jabatan'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo ($row['status'] == 'aktif') ? 'success' : 'danger'; ?>">
                                            <?php echo strtoupper($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($finger_count > 0): ?>
                                            <span class="badge badge-info">
                                                <i class="fas fa-fingerprint me-1"></i> <?php echo $finger_count; ?> jari
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">
                                                <i class="fas fa-exclamation-triangle me-1"></i> Belum ada
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="fingerprint.php?pegawai=<?php echo $row['id_pegawai']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="Daftarkan Fingerprint">
                                                <i class="fas fa-fingerprint"></i>
                                            </a>
                                            <a href="pegawai.php?toggle=<?php echo $row['id_pegawai']; ?>" 
                                               class="btn btn-sm btn-outline-<?php echo ($row['status'] == 'aktif') ? 'warning' : 'success'; ?>"
                                               title="<?php echo ($row['status'] == 'aktif') ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                                <i class="fas fa-toggle-<?php echo ($row['status'] == 'aktif') ? 'on' : 'off'; ?>"></i>
                                            </a>
                                            <a href="pegawai.php?delete=<?php echo $row['id_pegawai']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Hapus pegawai <?php echo addslashes($row['nama']); ?>?')"
                                               title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">Tidak ada data pegawai</p>
                                        <?php if ($search): ?>
                                        <p class="text-muted small">Kata kunci: "<?php echo htmlspecialchars($search); ?>"</p>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="pegawai.php?page=<?php echo $page-1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="pegawai.php?page=<?php echo $i; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php elseif ($i == $page-3 || $i == $page+3): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="pegawai.php?page=<?php echo $page+1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row fade-in">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-primary">
                            <?php echo $total_records; ?>
                        </h1>
                        <p class="text-muted">Total Pegawai</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-success">
                            <?php echo $conn->query("SELECT COUNT(*) as cnt FROM pegawai WHERE status='aktif'")->fetch_assoc()['cnt']; ?>
                        </h1>
                        <p class="text-muted">Pegawai Aktif</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-info">
                            <?php echo $conn->query("SELECT COUNT(DISTINCT id_pegawai) as cnt FROM fingerprint WHERE status='aktif'")->fetch_assoc()['cnt']; ?>
                        </h1>
                        <p class="text-muted">Pegawai dengan Fingerprint</p>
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
            $('.current-time').text(timeString);
        }
        setInterval(updateClock, 1000);
        
        // Auto focus on search input
        $(document).ready(function() {
            <?php if ($search): ?>
            $('input[name="search"]').focus().select();
            <?php endif; ?>
            
            // Confirm delete
            $('.btn-outline-danger').on('click', function() {
                return confirm('Yakin ingin menghapus pegawai ini?');
            });
            
            // Add animation to cards on scroll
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
    </script>
</body>
</html>
<?php $conn->close(); ?>
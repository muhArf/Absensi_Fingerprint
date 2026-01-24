<?php
// assign_fingerprint.php - FIXED VERSION
require_once 'includes/db_config.php';

$page_title = "Assign Fingerprint ke Pegawai";

// ========== AUTO-DETECT BUFFER ==========
$buffer_result = $conn->query("SELECT finger_id_buffer, finger_buffer FROM pengaturan WHERE id=1");
$buffer_data = $buffer_result->fetch_assoc();
$buffer_finger_id = $buffer_data['finger_id_buffer'] ?? 0;
$buffer_value = $buffer_data['finger_buffer'] ?? '';

$id_fingerprint = isset($_GET['id']) ? intval($_GET['id']) : 0;
$finger_id = 0;

// Jika ada buffer TAPI tidak ada parameter ID, redirect ke fingerprint dari buffer
if ($buffer_finger_id > 0 && $id_fingerprint == 0) {
    // Cari id_fingerprint dari finger_id di buffer
    $fp_result = $conn->query("SELECT id_fingerprint FROM fingerprint WHERE finger_id = $buffer_finger_id");
    if ($fp_result->num_rows > 0) {
        $fp = $fp_result->fetch_assoc();
        header("Location: assign_fingerprint.php?id=" . $fp['id_fingerprint']);
        exit();
    }
}

// Jika tidak ada ID dan tidak ada buffer, redirect ke list
if ($id_fingerprint == 0) {
    header("Location: fingerprint.php");
    exit();
}

// ========== GET FINGERPRINT INFO ==========
$fingerprint_result = $conn->query("SELECT * FROM fingerprint WHERE id_fingerprint = $id_fingerprint");
if ($fingerprint_result->num_rows == 0) {
    header("Location: fingerprint.php");
    exit();
}
$fingerprint = $fingerprint_result->fetch_assoc();
$finger_id = $fingerprint['finger_id'];

// Check if this fingerprint is in buffer
$in_buffer = ($buffer_finger_id == $finger_id);

// ========== HANDLE ASSIGNMENT ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['assign'])) {
        $id_pegawai = intval($_POST['id_pegawai']);
        
        // Validate pegawai exists and is active
        $pegawai_check = $conn->query("SELECT id_pegawai FROM pegawai WHERE id_pegawai = $id_pegawai AND status='aktif'");
        if ($pegawai_check->num_rows == 0) {
            $error_msg = "❌ Pegawai tidak ditemukan atau tidak aktif!";
        } else {
            // Update fingerprint dengan id_pegawai
            $sql = "UPDATE fingerprint SET 
                    id_pegawai = $id_pegawai,
                    updated_at = NOW()
                    WHERE id_fingerprint = $id_fingerprint";
            
            if ($conn->query($sql)) {
                // CLEAR BUFFER setelah assign berhasil
                $clear_buffer = "UPDATE pengaturan SET 
                               finger_buffer = NULL,
                               finger_id_buffer = 0,
                               updated_at = NOW()
                               WHERE id=1";
                $conn->query($clear_buffer);
                
                $success_msg = "✅ Fingerprint ID $finger_id berhasil diassign ke pegawai!";
                
                // Redirect setelah 2 detik
                header("refresh:2;url=fingerprint.php?msg=assigned&finger_id=$finger_id");
                
            } else {
                $error_msg = "❌ Error database: " . $conn->error;
            }
        }
    }
    elseif (isset($_POST['clear_buffer'])) {
        // Hanya clear buffer tanpa assign
        $clear_buffer = "UPDATE pengaturan SET 
                       finger_buffer = NULL,
                       finger_id_buffer = 0,
                       updated_at = NOW()
                       WHERE id=1";
        $conn->query($clear_buffer);
        
        header("Location: fingerprint.php?msg=buffer_cleared");
        exit();
    }
    elseif (isset($_POST['delete_fingerprint'])) {
        // Delete fingerprint
        $conn->query("DELETE FROM fingerprint WHERE id_fingerprint = $id_fingerprint");
        
        // Clear buffer jika ini adalah fingerprint di buffer
        if ($in_buffer) {
            $conn->query("UPDATE pengaturan SET 
                         finger_buffer = NULL,
                         finger_id_buffer = 0,
                         updated_at = NOW()
                         WHERE id=1");
        }
        
        header("Location: fingerprint.php?msg=deleted");
        exit();
    }
}

// Get current employee assignment
$current_employee = null;
if ($fingerprint['id_pegawai'] > 0) {
    $emp_result = $conn->query("SELECT nama, nip, status FROM pegawai WHERE id_pegawai = " . $fingerprint['id_pegawai']);
    if ($emp_result->num_rows > 0) {
        $current_employee = $emp_result->fetch_assoc();
    }
}

// Get all active employees for dropdown
$employees = $conn->query("SELECT id_pegawai, nama, nip FROM pegawai WHERE status='aktif' ORDER BY nama");

// Get statistics
$total_fp = $conn->query("SELECT COUNT(*) as total FROM fingerprint")->fetch_assoc()['total'];
$assigned_fp = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE id_pegawai > 0")->fetch_assoc()['total'];
$unassigned_fp = $conn->query("SELECT COUNT(*) as total FROM fingerprint WHERE id_pegawai = 0 OR id_pegawai IS NULL")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Absensi Fingerprint</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding-top: 30px; padding-bottom: 30px; }
        .container { max-width: 900px; }
        .card { border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); border: none; margin-bottom: 20px; }
        .card-header { border-radius: 15px 15px 0 0 !important; }
        .buffer-alert { animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        .status-badge { font-size: 0.9em; padding: 5px 10px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <!-- Main Card -->
        <div class="card buffer-alert">
            <div class="card-header <?php echo $in_buffer ? 'bg-warning text-dark' : ($fingerprint['id_pegawai'] > 0 ? 'bg-success' : 'bg-primary'); ?> text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-<?php echo $in_buffer ? 'exclamation-triangle' : ($fingerprint['id_pegawai'] > 0 ? 'check-circle' : 'link'); ?> me-2"></i> 
                        <?php echo $in_buffer ? 'FINGERPRINT BARU DITEMUKAN!' : ($fingerprint['id_pegawai'] > 0 ? 'Fingerprint Sudah Diassign' : 'Assign Fingerprint ke Pegawai'); ?>
                    </h4>
                    <span class="badge bg-<?php echo $in_buffer ? 'light text-dark' : 'light'; ?>">
                        ID: <?php echo $finger_id; ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($in_buffer): ?>
                <div class="alert alert-warning mb-4">
                    <div class="d-flex">
                        <i class="fas fa-bell fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading"><i class="fas fa-info-circle me-2"></i> FINGERPRINT BARU!</h5>
                            <p class="mb-0">
                                Fingerprint dengan ID <strong><?php echo $finger_id; ?></strong> baru saja discan di perangkat Arduino.
                                Silakan assign ke pegawai yang sesuai.
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Fingerprint & Employee Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-fingerprint me-2"></i> Informasi Fingerprint</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <th width="40%"><i class="fas fa-hashtag me-2"></i> Finger ID:</th>
                                        <td><span class="badge bg-primary status-badge"><?php echo $fingerprint['finger_id']; ?></span></td>
                                    </tr>
                                    <tr>
                                        <th><i class="fas fa-circle me-2"></i> Status:</th>
                                        <td>
                                            <span class="badge bg-<?php echo ($fingerprint['status'] == 'aktif') ? 'success' : 'danger'; ?> status-badge">
                                                <?php echo strtoupper($fingerprint['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><i class="fas fa-calendar me-2"></i> Terdaftar:</th>
                                        <td><?php echo date('d/m/Y H:i', strtotime($fingerprint['created_at'])); ?></td>
                                    </tr>
                                    <tr>
                                        <th><i class="fas fa-database me-2"></i> Template:</th>
                                        <td><small class="text-muted"><?php echo substr($fingerprint['template_data'], 0, 20) . '...'; ?></small></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header <?php echo $fingerprint['id_pegawai'] > 0 ? 'bg-success' : 'bg-warning'; ?> text-white">
                                <h5 class="mb-0"><i class="fas fa-user me-2"></i> 
                                    <?php echo $fingerprint['id_pegawai'] > 0 ? 'Sedang Diassign Ke' : 'Belum Diassign'; ?>
                                </h5>
                            </div>
                            <div class="card-body text-center">
                                <?php if ($fingerprint['id_pegawai'] > 0 && $current_employee): ?>
                                <div class="py-3">
                                    <i class="fas fa-user-check fa-3x text-success mb-3"></i>
                                    <h5><?php echo htmlspecialchars($current_employee['nama']); ?></h5>
                                    <p class="text-muted mb-2">NIP: <?php echo $current_employee['nip']; ?></p>
                                    <p class="mb-0">
                                        <span class="badge bg-<?php echo ($current_employee['status'] == 'aktif') ? 'success' : 'danger'; ?>">
                                            <?php echo strtoupper($current_employee['status']); ?>
                                        </span>
                                    </p>
                                </div>
                                <?php else: ?>
                                <div class="py-4">
                                    <i class="fas fa-user-times fa-3x text-warning mb-3"></i>
                                    <h5 class="text-warning mb-2">BELUM DIASSIGN</h5>
                                    <p class="text-muted">Fingerprint ini belum terhubung ke pegawai manapun.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Assignment Form -->
                <form method="POST" id="assignForm">
                    <div class="mb-4">
                        <label class="form-label"><strong><i class="fas fa-users me-2"></i> Pilih Pegawai *</strong></label>
                        <select name="id_pegawai" class="form-select form-select-lg" required id="pegawaiSelect">
                            <option value="">-- Pilih Pegawai --</option>
                            <?php 
                            $employees->data_seek(0); // Reset pointer
                            while($emp = $employees->fetch_assoc()): 
                                $selected = ($emp['id_pegawai'] == $fingerprint['id_pegawai']) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $emp['id_pegawai']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($emp['nama']); ?> 
                                (NIP: <?php echo $emp['nip']; ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">Pilih pegawai yang akan menggunakan fingerprint ini untuk absensi.</div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <div class="d-flex">
                            <i class="fas fa-exclamation-triangle fa-2x me-3 mt-1"></i>
                            <div>
                                <h5 class="alert-heading mb-2">Perhatian Penting!</h5>
                                <ul class="mb-0">
                                    <li><strong>Pastikan memilih pegawai yang benar</strong></li>
                                    <li>Satu fingerprint hanya bisa diassign ke satu pegawai</li>
                                    <li>Setelah diassign, fingerprint akan digunakan untuk absensi pegawai tersebut</li>
                                    <li>Pegawai harus dalam status <span class="badge bg-success">AKTIF</span> untuk bisa diassign</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between mt-4">
                        <div>
                            <a href="fingerprint.php" class="btn btn-secondary btn-lg">
                                <i class="fas fa-arrow-left me-2"></i> Kembali ke List
                            </a>
                            
                            <?php if ($in_buffer): ?>
                            <button type="submit" name="clear_buffer" class="btn btn-outline-warning btn-lg ms-2">
                                <i class="fas fa-times me-2"></i> Clear Buffer
                            </button>
                            <?php endif; ?>
                            
                            <button type="submit" name="delete_fingerprint" class="btn btn-outline-danger btn-lg ms-2" onclick="return confirmDelete()">
                                <i class="fas fa-trash me-2"></i> Hapus Fingerprint
                            </button>
                        </div>
                        
                        <div>
                            <button type="submit" name="assign" class="btn btn-primary btn-lg px-5" id="assignButton">
                                <i class="fas fa-link me-2"></i> 
                                <?php echo $fingerprint['id_pegawai'] > 0 ? 'Update Assignment' : 'Assign ke Pegawai'; ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body text-center py-4">
                        <h1 class="display-4 mb-2"><?php echo $total_fp; ?></h1>
                        <p class="mb-0"><i class="fas fa-fingerprint me-2"></i> Total Fingerprint</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body text-center py-4">
                        <h1 class="display-4 mb-2"><?php echo $assigned_fp; ?></h1>
                        <p class="mb-0"><i class="fas fa-user-check me-2"></i> Sudah Diassign</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body text-center py-4">
                        <h1 class="display-4 mb-2"><?php echo $unassigned_fp; ?></h1>
                        <p class="mb-0"><i class="fas fa-user-times me-2"></i> Belum Diassign</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Navigation -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-rocket me-2"></i> Quick Navigation</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="fingerprint.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-list me-2"></i> All Fingerprints
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="pegawai.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-users me-2"></i> Manage Employees
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="pengaturan.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-cog me-2"></i> Settings
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="absensi_report.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-chart-bar me-2"></i> Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh jika ada fingerprint baru di buffer
        <?php if ($in_buffer): ?>
        let refreshCount = 0;
        const maxRefresh = 300; // 5 minutes (300 * 1 second)
        
        const autoRefresh = setInterval(function() {
            refreshCount++;
            if (refreshCount >= maxRefresh) {
                clearInterval(autoRefresh);
                console.log('Auto-refresh stopped after 5 minutes');
                return;
            }
            
            // Check if still in buffer
            fetch('check_buffer.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.has_buffer || data.buffer_finger_id != <?php echo $finger_id; ?>) {
                        clearInterval(autoRefresh);
                        location.reload();
                    }
                });
        }, 1000); // Check every second
        <?php endif; ?>
        
        // Form validation
        document.getElementById('assignForm').addEventListener('submit', function(e) {
            const pegawaiSelect = document.getElementById('pegawaiSelect');
            const submitButton = e.submitter;
            
            if (submitButton.name === 'assign') {
                if (!pegawaiSelect.value) {
                    e.preventDefault();
                    alert('Silakan pilih pegawai terlebih dahulu!');
                    pegawaiSelect.focus();
                    pegawaiSelect.classList.add('is-invalid');
                    return false;
                }
                
                const pegawaiName = pegawaiSelect.options[pegawaiSelect.selectedIndex].text;
                if (!confirm(`Assign Fingerprint ID <?php echo $finger_id; ?> ke:\n\n${pegawaiName}\n\nApakah Anda yakin?`)) {
                    e.preventDefault();
                    return false;
                }
            }
        });
        
        function confirmDelete() {
            return confirm('Hapus fingerprint ID <?php echo $finger_id; ?>?\n\nTindakan ini tidak dapat dibatalkan!');
        }
        
        // Highlight buffer notification
        <?php if ($in_buffer): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.card-header.bg-warning');
            if (header) {
                setInterval(() => {
                    header.classList.toggle('bg-warning');
                    header.classList.toggle('bg-danger');
                }, 1000);
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
<?php $conn->close(); ?>
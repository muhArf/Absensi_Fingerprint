<?php 
// include/sidebar.php

// Get current page
if (isset($_GET['url'])) {
    $current_page = $_GET['url'];
    if (empty($current_page)) {
        $current_page = 'index.php';
    } else {
        $current_page .= '.php';
    }
} else {
    $current_page = basename($_SERVER['PHP_SELF']);
}
?>
<div class="d-flex flex-column flex-shrink-0 p-3 bg-light shadow-sm border-end" style="width: 280px; min-height: 100vh; position: fixed;">
    <a href="index.php" class="d-flex align-items-center pb-3 mb-3 link-dark text-decoration-none border-bottom">
        <i class="bi bi-fingerprint me-2 fs-4 text-primary"></i> 
        <span class="fs-5 fw-bold text-dark">Smart Absensi Fingerprint</span>
    </a>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item mb-1">
            <a href="index.php" class="nav-link <?= (($current_page == 'index.php' || $current_page == 'dashboard.php' || empty($current_page))) ? 'active' : 'link-dark' ?>">
                <i class="bi bi-speedometer2 me-2"></i> 
                Dashboard
            </a>
        </li>
        <li class="mb-1">
            <a href="index.php?url=pegawai" class="nav-link <?= ($current_page == 'pegawai.php') ? 'active' : 'link-dark' ?>">
                <i class="bi bi-people-fill me-2"></i>
                Data Pegawai
            </a>
        </li>
        <li class="mb-1">
            <a href="index.php?url=fingerprint" class="nav-link <?= ($current_page == 'fingerprint.php') ? 'active' : 'link-dark' ?>">
                <i class="bi bi-fingerprint me-2"></i>
                Manajemen Fingerprint
            </a>
        </li>
        <li class="mb-1">
            <a href="index.php?url=laporan" class="nav-link <?= ($current_page == 'laporan.php') ? 'active' : 'link-dark' ?>">
                <i class="bi bi-clipboard-data me-2"></i>
                Laporan & Rekap
            </a>
        </li>
        <li class="mb-1">
            <a href="index.php?url=pengaturan" class="nav-link <?= ($current_page == 'pengaturan.php') ? 'active' : 'link-dark' ?>">
                <i class="bi bi-gear-fill me-2"></i>
                Pengaturan
            </a>
        </li>
    </ul>
    <hr>
    <div class="d-flex align-items-center">
        <span class="text-muted small">v1.0.1 - Fingerprint Edition</span>
    </div>
</div>
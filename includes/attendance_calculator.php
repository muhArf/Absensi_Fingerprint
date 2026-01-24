<?php
// includes/attendance_calculator.php

function calculateAttendanceStatus($waktu_scan, $tipe) {
    global $conn;
    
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
        
        // Cek apakah scan dilakukan pada hari itu (untuk shift malam)
        $scan_date = date('Y-m-d', strtotime($waktu_scan));
        $scan_hour_num = date('H', strtotime($waktu_scan));
        
        // Jika scan sebelum tengah malam untuk shift malam
        if ($scan_hour_num >= 0 && $scan_hour_num < 6) {
            // Untuk shift malam, kita perlu menyesuaikan perhitungan
            $start_in_minutes += 1440; // Tambah 24 jam (1440 menit)
        }
        
        // Cek status
        if ($scan_in_minutes < $start_in_minutes) {
            return 'tepat_waktu';
        } elseif ($scan_in_minutes <= ($start_in_minutes + $toleransi)) {
            return 'terlambat';
        } else {
            return 'terlambat'; // Tetap terlambat jika melewati toleransi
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
?>
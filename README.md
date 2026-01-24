# Sistem Absensi Fingerprint

Sistem absensi berbasis fingerprint dengan fitur lengkap untuk manajemen kehadiran pegawai.

## Fitur Utama
1. Pendaftaran fingerprint pegawai
2. Absensi otomatis (masuk/pulang)
3. Laporan dan statistik
4. Pengaturan jam kerja fleksibel
5. Toleransi keterlambatan
6. Antarmuka responsif

## Instalasi

### Langkah 1: Persiapan Server
1. Pastikan sudah terinstall:
   - PHP 7.4 atau lebih baru
   - MySQL/MariaDB
   - Apache/Nginx
2. Clone atau extract file ke web server

### Langkah 2: Konfigurasi Database
1. Buka browser dan akses: `http://localhost/absensi-fingerprint/install.php`
2. Ikuti langkah-langkah instalasi otomatis
3. Sistem akan membuat database dan tabel secara otomatis

### Langkah 3: Penggunaan Awal
1. Masuk ke dashboard: `http://localhost/absensi-fingerprint/`
2. Tambah data pegawai di menu "Data Pegawai"
3. Daftarkan fingerprint di menu "Manajemen Fingerprint"
4. Atur jam kerja di menu "Pengaturan"
5. Mulai absensi dengan fingerprint scanner

## API Endpoints

### 1. Absensi (untuk fingerprint scanner)
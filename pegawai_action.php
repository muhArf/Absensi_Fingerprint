<?php
// pegawai_action.php - SIMPLE VERSION
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database config
require_once 'include/db_config.php';

echo "Debug: pegawai_action.php diakses<br>";
echo "Action: " . ($_GET['action'] ?? 'none') . "<br>";
echo "Method: " . $_SERVER['REQUEST_METHOD'] . "<br>";

// Process actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        echo "Processing ADD...<br>";
        
        // Get POST data
        $nama = $conn->real_escape_string($_POST['nama'] ?? '');
        $nip = $conn->real_escape_string($_POST['nip'] ?? '');
        $jabatan = $conn->real_escape_string($_POST['jabatan'] ?? '');
        
        echo "Data: $nama, $nip, $jabatan<br>";
        
        // Insert to database
        $sql = "INSERT INTO pegawai (nama, nip, jabatan) VALUES ('$nama', '$nip', '$jabatan')";
        echo "SQL: $sql<br>";
        
        if ($conn->query($sql)) {
            echo "Success! Redirecting...<br>";
            header("Location: pegawai.php?status=success_add");
            exit;
        } else {
            echo "Error: " . $conn->error . "<br>";
            header("Location: pegawai.php?status=error&msg=" . urlencode($conn->error));
            exit;
        }
        
    } elseif ($action == 'delete' && isset($_GET['id'])) {
        echo "Processing DELETE...<br>";
        $id = (int)$_GET['id'];
        echo "Delete ID: $id<br>";
        
        // Delete related data first
        $conn->query("DELETE FROM fingerprint WHERE id_pegawai = $id");
        $conn->query("DELETE FROM absensi WHERE id_pegawai = $id");
        
        // Delete employee
        $sql = "DELETE FROM pegawai WHERE id_pegawai = $id";
        echo "Delete SQL: $sql<br>";
        
        if ($conn->query($sql)) {
            echo "Delete Success! Redirecting...<br>";
            header("Location: pegawai.php?status=success_delete");
            exit;
        } else {
            echo "Delete Error: " . $conn->error . "<br>";
            header("Location: pegawai.php?status=error&msg=" . urlencode($conn->error));
            exit;
        }
    }
}

echo "No action processed. <a href='pegawai.php'>Back</a>";
$conn->close();
?>
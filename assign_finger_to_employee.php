<?php
// assign_finger_to_employee.php
include 'includes/db_config.php';

echo "<h2>📋 Assign Fingerprint to Employee</h2>";

// Get unassigned fingerprints
$unassigned = $conn->query("SELECT * FROM fingerprint WHERE id_pegawai IS NULL OR id_pegawai = 0");
$unassigned_count = $unassigned->num_rows;

echo "<p><strong>Unassigned fingerprints:</strong> $unassigned_count</p>";

if ($unassigned_count > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr>
            <th>Finger ID</th>
            <th>Template</th>
            <th>Created</th>
            <th>Action</th>
          </tr>";
    
    while($row = $unassigned->fetch_assoc()) {
        echo "<tr>";
        echo "<td><strong>" . $row['finger_id'] . "</strong></td>";
        echo "<td><small>" . substr($row['template_data'], 0, 30) . "...</small></td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "<td>";
        
        // Form to assign
        echo "<form method='POST' action='assign_action.php' style='display:inline;'>";
        echo "<input type='hidden' name='finger_id' value='" . $row['finger_id'] . "'>";
        echo "<select name='id_pegawai' style='padding: 5px; margin-right: 5px;'>";
        echo "<option value=''>-- Pilih Pegawai --</option>";
        
        $pegawai = $conn->query("SELECT id_pegawai, nama FROM pegawai WHERE status='aktif' ORDER BY nama");
        while($p = $pegawai->fetch_assoc()) {
            echo "<option value='" . $p['id_pegawai'] . "'>" . $p['nama'] . "</option>";
        }
        
        echo "</select>";
        echo "<button type='submit' style='padding: 5px 10px; background: #28a745; color: white; border: none; border-radius: 3px;'>Assign</button>";
        echo "</form>";
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: green;'>✅ All fingerprints are assigned!</p>";
}

// Get assigned fingerprints
echo "<h3>Assigned Fingerprints:</h3>";
$assigned = $conn->query("SELECT f.*, p.nama FROM fingerprint f JOIN pegawai p ON f.id_pegawai = p.id_pegawai ORDER BY p.nama");

if ($assigned->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr>
            <th>Pegawai</th>
            <th>Finger ID</th>
            <th>Template</th>
            <th>Action</th>
          </tr>";
    
    while($row = $assigned->fetch_assoc()) {
        echo "<tr>";
        echo "<td><strong>" . $row['nama'] . "</strong></td>";
        echo "<td>" . $row['finger_id'] . "</td>";
        echo "<td><small>" . substr($row['template_data'], 0, 30) . "...</small></td>";
        echo "<td>";
        echo "<form method='POST' action='unassign_action.php' style='display:inline;'>";
        echo "<input type='hidden' name='finger_id' value='" . $row['finger_id'] . "'>";
        echo "<button type='submit' style='padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 3px;' 
                onclick='return confirm(\"Unassign fingerprint from " . $row['nama'] . "?\")'>Unassign</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conn->close();

echo "<hr>";
echo "<p><a href='debug_fingerprint.php'>Debug Fingerprint</a> | ";
echo "<a href='fingerprint.php'>Fingerprint Management</a></p>";
?>
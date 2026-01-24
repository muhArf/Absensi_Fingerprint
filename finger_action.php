<?php
include 'includes/db_config.php';

$action = $_GET['action'] ?? '';

if ($action == 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pegawai = intval($_POST['id_pegawai']);
    $finger_id = intval($_POST['finger_id']);
    
    // Get template from buffer
    $buffer_result = $conn->query("SELECT finger_buffer FROM pengaturan WHERE id=1");
    if ($buffer_result->num_rows > 0) {
        $buffer_data = $buffer_result->fetch_assoc();
        $template = sanitize($buffer_data['finger_buffer']);
        
        if (!empty($template)) {
            // Check if already exists
            $check = $conn->query("SELECT * FROM fingerprint WHERE id_pegawai = $id_pegawai AND finger_id = $finger_id");
            
            if ($check->num_rows == 0) {
                // Insert new
                $sql = "INSERT INTO fingerprint (id_pegawai, template_data, finger_id) 
                        VALUES ($id_pegawai, '$template', $finger_id)";
            } else {
                // Update existing
                $sql = "UPDATE fingerprint SET template_data = '$template' 
                        WHERE id_pegawai = $id_pegawai AND finger_id = $finger_id";
            }
            
            if ($conn->query($sql)) {
                // Clear buffer
                $conn->query("UPDATE pengaturan SET finger_buffer = NULL, finger_id_buffer = 0 WHERE id=1");
                echo "success";
            } else {
                echo "error:" . $conn->error;
            }
        } else {
            echo "error:No template in buffer";
        }
    } else {
        echo "error:Buffer not found";
    }
} else {
    echo "error:Invalid action";
}
?>
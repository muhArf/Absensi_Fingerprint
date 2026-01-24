<?php
// check_buffer.php - API endpoint untuk check buffer
require_once 'includes/db_config.php';

header('Content-Type: application/json');

$result = $conn->query("SELECT finger_id_buffer, finger_buffer FROM pengaturan WHERE id=1");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'has_buffer' => ($row['finger_id_buffer'] > 0),
        'buffer_finger_id' => $row['finger_id_buffer'],
        'buffer_value' => $row['finger_buffer']
    ]);
} else {
    echo json_encode([
        'has_buffer' => false,
        'buffer_finger_id' => 0,
        'buffer_value' => ''
    ]);
}

$conn->close();
?>
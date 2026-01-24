<?php
// config_sensor.php - Konfigurasi komunikasi dengan sensor fingerprint

$SENSOR_CONFIG = [
    'serial_port' => 'COM3', // Windows
    // 'serial_port' => '/dev/ttyUSB0', // Linux
    'baud_rate' => 57600,
    'timeout' => 5,
    
    // Command codes untuk sensor
    'commands' => [
        'verify' => 0x01,
        'enroll' => 0x02,
        'delete' => 0x03,
        'clear' => 0x04,
        'count' => 0x05,
        'led_ok' => 0x10,
        'led_error' => 0x11,
        'beep' => 0x12,
    ],
    
    // Response codes
    'responses' => [
        'success' => 0x00,
        'fail' => 0x01,
        'full' => 0x02,
        'no_user' => 0x03,
        'timeout' => 0x04,
        'cancel' => 0x05,
    ]
];

// Fungsi untuk mengirim perintah ke sensor
function sendToSensor($command, $data = '') {
    global $SENSOR_CONFIG;
    
    // Simulasi komunikasi serial
    // Implementasi aktual akan menggunakan php_serial atau socket
    $response = [
        'status' => 'success',
        'data' => 'Simulated response for command: ' . $command
    ];
    
    return $response;
}
?>
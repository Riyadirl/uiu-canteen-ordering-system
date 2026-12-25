<?php
require __DIR__ . '/config/config.php';
header('Content-Type: application/json');
try {
    db()->query('SELECT 1');
    echo json_encode(['success' => true, 'message' => 'UIU Canteen Ordering System is running', 'demo_mode' => DEMO_MODE]);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
}

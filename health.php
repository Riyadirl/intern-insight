<?php
require __DIR__ . '/includes/app.php';
header('Content-Type: application/json');
try {
    db()->query('SELECT 1');
    echo json_encode(['success' => true, 'message' => 'Intern Insight is running',
                      'demo_mode' => DEMO_MODE]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
}

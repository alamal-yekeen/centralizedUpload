<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/Db.php';

header('Content-Type: application/json; charset=utf-8');
try {
    $rows = Db::query(
        "SELECT id, title, name, config, status FROM UploadConfig ORDER BY title"
    );
    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
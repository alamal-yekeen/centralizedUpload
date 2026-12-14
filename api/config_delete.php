<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/Db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id is required.']);
        exit;
    }

    // Block delete if there are upload logs referencing it (FK).
    $logs = Db::query("SELECT COUNT(*) AS c FROM UploadLog WHERE ConfigId = ?", [$id]);
    if ((int)$logs[0]['c'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete: this configuration has upload history. Deactivate it instead.'
        ]);
        exit;
    }

    $n = Db::exec("DELETE FROM UploadConfig WHERE id = ?", [$id]);
    if ($n === 0) {
        echo json_encode(['success' => false, 'message' => 'Configuration not found.']);
        exit;
    }
    echo json_encode(['success' => true, 'message' => 'Configuration deleted.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
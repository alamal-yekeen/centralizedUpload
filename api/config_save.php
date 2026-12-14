<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/Db.php';
require_once __DIR__ . '/../lib/UploadConfig.php';

header('Content-Type: application/json; charset=utf-8');

function fail(string $msg, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

try {
    $dryRun = ($_SERVER['REQUEST_METHOD'] === 'GET') || !empty($_POST['dryRun']);

    if ($dryRun) {
        // Validate-only: doesn't touch DB, just schema-checks the posted JSON.
        $json = $_POST['config'] ?? $_GET['config'] ?? '';
        UploadConfig::parseAndValidate((string)$json);
        echo json_encode(['success' => true, 'message' => 'Config JSON is valid.']);
        exit;
    }

    $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
    $title  = trim((string)($_POST['title'] ?? ''));
    $name   = trim((string)($_POST['name'] ?? ''));
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $config = (string)($_POST['config'] ?? '');

    if ($title === '' || $name === '') {
        fail('title and name are required.');
    }
    if (!preg_match('/^[a-z0-9_-]{2,64}$/', $name)) {
        fail('name must be 2-64 chars, lowercase letters, digits, - or _.');
    }

    // Schema-check first; throws with a clear message if invalid.
    UploadConfig::parseAndValidate($config);

    // name is unique
    $exists = Db::query(
        "SELECT id FROM UploadConfig WHERE name = ? AND id <> ?",
        [$name, $id ?? 0]
    );
    if ($exists) {
        fail("name '$name' is already in use.");
    }

    if ($id) {
        Db::exec(
            "UPDATE UploadConfig SET title = ?, name = ?, config = ?, status = ? WHERE id = ?",
            [$title, $name, $config, $status, $id]
        );
        echo json_encode(['success' => true, 'message' => 'Config updated.', 'id' => $id]);
    } else {
        Db::exec(
            "INSERT INTO UploadConfig (title, name, config, status) VALUES (?, ?, ?, ?)",
            [$title, $name, $config, $status]
        );
        $newId = (int)(Db::query("SELECT SCOPE_IDENTITY() AS id")[0]['id'] ?? 0);
        echo json_encode(['success' => true, 'message' => 'Config created.', 'id' => $newId]);
    }
} catch (Throwable $e) {
    fail($e->getMessage());
}
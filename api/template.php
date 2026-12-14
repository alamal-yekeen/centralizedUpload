<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/UploadConfig.php';
require_once __DIR__ . '/../lib/TemplateGenerator.php';

try {
    $configId = (int)($_GET['configId'] ?? 0);
    if ($configId <= 0) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'configId is required.';
        exit;
    }

    $config = UploadConfig::load($configId); // active config or throws

    TemplateGenerator::download($config);
} catch (Throwable $e) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Template error: ' . $e->getMessage();
}
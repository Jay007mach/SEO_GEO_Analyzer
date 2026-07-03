<?php
// AJAX: Generate AI File
// POST {audit_id, file_type}
// Returns {success, content, filename} or {success: false, error}

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/env.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Services\AIFileService;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST only');
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $auditId  = (int)($input['audit_id'] ?? 0);
    $fileType = trim($input['file_type'] ?? '');

    if (!$auditId) {
        throw new Exception('Missing audit_id');
    }
    if (empty($fileType)) {
        throw new Exception('Missing file_type');
    }

    $service = new AIFileService();
    $result  = $service->generate($auditId, $fileType);

    if ($result['success']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}

<?php
// AJAX: Compare Two Audits
// GET ?audit_a=ID&audit_b=ID → ComparisonReport JSON

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Services\AuditComparisonService;

try {
    $auditIdA = (int)($_GET['audit_a'] ?? 0);
    $auditIdB = (int)($_GET['audit_b'] ?? 0);

    if (!$auditIdA || !$auditIdB) {
        throw new Exception('Both audit_a and audit_b are required');
    }

    $service = new AuditComparisonService();
    $result = $service->compare($auditIdA, $auditIdB);

    if (isset($result['error'])) {
        throw new Exception($result['error']);
    }

    echo json_encode(['success' => true, 'comparison' => $result]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

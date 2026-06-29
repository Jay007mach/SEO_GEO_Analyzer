<?php
// AJAX: Toggle Recommendation Status
// POST {recommendation_id} → toggle pending ↔ resolved

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Repositories\AuditRepository;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST only');
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $recId = (int)($input['recommendation_id'] ?? 0);

    if (!$recId) throw new Exception('Missing recommendation_id');

    $repo = new AuditRepository();
    $result = $repo->toggleRecommendation($recId);

    if (isset($result['error'])) {
        throw new Exception($result['error']);
    }

    echo json_encode([
        'success' => true,
        'status'  => $result['status'],
        'resolved_at' => $result['resolved_at'],
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

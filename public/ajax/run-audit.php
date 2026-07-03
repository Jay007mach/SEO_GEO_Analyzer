<?php
// AJAX: Run Audit (synchronous)
// POST {url, website_id, project_id}
// Returns {success, audit_id, redirect_url} or {error}

header('Content-Type: application/json');
set_time_limit(0); // Prevent PHP from killing long-running crawls

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Repositories\WebsiteRepository;
use OptimAI\Services\ScanService;
use OptimAI\Services\AuditPersistenceService;
use OptimAI\Helpers\Validator;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST only');
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $websiteId = (int)($input['website_id'] ?? 0);
    $projectId = (int)($input['project_id'] ?? 0);

    if (!$websiteId || !$projectId) {
        throw new Exception('Missing website_id or project_id');
    }

    // Get website URL
    $websiteRepo = new WebsiteRepository();
    $website = $websiteRepo->findById($websiteId);
    if (!$website) {
        throw new Exception('Website not found');
    }

    $url = $website['url'];

    // Validate URL format and safety (SSRF protection)
    if (!Validator::isValidUrl($url)) {
        throw new Exception('Invalid URL format');
    }
    if (!Validator::isSafeUrl($url)) {
        throw new Exception('URL is not safe/blocked');
    }

    // Run the scan via ScanService
    $scanService = new ScanService();
    $result = $scanService->scan($url);

    // Persist via AuditPersistenceService
    $persistService = new AuditPersistenceService();
    $auditId = $persistService->persist($result, $websiteId, $projectId);

    echo json_encode([
        'success'      => true,
        'audit_id'     => $auditId,
        'scores'       => $result['scores'],
        'redirect_url' => 'audit-view.php?id=' . $auditId,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}

<?php
// AJAX: Website CRUD
// POST   → create
// DELETE → delete

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Repositories\WebsiteRepository;

$repo = new WebsiteRepository();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

try {
    switch ($method) {
        case 'POST':
            $url = trim($input['url'] ?? '');
            $projectId = (int)($input['project_id'] ?? 0);

            if (!$url) throw new Exception('URL is required');
            if (!$projectId) throw new Exception('Project ID is required');

            // Ensure URL has protocol
            if (!preg_match('/^https?:\/\//', $url)) {
                $url = 'https://' . $url;
            }

            // Validate URL
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                throw new Exception('Invalid URL');
            }

            $domain = WebsiteRepository::extractDomain($url);

            $id = $repo->insert([
                'project_id' => $projectId,
                'url'        => $url,
                'domain'     => $domain,
            ]);

            echo json_encode(['success' => true, 'id' => $id, 'domain' => $domain]);
            break;

        case 'DELETE':
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if (!$id) throw new Exception('Missing website ID');

            $repo->delete($id);
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Method not allowed');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

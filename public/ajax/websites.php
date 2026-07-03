<?php
// AJAX: Website CRUD
// POST   → create
// DELETE → delete

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Repositories\WebsiteRepository;
use OptimAI\Helpers\Validator;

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

            // Validate URL format and safety (SSRF protection)
            if (!Validator::isValidUrl($url)) {
                throw new Exception('Invalid URL format');
            }
            if (!Validator::isSafeUrl($url)) {
                throw new Exception('URL is not safe/blocked');
            }

            $domain = WebsiteRepository::extractDomain($url);

            // 1. Verify hostname exists
            $host = parse_url($url, PHP_URL_HOST);
            if (!$host) {
                throw new Exception('Please enter a valid link');
            }

            $ip = gethostbyname($host);
            if ($ip === $host) {
                throw new Exception('Please enter a valid link');
            }

            // 2. Verify connection
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request is fast
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 0) {
                throw new Exception('Please enter a valid link');
            }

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

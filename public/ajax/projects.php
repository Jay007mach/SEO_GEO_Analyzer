<?php
// AJAX: Project CRUD
// POST   → create
// PUT    → update
// DELETE → archive

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

use OptimAI\Repositories\ProjectRepository;

$repo = new ProjectRepository();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

try {
    switch ($method) {
        case 'POST':
            $name = trim($input['name'] ?? '');
            if (!$name) throw new Exception('Project name is required');

            $id = $repo->insert([
                'name'        => $name,
                'description' => trim($input['description'] ?? '') ?: null,
                'color'       => $input['color'] ?? '#cc785c',
            ]);
            echo json_encode(['success' => true, 'id' => $id]);
            break;

        case 'PUT':
            $id = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Missing project ID');

            $data = [];
            if (isset($input['name']))        $data['name']        = trim($input['name']);
            if (isset($input['description'])) $data['description'] = trim($input['description']) ?: null;
            if (isset($input['color']))       $data['color']       = $input['color'];

            if (empty($data)) throw new Exception('No fields to update');

            $repo->update($id, $data);
            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if (!$id) throw new Exception('Missing project ID');

            $action = $input['action'] ?? 'archive';
            if ($action === 'delete') {
                $repo->delete($id);
            } else {
                $repo->archive($id);
            }
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Method not allowed');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

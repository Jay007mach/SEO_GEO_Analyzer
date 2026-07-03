<?php
// AJAX: Validate AI File
// POST {file_type, content}
// Returns {valid: true} or {valid: false, errors: [...]}

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/env.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/autoload.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST only');
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $fileType = trim($input['file_type'] ?? '');
    $content  = $input['content'] ?? '';

    if (empty($fileType)) {
        throw new Exception('Missing file_type');
    }

    $validators = [
        'robots'         => \OptimAI\FileGeneration\Validators\RobotsValidator::class,
        'sitemap'        => \OptimAI\FileGeneration\Validators\SitemapValidator::class,
        'schema-org'     => \OptimAI\FileGeneration\Validators\OrganizationSchemaValidator::class,
        'llms-txt'       => \OptimAI\FileGeneration\Validators\LlmsTxtValidator::class,
    ];

    if (!isset($validators[$fileType])) {
        throw new Exception('Invalid file_type for validation: ' . $fileType);
    }

    $validatorClass = $validators[$fileType];
    $validator = new $validatorClass();
    
    /** @var \OptimAI\FileGeneration\Validators\ValidationResult $result */
    $result = $validator->validate($content);

    echo json_encode([
        'valid'  => $result->isValid(),
        'errors' => $result->getErrors(),
    ]);

} catch (\Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'valid'  => false,
        'errors' => [$e->getMessage()],
    ]);
}

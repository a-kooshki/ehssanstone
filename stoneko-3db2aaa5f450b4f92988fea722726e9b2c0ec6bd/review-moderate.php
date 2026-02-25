<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/review-storage.php';

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$adminKey = (string)($input['admin_key'] ?? '');
$expectedKey = getenv('REVIEW_ADMIN_KEY') ?: 'change-this-key';

if ($adminKey === '' || !hash_equals($expectedKey, $adminKey)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = trim((string)($input['id'] ?? ''));
$action = trim((string)($input['action'] ?? ''));

if ($id === '' || !in_array($action, ['approve', 'reject'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid moderation request'], JSON_UNESCAPED_UNICODE);
    exit;
}

$reviews = load_reviews();
$updated = false;

foreach ($reviews as &$review) {
    if (($review['id'] ?? '') === $id) {
        $review['status'] = $action === 'approve' ? 'approved' : 'rejected';
        $review['moderated_at'] = gmdate('c');
        $updated = true;
        break;
    }
}
unset($review);

if (!$updated) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Review not found'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!save_reviews($reviews)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not persist moderation'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Review updated'], JSON_UNESCAPED_UNICODE);

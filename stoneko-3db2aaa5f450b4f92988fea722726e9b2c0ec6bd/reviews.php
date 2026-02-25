<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/review-storage.php';

$reviews = approved_reviews(24);

echo json_encode([
    'success' => true,
    'reviews' => $reviews
], JSON_UNESCAPED_UNICODE);

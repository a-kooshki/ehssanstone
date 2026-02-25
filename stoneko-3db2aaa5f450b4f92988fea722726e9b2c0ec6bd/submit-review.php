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

$name = trim((string)($input['name'] ?? ''));
$company = trim((string)($input['company'] ?? ''));
$rating = (int)($input['rating'] ?? 0);
$message = trim((string)($input['message'] ?? ''));

if ($name === '' || $message === '' || $rating < 1 || $rating > 5) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'لطفاً تمام فیلدهای ضروری را صحیح وارد کنید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($name) > 80 || mb_strlen($company) > 120 || mb_strlen($message) > 1200) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'طول متن وارد شده بیش از حد مجاز است.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$reviews = load_reviews();
$reviews[] = [
    'id' => bin2hex(random_bytes(8)),
    'name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
    'company' => htmlspecialchars($company, ENT_QUOTES, 'UTF-8'),
    'rating' => $rating,
    'message' => htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
    'status' => 'pending',
    'created_at' => gmdate('c')
];

if (!save_reviews($reviews)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'ثبت نظر با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'message' => 'نظر شما ثبت شد و پس از تایید نمایش داده می‌شود.'], JSON_UNESCAPED_UNICODE);

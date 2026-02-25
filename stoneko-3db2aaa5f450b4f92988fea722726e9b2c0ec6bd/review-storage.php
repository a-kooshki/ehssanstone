<?php

declare(strict_types=1);

function reviews_data_file_path(): string
{
    return __DIR__ . '/data/reviews.json';
}

function ensure_reviews_storage(): void
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $file = reviews_data_file_path();
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

function load_reviews(): array
{
    ensure_reviews_storage();
    $file = reviews_data_file_path();

    $handle = fopen($file, 'c+');
    if ($handle === false) {
        return [];
    }

    flock($handle, LOCK_SH);
    $content = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    $decoded = json_decode($content ?: '[]', true);
    return is_array($decoded) ? $decoded : [];
}

function save_reviews(array $reviews): bool
{
    ensure_reviews_storage();
    $file = reviews_data_file_path();

    $handle = fopen($file, 'c+');
    if ($handle === false) {
        return false;
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return false;
    }

    ftruncate($handle, 0);
    rewind($handle);
    $written = fwrite($handle, json_encode(array_values($reviews), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return $written !== false;
}

function approved_reviews(int $limit = 30): array
{
    $reviews = load_reviews();
    $approved = array_values(array_filter($reviews, static fn($item) => ($item['status'] ?? '') === 'approved'));

    usort($approved, static function ($a, $b) {
        return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });

    return array_slice($approved, 0, $limit);
}

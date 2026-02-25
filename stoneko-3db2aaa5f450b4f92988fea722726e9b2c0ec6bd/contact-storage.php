<?php

declare(strict_types=1);

function contact_data_file_path(): string
{
    return __DIR__ . '/data/contact-messages.json';
}

function ensure_contact_storage(): void
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $file = contact_data_file_path();
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

function load_contact_messages(): array
{
    ensure_contact_storage();
    $file = contact_data_file_path();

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

function save_contact_messages(array $messages): bool
{
    ensure_contact_storage();
    $file = contact_data_file_path();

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
    $written = fwrite($handle, json_encode(array_values($messages), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return $written !== false;
}

function append_contact_message(array $message): bool
{
    $messages = load_contact_messages();
    $messages[] = $message;

    usort($messages, static function (array $a, array $b): int {
        return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });

    return save_contact_messages($messages);
}

<?php

declare(strict_types=1);

$uploadDir = realpath(__DIR__ . '/../public/uploads');
if ($uploadDir === false) {
    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads';
}

return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'mrms_unilak',
        'user' => 'root',
        'pass' => '1234',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => 'http://localhost/php/mrms',
        'upload_dir' => $uploadDir,
        'max_upload_bytes' => 5 * 1024 * 1024,
    ],
];

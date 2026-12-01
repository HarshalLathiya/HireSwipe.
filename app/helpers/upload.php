<?php
declare(strict_types=1);

require_once __DIR__ . '/validation.php';

function save_company_logo(array $file, int $maxBytes): string
{
    $error = validate_image_upload($file, $maxBytes);
    if ($error !== null) {
        throw new RuntimeException($error);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $extension = $extensionMap[$mime];
    $filename = safe_upload_filename($extension);

    $directory = dirname(__DIR__, 2) . '/public/uploads/logos';
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save the company logo.');
    }

    return 'uploads/logos/' . $filename;
}

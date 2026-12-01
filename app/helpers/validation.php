<?php
declare(strict_types=1);

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+()\-\s]{7,20}$/', $phone);
}

function clean_text(string $value, int $max = 255): string
{
    $value = trim($value);
    return mb_substr($value, 0, $max);
}

function valid_decimal(string $value): bool
{
    return $value !== '' && is_numeric($value) && (float)$value >= 0;
}

function valid_coordinate(string $value, float $min, float $max): bool
{
    if ($value === '' || !is_numeric($value)) {
        return false;
    }

    $number = (float)$value;
    return $number >= $min && $number <= $max;
}

function validate_image_upload(array $file, int $maxBytes = 1048576): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Please select an image.';
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return 'The image upload failed. Please try again.';
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        return 'The company logo must be 1 MB or smaller.';
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return 'Invalid image upload.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return 'Only JPG, PNG or WebP company logos are allowed.';
    }

    if (@getimagesize($tmp) === false) {
        return 'The uploaded file is not a valid image.';
    }

    return null;
}

function safe_upload_filename(string $extension): string
{
    return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
}

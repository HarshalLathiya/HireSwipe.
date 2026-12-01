<?php
declare(strict_types=1);

require_once __DIR__ . '/validation.php';

function save_pdf_upload(array $file, int $maxBytes, string $subdir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('No PDF was selected.');
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The PDF upload failed. Please try again.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('The PDF must be 5 MB or smaller.');
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Invalid file upload.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        throw new RuntimeException('Only PDF files are allowed.');
    }

    $directory = dirname(__DIR__, 2) . '/public/uploads/' . $subdir;
    if (!is_dir($directory)) mkdir($directory, 0755, true);

    $filename = bin2hex(random_bytes(16)) . '.pdf';
    $destination = $directory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save the PDF.');
    }

    return [
        'path' => 'uploads/' . $subdir . '/' . $filename,
        'original_name' => clean_text((string)($file['name'] ?? 'document.pdf'), 255),
        'size' => (int)$file['size'],
    ];
}

function save_square_profile_picture(array $file, int $maxBytes): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Please upload your picture.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Your profile picture must be 1 MB or smaller.');
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Invalid image upload.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        throw new RuntimeException('Only JPG or PNG profile pictures are allowed.');
    }

    $size = @getimagesize($file['tmp_name']);
    if ($size === false) throw new RuntimeException('The uploaded picture is not valid.');

    if (!function_exists('imagecreatetruecolor')) {
        throw new RuntimeException('Image processing is not available on this server. Enable the PHP GD extension.');
    }

    $source = $mime === 'image/jpeg'
        ? @imagecreatefromjpeg($file['tmp_name'])
        : @imagecreatefrompng($file['tmp_name']);
    if (!$source) throw new RuntimeException('Unable to process the profile picture.');

    $width = imagesx($source);
    $height = imagesy($source);
    $crop = min($width, $height);
    $srcX = (int)(($width - $crop) / 2);
    $srcY = (int)(($height - $crop) / 2);
    $targetSize = 600;

    $target = imagecreatetruecolor($targetSize, $targetSize);
    imagealphablending($target, false);
    imagesavealpha($target, true);
    $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
    imagefilledrectangle($target, 0, 0, $targetSize, $targetSize, $transparent);

    imagecopyresampled($target, $source, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $crop, $crop);

    $directory = dirname(__DIR__, 2) . '/public/uploads/profiles';
    if (!is_dir($directory)) mkdir($directory, 0755, true);
    $filename = bin2hex(random_bytes(16)) . '.jpg';
    $destination = $directory . '/' . $filename;

    $quality = 88;
    do {
        imagejpeg($target, $destination, $quality);
        $quality -= 5;
    } while (filesize($destination) > $maxBytes && $quality >= 50);

    imagedestroy($source);
    imagedestroy($target);

    if (!file_exists($destination) || filesize($destination) > $maxBytes) {
        @unlink($destination);
        throw new RuntimeException('The processed profile picture could not be reduced below 1 MB.');
    }

    return 'uploads/profiles/' . $filename;
}

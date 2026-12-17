<?php
/**
 * Secure image upload for profile photos.
 *
 * Defence in depth:
 *   • Extension allow-list AND real MIME sniffed from image content
 *   • getimagesize() must succeed (rejects polyglot / disguised files)
 *   • Size cap
 *   • Random filename (never trust the client's name)
 *   • Re-encoded through GD, so any embedded payload is stripped
 *   • Stored outside any executable path; /uploads has PHP execution disabled
 */
require_once __DIR__ . '/../config.php';

const AVATAR_DIR      = APP_ROOT . '/uploads/avatars';
const AVATAR_MAX_BYTES = 2097152; // 2 MB
const AVATAR_SIZE      = 400;     // square px

/**
 * Ensure the avatar directory exists and is protected.
 */
function avatar_dir_ready(): bool
{
    if (!is_dir(AVATAR_DIR) && !@mkdir(AVATAR_DIR, 0755, true)) {
        return false;
    }
    // Belt-and-braces: block script execution inside the upload tree.
    $ht = dirname(AVATAR_DIR) . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\nOptions -Indexes\n<FilesMatch \"\\.(?i:php|phtml|php[3-8]|phps|pl|py|cgi|asp|sh)$\">\n    Require all denied\n</FilesMatch>\n");
    }
    return is_writable(AVATAR_DIR);
}

/**
 * Handle an avatar upload.
 *
 * @param array       $file    one entry from $_FILES
 * @param string|null $oldFile previous filename to delete on success
 * @return array{ok: bool, filename: ?string, error: ?string}
 */
function avatar_upload(array $file, ?string $oldFile = null): array
{
    $fail = static fn(string $msg): array => ['ok' => false, 'filename' => null, 'error' => $msg];

    if (!isset($file['error']) || is_array($file['error'])) {
        return $fail('Invalid upload.');
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return $fail('No file was selected.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return $fail('That file is too large.');
        default:
            return $fail('Upload failed. Please try again.');
    }

    if ($file['size'] > AVATAR_MAX_BYTES) {
        return $fail('Image must be 2 MB or smaller.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return $fail('Invalid upload source.');
    }

    // Real image? getimagesize reads the header, not the filename.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return $fail('That file is not a valid image.');
    }
    [$width, $height, $imgType] = $info;

    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!isset($allowed[$imgType])) {
        return $fail('Only JPG, PNG, and WebP images are allowed.');
    }
    if ($width < 100 || $height < 100) {
        return $fail('Image must be at least 100x100 pixels.');
    }
    if (!extension_loaded('gd')) {
        return $fail('Server image support (GD) is unavailable.');
    }
    if (!avatar_dir_ready()) {
        return $fail('Upload directory is not writable.');
    }

    // Decode
    $src = match ($imgType) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_WEBP => @imagecreatefromwebp($file['tmp_name']),
        default        => false,
    };
    if (!$src) {
        return $fail('Could not read that image.');
    }

    // Centre-crop to a square, then scale to AVATAR_SIZE.
    $side = min($width, $height);
    $sx   = (int)(($width  - $side) / 2);
    $sy   = (int)(($height - $side) / 2);

    $dst = imagecreatetruecolor(AVATAR_SIZE, AVATAR_SIZE);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, AVATAR_SIZE, AVATAR_SIZE, $side, $side);
    imagedestroy($src);

    // Always re-encode as JPEG — strips metadata and any embedded payload.
    $filename = bin2hex(random_bytes(16)) . '.jpg';
    $path     = AVATAR_DIR . '/' . $filename;

    if (!imagejpeg($dst, $path, 88)) {
        imagedestroy($dst);
        return $fail('Could not save the image.');
    }
    imagedestroy($dst);
    @chmod($path, 0644);

    avatar_delete($oldFile);

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Delete a stored avatar. Ignores anything that looks like a path traversal.
 */
function avatar_delete(?string $filename): void
{
    if (!$filename || !preg_match('/^[a-f0-9]{32}\.jpg$/', $filename)) {
        return;
    }
    $path = AVATAR_DIR . '/' . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Public URL for a user's avatar, or null when they have none.
 */
function avatar_url(?string $filename): ?string
{
    if (!$filename || !preg_match('/^[a-f0-9]{32}\.jpg$/', $filename)) {
        return null;
    }
    return 'uploads/avatars/' . $filename;
}

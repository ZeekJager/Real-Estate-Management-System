<?php
/* Safe handling of user-uploaded images and videos. */

const UPLOAD_DIR = __DIR__ . '/../../z_databse_assets';

const UPLOAD_RULES = [
    'image' => [
        'max_bytes' => 5 * 1024 * 1024,
        'types' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ],
    ],
    'video' => [
        'max_bytes' => 64 * 1024 * 1024,
        'types' => [
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
        ],
    ],
];

/**
 * Validates an uploaded file and returns the file extension to store it with,
 * or null when it is missing, too large, or not an allowed type. The type is
 * taken from the file's contents, never from the client-supplied name or MIME.
 */
function validate_upload(?array $file, string $kind): ?string
{
    $rules = UPLOAD_RULES[$kind] ?? null;
    if ($rules === null || !$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $rules['max_bytes']) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    return $rules['types'][$mime] ?? null;
}

/**
 * Stores an uploaded file under a random name in the uploads folder and
 * returns that name, or null if the file is rejected.
 */
function store_upload(?array $file, string $kind): ?string
{
    $extension = validate_upload($file, $kind);
    if ($extension === null) {
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        return null;
    }
    return $name;
}

/** True when the request included a file for this field (even an invalid one). */
function upload_was_sent(?array $file): bool
{
    return $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

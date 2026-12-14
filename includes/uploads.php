<?php
declare(strict_types=1);

/** Allowed types: extension => real MIME type (checked server-side with finfo). */
const ALLOWED_UPLOADS = [
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',  'webp' => 'image/webp',
    'pdf' => 'application/pdf',
];

/** Turn PHP's nested $_FILES['files'] into a simple list, skipping empty slots. */
function collect_uploads(string $field = 'files'): array {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return [];
    $out = [];
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = [
            'name' => (string)$name, 'tmp_name' => $_FILES[$field]['tmp_name'][$i],
            'size' => (int)$_FILES[$field]['size'][$i], 'error' => $_FILES[$field]['error'][$i],
        ];
    }
    return $out;
}

/** Validates one upload. Returns [extension, mime] or throws RuntimeException (safe message). */
function validate_upload(array $f): array {
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'A file is larger than the allowed size.' : 'A file could not be uploaded. Please try again.');
    }
    if ($f['size'] <= 0 || $f['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('Each file must be ' . format_bytes(MAX_FILE_SIZE) . ' or smaller.');
    }
    if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Invalid upload.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset(ALLOWED_UPLOADS[$ext])) throw new RuntimeException('Only JPG, PNG, WEBP and PDF files are allowed.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($mime !== ALLOWED_UPLOADS[$ext]) throw new RuntimeException('File content does not match its type (' . $ext . ').');
    if (strncmp($mime, 'image/', 6) === 0 && @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('One of the images is not a valid image file.');
    }
    if ($mime === 'application/pdf') {
        $h = (string)file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($h !== '%PDF-') throw new RuntimeException('One of the PDF files is not valid.');
    }
    return [$ext === 'jpeg' ? 'jpg' : $ext, $mime];
}

/** Display-safe original filename (never used as a path). */
function clean_filename(string $name): string {
    $name = preg_replace('/[^\p{L}\p{N}\.\-_ ]+/u', '_', basename($name)) ?? 'file';
    return mb_substr(trim($name), 0, 120) ?: 'file';
}

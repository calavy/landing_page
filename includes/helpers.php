<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Path web ke root proyek, mis. "/landing page" */
function public_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = dirname($script);
    if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/twibbon')) {
        $dir = dirname($dir);
    }

    $base = ($dir === '/' || $dir === '.' || $dir === '\\') ? '' : rtrim($dir, '/');
    return $base;
}

function public_url(string $relativePath): string
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $base = public_base_path();

    if ($base === '') {
        return '/' . $relativePath;
    }

    return $base . '/' . $relativePath;
}

function asset_url(?string $path, string $fallback = ''): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return public_url($path);
    }
    return public_url(UPLOAD_URL . '/' . ltrim($path, '/'));
}

function has_file_upload(string $field): bool
{
    return !empty($_FILES[$field]['name'])
        && (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string) $token);
}

function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file terlalu besar. Maksimal sesuai batas server (upload_max_filesize).',
        UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Coba lagi.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temp server tidak tersedia.',
        UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke disk.',
        UPLOAD_ERR_EXTENSION => 'Upload diblokir oleh ekstensi PHP.',
        default => 'Gagal mengunggah file (kode error: ' . $code . ').',
    };
}

function detect_image_mime(string $tmpPath, string $originalName): ?string
{
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = null;

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmpPath) ?: null;
            finfo_close($finfo);
        }
    }

    if (!$mime && function_exists('mime_content_type')) {
        $mime = mime_content_type($tmpPath) ?: null;
    }

    if ($mime && in_array($mime, $allowed, true)) {
        return $mime;
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $byExt = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    return $byExt[$ext] ?? null;
}

function handle_upload(string $field, string $subdir = 'images', ?string $oldFile = null): ?string
{
    if (!has_file_upload($field)) {
        return $oldFile;
    }

    $error = (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($error));
    }

    $size = (int) ($_FILES[$field]['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $mime = detect_image_mime($_FILES[$field]['tmp_name'], $_FILES[$field]['name']);
    if ($mime === null) {
        throw new RuntimeException('Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.');
    }

    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat: uploads/' . $subdir);
    }

    if (!is_writable($dir)) {
        throw new RuntimeException('Folder uploads tidak bisa ditulis. Periksa izin folder uploads/images.');
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $filename = uniqid('img_', true) . '.' . $ext;
    $target = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
        throw new RuntimeException('Tidak dapat menyimpan file ke uploads/' . $subdir . '.');
    }

    compress_uploaded_image($target, $mime);

    if ($oldFile && !preg_match('#^https?://#i', $oldFile) && !str_starts_with($oldFile, 'assets/')) {
        $oldPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($oldFile, '/'));
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return $subdir . '/' . $filename;
}

function compress_uploaded_image(string $path, string $mime): void
{
    if (!is_file($path) || !function_exists('imagecreatetruecolor')) {
        return;
    }
    $source = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png' => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => false,
    };
    if ($source === false) {
        return;
    }
    $width = imagesx($source);
    $height = imagesy($source);
    $max = 1920;
    $scale = ($width > $max || $height > $max) ? min($max / $width, $max / $height) : 1;
    $newW = max(1, (int) round($width * $scale));
    $newH = max(1, (int) round($height * $scale));
    $canvas = imagecreatetruecolor($newW, $newH);
    if ($canvas === false) {
        imagedestroy($source);
        return;
    }
    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
        }
    }
    imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);
    match ($mime) {
        'image/jpeg' => imagejpeg($canvas, $path, 82),
        'image/png' => imagepng($canvas, $path, 6),
        'image/webp' => function_exists('imagewebp') ? imagewebp($canvas, $path, 82) : false,
        default => false,
    };
    imagedestroy($canvas);
    imagedestroy($source);
}

function delete_upload(?string $relativePath): void
{
    if (!$relativePath || preg_match('#^https?://#i', $relativePath)) {
        return;
    }
    $full = UPLOAD_PATH . '/' . ltrim($relativePath, '/');
    if (is_file($full)) {
        @unlink($full);
    }
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text) ?? '';
    $text = preg_replace('/[\s-]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function twibbon_upload_dir(): string
{
    return BASE_PATH . DIRECTORY_SEPARATOR . 'twibbon' . DIRECTORY_SEPARATOR . 'uploads';
}

function twibbon_frame_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return public_url($path);
}

function handle_twibbon_frame_upload(string $field): string
{
    $paths = handle_twibbon_frame_uploads($field);
    return $paths[0];
}

/** @return list<array{name:string,tmp_name:string,error:int}> */
function twibbon_uploaded_frame_files(string $field): array
{
    if (empty($_FILES[$field])) {
        return [];
    }

    $file = $_FILES[$field];
    if (!is_array($file['name'] ?? null)) {
        if (!has_file_upload($field)) {
            return [];
        }
        return [[
            'name' => (string) $file['name'],
            'tmp_name' => (string) $file['tmp_name'],
            'error' => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE),
        ]];
    }

    $out = [];
    foreach ($file['name'] as $i => $name) {
        $error = (int) ($file['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ((string) $name === '' || $error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => (string) $name,
            'tmp_name' => (string) ($file['tmp_name'][$i] ?? ''),
            'error' => $error,
        ];
    }
    return $out;
}

function save_twibbon_frame_file(array $file): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($error));
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $original = (string) ($file['name'] ?? '');
    $mime = detect_image_mime($tmp, $original);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    if ($mime !== 'image/png' || $ext !== 'png') {
        throw new RuntimeException('Frame wajib berformat PNG transparan.');
    }

    $info = @getimagesize($tmp);
    if ($info === false || (int) ($info[2] ?? 0) !== IMAGETYPE_PNG) {
        throw new RuntimeException('File yang diunggah bukan gambar PNG yang valid.');
    }

    $dir = twibbon_upload_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat: twibbon/uploads');
    }

    if (!is_writable($dir)) {
        throw new RuntimeException('Folder twibbon/uploads tidak bisa ditulis. Periksa izin folder.');
    }

    $filename = uniqid('frame_', true) . '.png';
    $target = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Tidak dapat menyimpan file ke twibbon/uploads/.');
    }

    return 'twibbon/uploads/' . $filename;
}

/** @return list<string> */
function handle_twibbon_frame_uploads(string $field): array
{
    $files = twibbon_uploaded_frame_files($field);
    if (!$files) {
        throw new RuntimeException('Minimal satu file frame PNG wajib diunggah.');
    }

    $saved = [];
    try {
        foreach ($files as $file) {
            $saved[] = save_twibbon_frame_file($file);
        }
    } catch (Throwable $e) {
        foreach ($saved as $path) {
            delete_twibbon_frame($path);
        }
        throw $e;
    }

    return $saved;
}

function delete_twibbon_frame(?string $relativePath): void
{
    if (!$relativePath || preg_match('#^https?://#i', $relativePath)) {
        return;
    }

    $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
    if (!str_starts_with($normalized, 'twibbon/uploads/')) {
        return;
    }

    $filename = basename($normalized);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }

    $full = twibbon_upload_dir() . DIRECTORY_SEPARATOR . $filename;
    if (is_file($full)) {
        @unlink($full);
    }
}

function maps_default_asrama1_query(): string
{
    return '-7.551679, 110.300825';
}

function maps_default_asrama2_query(): string
{
    return '-7.5560336, 110.3003404';
}

function maps_normalize_query(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }

    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $iframe)) {
        $raw = html_entity_decode($iframe[1], ENT_QUOTES, 'UTF-8');
    }

    if (preg_match('#^https?://#i', $raw)) {
        $parts = parse_url($raw);
        $query = [];
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $query);
        }
        foreach (['q', 'query', 'll'] as $key) {
            if (!empty($query[$key]) && is_string($query[$key])) {
                return trim($query[$key]);
            }
        }
        $haystack = (string) ($parts['path'] ?? '') . ' ' . (string) ($parts['query'] ?? '') . ' ' . (string) ($parts['fragment'] ?? '');
        if (preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $haystack, $bang)) {
            return $bang[1] . ', ' . $bang[2];
        }
        if (preg_match('/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $haystack, $at)) {
            return $at[1] . ', ' . $at[2];
        }
    }

    if (preg_match('/^(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)$/', $raw, $coords)) {
        return $coords[1] . ', ' . $coords[2];
    }

    return $raw;
}

function maps_embed_url(string $query): string
{
    $query = maps_normalize_query($query);
    if ($query === '') {
        return '';
    }
    return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&z=16&output=embed';
}

function maps_open_url(string $query): string
{
    $query = maps_normalize_query($query);
    if ($query === '') {
        return '';
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
}

/**
 * @param array<string, mixed> $s
 * @return list<array{title:string, query:string, embed:string, open:string}>
 */
function maps_locations(array $s): array
{
    $defaults = [
        1 => ['title' => 'Asrama 1 Randukuning', 'query' => maps_default_asrama1_query()],
        2 => ['title' => 'Asrama 2 Watusari', 'query' => maps_default_asrama2_query()],
    ];
    $locations = [];
    foreach ($defaults as $num => $fallback) {
        $title = trim((string) ($s['map_asrama' . $num . '_title'] ?? ''));
        $queryRaw = array_key_exists('map_asrama' . $num . '_query', $s)
            ? (string) $s['map_asrama' . $num . '_query']
            : $fallback['query'];
        $query = maps_normalize_query($queryRaw);
        if ($query === '') {
            continue;
        }
        $locations[] = [
            'title' => $title !== '' ? $title : $fallback['title'],
            'query' => $query,
            'embed' => maps_embed_url($query),
            'open' => maps_open_url($query),
        ];
    }
    return $locations;
}

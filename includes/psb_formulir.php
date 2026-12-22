<?php
declare(strict_types=1);

function psb_formulir_max_bytes(): int
{
    return 5 * 1024 * 1024;
}

/** @return array<string, array{label:string,required:bool,visible:bool}> */
function psb_formulir_default_fields(): array
{
    return [
        'nama_santri' => ['label' => 'Nama calon santri', 'required' => true, 'visible' => true],
        'umur' => ['label' => 'Umur', 'required' => true, 'visible' => true],
        'jenjang' => ['label' => 'Jenjang pendidikan', 'required' => true, 'visible' => true],
        'alamat' => ['label' => 'Alamat', 'required' => true, 'visible' => true],
        'nama_wali' => ['label' => 'Nama orang tua', 'required' => true, 'visible' => true],
        'no_wa' => ['label' => 'Nomor WhatsApp', 'required' => true, 'visible' => true],
        'catatan' => ['label' => 'Catatan', 'required' => false, 'visible' => true],
    ];
}

/** @return list<array{key:string,label:string,required:bool,visible:bool,accept:string}> */
function psb_formulir_default_docs(): array
{
    return [
        ['key' => 'kk', 'label' => 'Fc Kartu Keluarga', 'required' => true, 'visible' => true, 'accept' => 'pdf'],
        ['key' => 'akta', 'label' => 'Fc Akta Kelahiran', 'required' => true, 'visible' => true, 'accept' => 'pdf'],
        ['key' => 'skhu', 'label' => 'Fc SKHU & Ijazah', 'required' => true, 'visible' => true, 'accept' => 'pdf'],
        ['key' => 'ktp', 'label' => 'Fc KTP Orang Tua', 'required' => true, 'visible' => true, 'accept' => 'pdf'],
        ['key' => 'kip', 'label' => 'Fc KIP (bagi yang memiliki)', 'required' => false, 'visible' => true, 'accept' => 'pdf'],
        ['key' => 'foto', 'label' => 'Pas Foto Terbaru Warna (3x4)', 'required' => true, 'visible' => true, 'accept' => 'image'],
    ];
}

function psb_formulir_accept_normalize(string $accept): string
{
    return in_array($accept, ['pdf', 'image', 'both'], true) ? $accept : 'pdf';
}

function psb_formulir_accept_attr(string $accept): string
{
    return match (psb_formulir_accept_normalize($accept)) {
        'image' => 'image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp',
        'both' => 'application/pdf,image/jpeg,image/png,image/webp,.pdf,.jpg,.jpeg,.png,.webp',
        default => 'application/pdf,.pdf',
    };
}

function psb_formulir_accept_label(string $accept): string
{
    return match (psb_formulir_accept_normalize($accept)) {
        'image' => 'JPG, PNG, atau WEBP',
        'both' => 'PDF, JPG, PNG, atau WEBP',
        default => 'PDF',
    };
}

/** @return array<string, array{label:string,required:bool,visible:bool}> */
function psb_formulir_fields(array $s): array
{
    $defaults = psb_formulir_default_fields();
    $raw = trim((string) ($s['psb_formulir_fields'] ?? ''));
    $saved = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($saved)) {
        return $defaults;
    }
    $out = [];
    foreach ($defaults as $key => $def) {
        $row = is_array($saved[$key] ?? null) ? $saved[$key] : [];
        $label = trim((string) ($row['label'] ?? $def['label']));
        $out[$key] = [
            'label' => $label !== '' ? $label : $def['label'],
            'required' => array_key_exists('required', $row) ? !empty($row['required']) : $def['required'],
            'visible' => array_key_exists('visible', $row) ? !empty($row['visible']) : $def['visible'],
        ];
        if (!$out[$key]['visible']) {
            $out[$key]['required'] = false;
        }
    }
    return $out;
}

/** @param array<string, mixed> $post */
function psb_formulir_fields_from_post(array $post): array
{
    $defaults = psb_formulir_default_fields();
    $in = is_array($post['formulir_fields'] ?? null) ? $post['formulir_fields'] : [];
    $out = [];
    foreach ($defaults as $key => $def) {
        $row = is_array($in[$key] ?? null) ? $in[$key] : [];
        $label = trim((string) ($row['label'] ?? $def['label']));
        $visible = !empty($row['visible']);
        $out[$key] = [
            'label' => $label !== '' ? $label : $def['label'],
            'required' => $visible && !empty($row['required']),
            'visible' => $visible,
        ];
    }
    return $out;
}

function psb_formulir_fields_json(array $fields): string
{
    return json_encode($fields, JSON_UNESCAPED_UNICODE) ?: '{}';
}

function psb_formulir_doc_key(string $key): string
{
    $key = strtolower(trim($key));
    $key = preg_replace('/[^a-z0-9_]+/', '', $key) ?? '';
    return $key;
}

/** @return list<array{key:string,label:string,required:bool,visible:bool,accept:string}> */
function psb_formulir_docs(array $s): array
{
    $raw = trim((string) ($s['psb_formulir_docs'] ?? ''));
    $saved = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($saved) || $saved === []) {
        return psb_formulir_default_docs();
    }
    $out = [];
    $used = [];
    foreach ($saved as $row) {
        if (!is_array($row)) {
            continue;
        }
        $key = psb_formulir_doc_key((string) ($row['key'] ?? ''));
        $label = trim((string) ($row['label'] ?? ''));
        if ($key === '' || $label === '' || isset($used[$key])) {
            continue;
        }
        $used[$key] = true;
        $visible = array_key_exists('visible', $row) ? !empty($row['visible']) : true;
        $out[] = [
            'key' => $key,
            'label' => $label,
            'required' => $visible && !empty($row['required']),
            'visible' => $visible,
            'accept' => psb_formulir_accept_normalize((string) ($row['accept'] ?? 'pdf')),
        ];
    }
    return $out !== [] ? $out : psb_formulir_default_docs();
}

/** @return list<array{key:string,label:string,required:bool,visible:bool,accept:string}> */
function psb_formulir_visible_docs(array $s): array
{
    return array_values(array_filter(
        psb_formulir_docs($s),
        static fn(array $doc): bool => !empty($doc['visible'])
    ));
}

/** @param array<string, mixed> $post */
function psb_formulir_docs_from_post(array $post): array
{
    $in = is_array($post['formulir_docs'] ?? null) ? $post['formulir_docs'] : [];
    $out = [];
    $used = [];
    foreach ($in as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = trim((string) ($row['label'] ?? ''));
        if ($label === '') {
            continue;
        }
        $key = psb_formulir_doc_key((string) ($row['key'] ?? ''));
        if ($key === '') {
            $key = 'doc_' . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        $base = $key;
        $n = 2;
        while (isset($used[$key])) {
            $key = $base . '_' . $n;
            $n++;
        }
        $used[$key] = true;
        $visible = !empty($row['visible']);
        $out[] = [
            'key' => $key,
            'label' => $label,
            'required' => $visible && !empty($row['required']),
            'visible' => $visible,
            'accept' => psb_formulir_accept_normalize((string) ($row['accept'] ?? 'pdf')),
        ];
    }
    return $out !== [] ? $out : psb_formulir_default_docs();
}

function psb_formulir_docs_json(array $docs): string
{
    return json_encode(array_values($docs), JSON_UNESCAPED_UNICODE) ?: '[]';
}

function psb_formulir_file_present(string $field): bool
{
    return isset($_FILES['dokumen']['name'][$field])
        && (string) $_FILES['dokumen']['name'][$field] !== ''
        && (int) ($_FILES['dokumen']['error'][$field] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function psb_formulir_detect_pdf(string $tmpPath): bool
{
    $mime = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmpPath) ?: null;
            finfo_close($finfo);
        }
    }
    if ($mime !== null && $mime !== 'application/pdf' && $mime !== 'application/x-pdf') {
        return false;
    }
    $head = (string) file_get_contents($tmpPath, false, null, 0, 5);
    return str_starts_with($head, '%PDF');
}

/**
 * @param array{key:string,label:string,required:bool,visible:bool,accept:string} $doc
 * @return array{ok:bool,error:?string,mime:?string,ext:?string}
 */
function psb_formulir_inspect_upload(array $doc): array
{
    $key = $doc['key'];
    if (!psb_formulir_file_present($key)) {
        if (!empty($doc['required'])) {
            return ['ok' => false, 'error' => $doc['label'] . ' wajib diunggah.', 'mime' => null, 'ext' => null];
        }
        return ['ok' => true, 'error' => null, 'mime' => null, 'ext' => null];
    }

    $error = (int) ($_FILES['dokumen']['error'][$key] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => $doc['label'] . ': ' . upload_error_message($error), 'mime' => null, 'ext' => null];
    }

    $tmp = (string) ($_FILES['dokumen']['tmp_name'][$key] ?? '');
    $name = (string) ($_FILES['dokumen']['name'][$key] ?? '');
    $size = (int) ($_FILES['dokumen']['size'][$key] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => $doc['label'] . ' gagal diunggah.', 'mime' => null, 'ext' => null];
    }
    if ($size <= 0 || $size > psb_formulir_max_bytes()) {
        return ['ok' => false, 'error' => $doc['label'] . ' maksimal 5 MB.', 'mime' => null, 'ext' => null];
    }

    $accept = psb_formulir_accept_normalize($doc['accept']);
    $imageMime = detect_image_mime($tmp, $name);
    $isPdf = psb_formulir_detect_pdf($tmp);

    if ($accept === 'pdf' && $isPdf) {
        return ['ok' => true, 'error' => null, 'mime' => 'application/pdf', 'ext' => 'pdf'];
    }
    if ($accept === 'image' && $imageMime !== null) {
        $ext = match ($imageMime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };
        return ['ok' => true, 'error' => null, 'mime' => $imageMime, 'ext' => $ext];
    }
    if ($accept === 'both') {
        if ($isPdf) {
            return ['ok' => true, 'error' => null, 'mime' => 'application/pdf', 'ext' => 'pdf'];
        }
        if ($imageMime !== null) {
            $ext = match ($imageMime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
                default => 'jpg',
            };
            return ['ok' => true, 'error' => null, 'mime' => $imageMime, 'ext' => $ext];
        }
    }

    return [
        'ok' => false,
        'error' => $doc['label'] . ' harus berformat ' . psb_formulir_accept_label($accept) . '.',
        'mime' => null,
        'ext' => null,
    ];
}

/** @param list<array{key:string,label:string,required:bool,visible:bool,accept:string}> $docs */
function psb_formulir_validate_uploads(array $docs): ?string
{
    foreach ($docs as $doc) {
        $check = psb_formulir_inspect_upload($doc);
        if (!$check['ok']) {
            return $check['error'];
        }
    }
    return null;
}

/**
 * @param list<array{key:string,label:string,required:bool,visible:bool,accept:string}> $docs
 * @return array<string, array{path:string,name:string,mime:string}>
 */
function psb_formulir_store_uploads(int $id, array $docs): array
{
    $saved = [];
    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'psb' . DIRECTORY_SEPARATOR . $id;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder dokumen pendaftar tidak dapat dibuat.');
    }
    $deny = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'psb' . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($deny)) {
        file_put_contents($deny, "Require all denied\n");
    }

    foreach ($docs as $doc) {
        $check = psb_formulir_inspect_upload($doc);
        if (!$check['ok'] || $check['ext'] === null || $check['mime'] === null) {
            continue;
        }
        $key = $doc['key'];
        $filename = $key . '_' . bin2hex(random_bytes(8)) . '.' . $check['ext'];
        $target = $dir . DIRECTORY_SEPARATOR . $filename;
        $tmp = (string) ($_FILES['dokumen']['tmp_name'][$key] ?? '');
        if (!move_uploaded_file($tmp, $target)) {
            throw new RuntimeException('Gagal menyimpan ' . $doc['label'] . '.');
        }
        $saved[$key] = [
            'path' => 'psb/' . $id . '/' . $filename,
            'name' => (string) ($_FILES['dokumen']['name'][$key] ?? $filename),
            'mime' => $check['mime'],
        ];
    }
    return $saved;
}

/** @return array<string, array{path:string,name:string,mime:string,drive_id:string,drive_folder_id:string,drive_link:string}> */
function psb_formulir_saved_docs(?string $json): array
{
    $raw = trim((string) $json);
    $data = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    foreach ($data as $key => $row) {
        if (!is_array($row)) {
            continue;
        }
        $safeKey = psb_formulir_doc_key((string) $key);
        $path = str_replace('\\', '/', (string) ($row['path'] ?? ''));
        $driveId = trim((string) ($row['drive_id'] ?? ''));
        if ($safeKey === '' || str_contains($path, '..')) {
            continue;
        }
        if ($path === '' && $driveId === '') {
            continue;
        }
        $out[$safeKey] = [
            'path' => $path,
            'name' => (string) ($row['name'] ?? ($path !== '' ? basename($path) : $safeKey)),
            'mime' => (string) ($row['mime'] ?? 'application/octet-stream'),
            'drive_id' => $driveId,
            'drive_folder_id' => trim((string) ($row['drive_folder_id'] ?? '')),
            'drive_link' => trim((string) ($row['drive_link'] ?? '')),
        ];
    }
    return $out;
}

function psb_formulir_delete_files(int $id): void
{
    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'psb' . DIRECTORY_SEPARATOR . $id;
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
    @rmdir($dir);
}

function psb_formulir_delete_saved_docs(int $id, ?string $json): void
{
    $saved = psb_formulir_saved_docs($json);
    if ($saved !== [] && function_exists('psb_drive_delete_saved_docs')) {
        psb_drive_delete_saved_docs($saved);
    }
    psb_formulir_delete_files($id);
}

function psb_formulir_file_path(string $relative): ?string
{
    $relative = str_replace('\\', '/', ltrim($relative, '/'));
    if ($relative === '' || str_contains($relative, '..') || !str_starts_with($relative, 'psb/')) {
        return null;
    }
    $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($full) ? $full : null;
}

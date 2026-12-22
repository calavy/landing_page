<?php
declare(strict_types=1);

function psb_drive_credentials_path(): string
{
    return BASE_PATH . '/config/google-drive-service-account.json';
}

function psb_drive_oauth_client_path(): string
{
    return BASE_PATH . '/config/google-drive-oauth-client.json';
}

function psb_drive_oauth_token_path(): string
{
    return BASE_PATH . '/config/google-drive-oauth-token.json';
}

function psb_drive_folder_id_normalize(string $value): string
{
    $value = trim($value);
    if (preg_match('#/folders/([a-zA-Z0-9_-]+)#', $value, $m)) {
        return $m[1];
    }
    if (preg_match('#^[a-zA-Z0-9_-]+$#', $value)) {
        return $value;
    }
    return '';
}

/** @return array<string, mixed>|null */
function psb_drive_credentials(): ?array
{
    $path = psb_drive_credentials_path();
    if (!is_file($path)) {
        return null;
    }
    $raw = (string) file_get_contents($path);
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }
    if (($data['type'] ?? '') !== 'service_account') {
        return null;
    }
    if (trim((string) ($data['client_email'] ?? '')) === '' || trim((string) ($data['private_key'] ?? '')) === '') {
        return null;
    }
    return $data;
}

function psb_drive_client_email(): string
{
    $cred = psb_drive_credentials();
    return $cred ? (string) $cred['client_email'] : '';
}

function psb_drive_enabled(array $s): bool
{
    return ($s['psb_drive_enabled'] ?? '0') === '1'
        && psb_drive_folder_id_normalize((string) ($s['psb_drive_folder_id'] ?? '')) !== ''
        && psb_drive_oauth_connected();
}

/** @return array{client_id:string,client_secret:string}|null */
function psb_drive_oauth_client(): ?array
{
    $path = psb_drive_oauth_client_path();
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data)) {
        return null;
    }
    $id = trim((string) ($data['client_id'] ?? ''));
    $secret = trim((string) ($data['client_secret'] ?? ''));
    if ($id === '' || $secret === '') {
        return null;
    }
    return ['client_id' => $id, 'client_secret' => $secret];
}

/** @return array<string, mixed>|null */
function psb_drive_oauth_token(): ?array
{
    $path = psb_drive_oauth_token_path();
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : null;
}

function psb_drive_oauth_connected(): bool
{
    $token = psb_drive_oauth_token();
    return is_array($token) && trim((string) ($token['refresh_token'] ?? '')) !== '';
}

function psb_drive_oauth_email(): string
{
    $token = psb_drive_oauth_token();
    return is_array($token) ? trim((string) ($token['email'] ?? '')) : '';
}

function psb_drive_oauth_save_client(string $clientId, string $clientSecret): void
{
    $clientId = trim($clientId);
    $clientSecret = trim($clientSecret);
    if ($clientId === '' || $clientSecret === '') {
        throw new RuntimeException('Client ID dan Client Secret OAuth wajib diisi.');
    }
    $dir = BASE_PATH . '/config';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder config tidak dapat dibuat.');
    }
    $payload = json_encode([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
    ], JSON_UNESCAPED_UNICODE);
    if ($payload === false || file_put_contents(psb_drive_oauth_client_path(), $payload) === false) {
        throw new RuntimeException('Gagal menyimpan kredensial OAuth Google Drive.');
    }
}

function psb_drive_oauth_redirect_uri(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . $host . public_base_path() . '/admin/psb-drive-oauth.php';
}

function psb_drive_oauth_auth_url(): string
{
    $client = psb_drive_oauth_client();
    if ($client === null) {
        throw new RuntimeException('Simpan Client ID dan Client Secret OAuth terlebih dahulu.');
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['psb_drive_oauth_state'] = $state;
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $client['client_id'],
        'redirect_uri' => psb_drive_oauth_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'https://www.googleapis.com/auth/drive https://www.googleapis.com/auth/userinfo.email',
        'access_type' => 'offline',
        'prompt' => 'consent',
        'state' => $state,
    ]);
}

function psb_drive_oauth_exchange(string $code): void
{
    $client = psb_drive_oauth_client();
    if ($client === null) {
        throw new RuntimeException('Kredensial OAuth Google Drive belum disimpan.');
    }
    $response = psb_drive_http('POST', 'https://oauth2.googleapis.com/token', [
        'Content-Type: application/x-www-form-urlencoded',
    ], http_build_query([
        'code' => $code,
        'client_id' => $client['client_id'],
        'client_secret' => $client['client_secret'],
        'redirect_uri' => psb_drive_oauth_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]));
    $json = json_decode($response['body'], true);
    if ($response['code'] !== 200 || !is_array($json) || empty($json['access_token'])) {
        $msg = is_array($json) ? (string) ($json['error_description'] ?? $json['error'] ?? '') : '';
        throw new RuntimeException('Gagal menghubungkan akun Google.' . ($msg !== '' ? ' ' . $msg : ''));
    }
    $refresh = trim((string) ($json['refresh_token'] ?? ''));
    $old = psb_drive_oauth_token();
    if ($refresh === '' && is_array($old)) {
        $refresh = trim((string) ($old['refresh_token'] ?? ''));
    }
    if ($refresh === '') {
        throw new RuntimeException('Google tidak mengirim refresh token. Cabut akses aplikasi lalu hubungkan ulang.');
    }
    $email = '';
    $info = psb_drive_http('GET', 'https://www.googleapis.com/oauth2/v2/userinfo', [
        'Authorization: Bearer ' . $json['access_token'],
    ]);
    $user = json_decode($info['body'], true);
    if (is_array($user)) {
        $email = trim((string) ($user['email'] ?? ''));
    }
    $payload = json_encode([
        'refresh_token' => $refresh,
        'email' => $email,
        'connected_at' => date('c'),
    ], JSON_UNESCAPED_UNICODE);
    if ($payload === false || file_put_contents(psb_drive_oauth_token_path(), $payload) === false) {
        throw new RuntimeException('Gagal menyimpan token Google Drive.');
    }
}

function psb_drive_oauth_disconnect(): void
{
    $path = psb_drive_oauth_token_path();
    if (is_file($path)) {
        @unlink($path);
    }
}

function psb_drive_oauth_access_token(): string
{
    $client = psb_drive_oauth_client();
    $token = psb_drive_oauth_token();
    if ($client === null || $token === null || empty($token['refresh_token'])) {
        throw new RuntimeException('Akun Google Drive belum dihubungkan.');
    }
    $response = psb_drive_http('POST', 'https://oauth2.googleapis.com/token', [
        'Content-Type: application/x-www-form-urlencoded',
    ], http_build_query([
        'client_id' => $client['client_id'],
        'client_secret' => $client['client_secret'],
        'refresh_token' => $token['refresh_token'],
        'grant_type' => 'refresh_token',
    ]));
    $json = json_decode($response['body'], true);
    if ($response['code'] !== 200 || !is_array($json) || empty($json['access_token'])) {
        $msg = is_array($json) ? (string) ($json['error_description'] ?? $json['error'] ?? '') : '';
        throw new RuntimeException('Sesi Google Drive berakhir. Hubungkan ulang akun Google.' . ($msg !== '' ? ' ' . $msg : ''));
    }
    return (string) $json['access_token'];
}

function psb_drive_keep_local(array $s): bool
{
    return ($s['psb_drive_keep_local'] ?? '1') !== '0';
}

function psb_drive_b64url(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function psb_drive_access_token(): string
{
    static $token = null;
    static $expires = 0;
    if (is_string($token) && $token !== '' && $expires > time() + 60) {
        return $token;
    }

    if (psb_drive_oauth_connected()) {
        $token = psb_drive_oauth_access_token();
        $expires = time() + 3500;
        return $token;
    }

    $cred = psb_drive_credentials();
    if ($cred === null) {
        throw new RuntimeException('Hubungkan akun Google Drive atau unggah kunci Service Account.');
    }

    $now = time();
    $header = psb_drive_b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']) ?: '');
    $claim = psb_drive_b64url(json_encode([
        'iss' => $cred['client_email'],
        'scope' => 'https://www.googleapis.com/auth/drive',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]) ?: '');
    $unsigned = $header . '.' . $claim;
    $signature = '';
    $ok = openssl_sign($unsigned, $signature, (string) $cred['private_key'], OPENSSL_ALGO_SHA256);
    if (!$ok) {
        throw new RuntimeException('Kunci Google Drive tidak dapat dipakai untuk masuk.');
    }
    $jwt = $unsigned . '.' . psb_drive_b64url($signature);

    $response = psb_drive_http('POST', 'https://oauth2.googleapis.com/token', [
        'Content-Type: application/x-www-form-urlencoded',
    ], http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
    ]));
    $json = json_decode($response['body'], true);
    if ($response['code'] !== 200 || !is_array($json) || empty($json['access_token'])) {
        $msg = is_array($json) ? (string) ($json['error_description'] ?? $json['error'] ?? '') : '';
        throw new RuntimeException('Gagal masuk ke Google Drive.' . ($msg !== '' ? ' ' . $msg : ''));
    }

    $token = (string) $json['access_token'];
    $expires = $now + (int) ($json['expires_in'] ?? 3600);
    return $token;
}

/**
 * @param list<string> $headers
 * @return array{code:int,body:string,headers:string}
 */
function psb_drive_http(string $method, string $url, array $headers = [], ?string $body = null): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Tidak dapat menghubungi Google Drive.');
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Koneksi Google Drive gagal: ' . $err);
    }
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'code' => $code,
        'headers' => substr((string) $raw, 0, $headerSize),
        'body' => substr((string) $raw, $headerSize),
    ];
}

/** @return array<string, mixed> */
function psb_drive_api(string $method, string $path, ?array $json = null, array $query = []): array
{
    $url = 'https://www.googleapis.com/drive/v3/' . ltrim($path, '/');
    if ($query !== []) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
    }
    $headers = [
        'Authorization: Bearer ' . psb_drive_access_token(),
    ];
    $body = null;
    if ($json !== null) {
        $headers[] = 'Content-Type: application/json';
        $body = json_encode($json, JSON_UNESCAPED_UNICODE) ?: '{}';
    }
    $response = psb_drive_http($method, $url, $headers, $body);
    $decoded = json_decode($response['body'], true);
    if ($response['code'] < 200 || $response['code'] >= 300) {
        $msg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
        throw new RuntimeException('Google Drive menolak permintaan.' . ($msg !== '' ? ' ' . $msg : ' Kode ' . $response['code']));
    }
    return is_array($decoded) ? $decoded : [];
}

function psb_drive_save_credentials_upload(string $field = 'psb_drive_json'): void
{
    if (!has_file_upload($field)) {
        return;
    }
    $error = (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($error));
    }
    $tmp = (string) ($_FILES[$field]['tmp_name'] ?? '');
    $size = (int) ($_FILES[$field]['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > 100000) {
        throw new RuntimeException('File kunci Google Drive tidak valid.');
    }
    $raw = (string) file_get_contents($tmp);
    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['type'] ?? '') !== 'service_account' || empty($data['client_email']) || empty($data['private_key'])) {
        throw new RuntimeException('Unggah file JSON Service Account Google yang berisi client_email dan private_key.');
    }
    $dir = BASE_PATH . '/config';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder config tidak dapat dibuat.');
    }
    $target = psb_drive_credentials_path();
    if (!move_uploaded_file($tmp, $target) && file_put_contents($target, $raw) === false) {
        throw new RuntimeException('Gagal menyimpan file kunci Google Drive.');
    }
}

function psb_drive_delete_credentials(): void
{
    $path = psb_drive_credentials_path();
    if (is_file($path)) {
        @unlink($path);
    }
}

/** @return array{id:string,name:string} */
function psb_drive_get_folder(string $folderId): array
{
    $folderId = psb_drive_folder_id_normalize($folderId);
    if ($folderId === '') {
        throw new RuntimeException('Folder ID Google Drive belum diisi.');
    }
    $data = psb_drive_api('GET', 'files/' . rawurlencode($folderId), null, [
        'fields' => 'id,name,mimeType',
        'supportsAllDrives' => 'true',
    ]);
    if (($data['mimeType'] ?? '') !== 'application/vnd.google-apps.folder') {
        throw new RuntimeException('ID yang diisi bukan folder Google Drive.');
    }
    return [
        'id' => (string) ($data['id'] ?? $folderId),
        'name' => (string) ($data['name'] ?? 'Folder Drive'),
    ];
}

function psb_drive_create_folder(string $name, string $parentId): string
{
    $data = psb_drive_api('POST', 'files', [
        'name' => $name,
        'mimeType' => 'application/vnd.google-apps.folder',
        'parents' => [$parentId],
    ], [
        'fields' => 'id',
        'supportsAllDrives' => 'true',
    ]);
    $id = (string) ($data['id'] ?? '');
    if ($id === '') {
        throw new RuntimeException('Folder pendaftar di Google Drive gagal dibuat.');
    }
    return $id;
}

/** @return array{id:string,name:string,webViewLink:string} */
function psb_drive_upload_file(string $localPath, string $filename, string $mime, string $parentId): array
{
    if (!is_file($localPath)) {
        throw new RuntimeException('Berkas lokal tidak ditemukan untuk diunggah ke Drive.');
    }
    $boundary = 'psbdrive' . bin2hex(random_bytes(8));
    $meta = json_encode([
        'name' => $filename,
        'parents' => [$parentId],
    ], JSON_UNESCAPED_UNICODE) ?: '{}';
    $fileBytes = (string) file_get_contents($localPath);
    $body = "--{$boundary}\r\n"
        . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
        . $meta . "\r\n"
        . "--{$boundary}\r\n"
        . 'Content-Type: ' . $mime . "\r\n\r\n"
        . $fileBytes . "\r\n"
        . "--{$boundary}--";

    $response = psb_drive_http(
        'POST',
        'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true&fields=id,name,webViewLink',
        [
            'Authorization: Bearer ' . psb_drive_access_token(),
            'Content-Type: multipart/related; boundary=' . $boundary,
        ],
        $body
    );
    $decoded = json_decode($response['body'], true);
    if ($response['code'] < 200 || $response['code'] >= 300 || !is_array($decoded) || empty($decoded['id'])) {
        $msg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
        throw new RuntimeException('Gagal mengunggah berkas ke Google Drive.' . ($msg !== '' ? ' ' . $msg : ''));
    }
    return [
        'id' => (string) $decoded['id'],
        'name' => (string) ($decoded['name'] ?? $filename),
        'webViewLink' => (string) ($decoded['webViewLink'] ?? ''),
    ];
}

function psb_drive_download(string $fileId): string
{
    $fileId = trim($fileId);
    if ($fileId === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $fileId)) {
        throw new RuntimeException('ID berkas Google Drive tidak valid.');
    }
    $response = psb_drive_http(
        'GET',
        'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?alt=media&supportsAllDrives=true',
        ['Authorization: Bearer ' . psb_drive_access_token()]
    );
    if ($response['code'] < 200 || $response['code'] >= 300) {
        throw new RuntimeException('Berkas Google Drive tidak dapat dibuka.');
    }
    return $response['body'];
}

function psb_drive_trash(string $fileId): void
{
    $fileId = trim($fileId);
    if ($fileId === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $fileId)) {
        return;
    }
    try {
        psb_drive_api('PATCH', 'files/' . rawurlencode($fileId), ['trashed' => true], [
            'supportsAllDrives' => 'true',
        ]);
    } catch (Throwable $e) {
        error_log('PSB Drive trash: ' . $e->getMessage());
    }
}

/** @return array{ok:bool,message:string} */
function psb_drive_test_connection(array $s): array
{
    $folderId = psb_drive_folder_id_normalize((string) ($s['psb_drive_folder_id'] ?? ''));
    $folder = psb_drive_get_folder($folderId);
    $tmp = tempnam(sys_get_temp_dir(), 'psbdrv');
    if ($tmp === false) {
        throw new RuntimeException('Tidak dapat membuat file uji koneksi.');
    }
    file_put_contents($tmp, 'Tes koneksi PSB Nailul Muna ' . date('c'));
    try {
        $uploaded = psb_drive_upload_file($tmp, 'psb-tes-koneksi.txt', 'text/plain', $folder['id']);
        psb_drive_trash($uploaded['id']);
    } catch (Throwable $e) {
        if (str_contains($e->getMessage(), 'storage quota')) {
            throw new RuntimeException('Google menolak unggahan karena Service Account tidak punya kuota Drive pribadi. Hubungkan akun Google pemilik folder lewat tombol Hubungkan Google Drive.');
        }
        throw $e;
    } finally {
        @unlink($tmp);
    }
    return [
        'ok' => true,
        'message' => 'Terhubung ke folder Drive "' . $folder['name'] . '". Unggah uji berhasil.',
    ];
}

/**
 * @param array<string, array<string, string>> $savedDocs
 * @return array<string, array<string, string>>
 */
function psb_drive_store_pendaftar_docs(array $s, int $id, string $namaSantri, array $savedDocs): array
{
    if ($savedDocs === [] || !psb_drive_enabled($s)) {
        return $savedDocs;
    }

    $parentId = psb_drive_folder_id_normalize((string) ($s['psb_drive_folder_id'] ?? ''));
    $safeName = trim(preg_replace('/[\\\\\\/:*?"<>|]+/', ' ', $namaSantri) ?? '') ?: 'Pendaftar';
    $folderId = psb_drive_create_folder($safeName . ' - ' . $id, $parentId);
    $keepLocal = psb_drive_keep_local($s);

    foreach ($savedDocs as $key => $file) {
        $local = psb_formulir_file_path((string) ($file['path'] ?? ''));
        if ($local === null) {
            continue;
        }
        $ext = pathinfo($local, PATHINFO_EXTENSION) ?: 'bin';
        $label = preg_replace('/[\\\\\\/:*?"<>|]+/', ' ', (string) ($file['name'] ?? $key)) ?: $key;
        $driveName = $key . '-' . $label;
        if (!str_contains(strtolower($driveName), '.' . strtolower($ext))) {
            $driveName .= '.' . $ext;
        }
        $uploaded = psb_drive_upload_file($local, $driveName, (string) ($file['mime'] ?? 'application/octet-stream'), $folderId);
        $savedDocs[$key]['drive_id'] = $uploaded['id'];
        $savedDocs[$key]['drive_folder_id'] = $folderId;
        $savedDocs[$key]['drive_link'] = $uploaded['webViewLink'];
        if (!$keepLocal) {
            @unlink($local);
            $savedDocs[$key]['path'] = '';
        }
    }

    if (!$keepLocal) {
        psb_formulir_delete_files($id);
    }

    return $savedDocs;
}

function psb_drive_delete_saved_docs(array $savedDocs): void
{
    $folders = [];
    foreach ($savedDocs as $file) {
        $folderId = (string) ($file['drive_folder_id'] ?? '');
        if ($folderId !== '') {
            $folders[$folderId] = true;
        } elseif (!empty($file['drive_id'])) {
            psb_drive_trash((string) $file['drive_id']);
        }
    }
    foreach (array_keys($folders) as $folderId) {
        psb_drive_trash((string) $folderId);
    }
}

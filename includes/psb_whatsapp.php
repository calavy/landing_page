<?php
declare(strict_types=1);

function psb_wa_normalize_phone(string $phone): string
{
    $phone = preg_replace('/\D+/', '', $phone) ?? '';
    if ($phone === '') {
        return '';
    }
    if (str_starts_with($phone, '0')) {
        $phone = '62' . substr($phone, 1);
    }
    return $phone;
}

/** @return list<string> */
function psb_wa_recipient_list(string $raw): array
{
    $out = [];
    foreach (preg_split('/\R+/', $raw) ?: [] as $line) {
        $phone = psb_wa_normalize_phone(trim($line));
        if ($phone !== '' && !in_array($phone, $out, true)) {
            $out[] = $phone;
        }
    }
    return $out;
}

function psb_wa_format_tanggal(?string $createdAt): string
{
    $ts = $createdAt ? strtotime($createdAt) : false;
    if ($ts === false) {
        $ts = time();
    }
    return date('d-m-Y H:i', $ts);
}

function psb_wa_default_template(string $jenis): string
{
    if ($jenis === 'pendaftar') {
        return implode("\n", [
            'Pendaftaran Santri Baru berhasil.',
            'Nama santri: {nama_santri}',
            'Umur: {umur}',
            'Jenjang pendidikan: {jenjang}',
            'Alamat: {alamat}',
            'Nama orang tua: {nama_orang_tua}',
            'Tanggal daftar: {tanggal_daftar}',
            'Panitia akan menghubungi Anda melalui WhatsApp ini.',
        ]);
    }
    return implode("\n", [
        'Pendaftaran Santri Baru',
        'Nama santri: {nama_santri}',
        'Umur: {umur}',
        'Jenjang pendidikan: {jenjang}',
        'Alamat: {alamat}',
        'Nama orang tua: {nama_orang_tua}',
        'No. WA: {no_wa}',
        'Tanggal daftar: {tanggal_daftar}',
    ]);
}

function psb_wa_template(array $settings, string $jenis): string
{
    $key = $jenis === 'pendaftar' ? 'psb_wa_template_pendaftar' : 'psb_wa_template_panitia';
    $template = trim((string) ($settings[$key] ?? ''));
    return $template !== '' ? $template : psb_wa_default_template($jenis);
}

/** @param array<string, mixed> $row */
function psb_wa_message(array $row, string $template = ''): string
{
    $umur = isset($row['umur']) && $row['umur'] !== null && $row['umur'] !== ''
        ? (string) $row['umur'] . ' tahun'
        : '-';
    $alamat = trim((string) ($row['alamat'] ?? ''));
    if (trim($template) === '') {
        $template = psb_wa_default_template('panitia');
    }
    $map = [
        '{nama_santri}' => trim((string) ($row['nama_santri'] ?? '-')) ?: '-',
        '{umur}' => $umur,
        '{jenjang}' => trim((string) ($row['jenjang'] ?? '-')) ?: '-',
        '{alamat}' => $alamat !== '' ? $alamat : '-',
        '{nama_orang_tua}' => trim((string) ($row['nama_wali'] ?? '-')) ?: '-',
        '{tanggal_daftar}' => psb_wa_format_tanggal(isset($row['created_at']) ? (string) $row['created_at'] : null),
        '{no_wa}' => trim((string) ($row['no_wa'] ?? '-')) ?: '-',
    ];
    return strtr($template, $map);
}

function psb_wa_send_fonnte(string $token, string $phone, string $message): bool
{
    if ($token === '' || $phone === '' || !function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'target' => $phone,
            'message' => $message,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . $token,
        ],
    ]);
    $body = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $decoded = json_decode((string) $body, true);
    $apiOk = !is_array($decoded) || !array_key_exists('status', $decoded) || $decoded['status'] === true || $decoded['status'] === 'true';
    $ok = $http >= 200 && $http < 300 && $apiOk;
    if (!$ok) {
        error_log('PSB Fonnte gagal ke ' . $phone . ' HTTP ' . $http . ' ' . $err . ' ' . (string) $body);
    }
    return $ok;
}

/** @param array<string, mixed> $row */
function psb_notify_pendaftaran(array $settings, array $row): void
{
    if (($settings['psb_wa_enabled'] ?? '0') !== '1') {
        return;
    }
    $token = trim((string) ($settings['psb_fonnte_token'] ?? ''));
    if ($token === '') {
        error_log('PSB Fonnte dilewati: token kosong.');
        return;
    }

    $pesanPanitia = psb_wa_message($row, psb_wa_template($settings, 'panitia'));
    $pesanPendaftar = psb_wa_message($row, psb_wa_template($settings, 'pendaftar'));
    $targets = psb_wa_recipient_list((string) ($settings['psb_wa_recipients'] ?? ''));
    $pendaftar = psb_wa_normalize_phone((string) ($row['no_wa'] ?? ''));
    $kirimPendaftar = ($settings['psb_wa_notify_pendaftar'] ?? '1') === '1' && $pendaftar !== '';
    if ($targets === [] && !$kirimPendaftar) {
        error_log('PSB Fonnte dilewati: tidak ada nomor penerima.');
        return;
    }
    foreach ($targets as $phone) {
        psb_wa_send_fonnte($token, $phone, $pesanPanitia);
    }
    if ($kirimPendaftar && !in_array($pendaftar, $targets, true)) {
        psb_wa_send_fonnte($token, $pendaftar, $pesanPendaftar);
    }
}

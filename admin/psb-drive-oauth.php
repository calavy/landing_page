<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

if (isset($_GET['putus']) && verify_csrf($_GET['token'] ?? '')) {
    psb_drive_oauth_disconnect();
    content()->saveSettings(['psb_drive_enabled' => '0']);
    flash('success', 'Hubungan akun Google Drive diputus.');
    redirect('settings-psb.php#drive');
}

if (isset($_GET['mulai'])) {
    try {
        redirect(psb_drive_oauth_auth_url());
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect('settings-psb.php#drive');
    }
}

$state = (string) ($_GET['state'] ?? '');
$code = (string) ($_GET['code'] ?? '');
$error = (string) ($_GET['error'] ?? '');

if ($error !== '') {
    flash('error', 'Izin Google Drive dibatalkan.');
    redirect('settings-psb.php#drive');
}

if ($code === '' || $state === '' || !hash_equals((string) ($_SESSION['psb_drive_oauth_state'] ?? ''), $state)) {
    flash('error', 'Sesi hubungkan Google Drive tidak valid. Coba lagi.');
    redirect('settings-psb.php#drive');
}

unset($_SESSION['psb_drive_oauth_state']);

try {
    psb_drive_oauth_exchange($code);
    flash('success', 'Akun Google Drive terhubung' . (psb_drive_oauth_email() !== '' ? ' sebagai ' . psb_drive_oauth_email() : '') . '.');
} catch (Throwable $e) {
    flash('error', $e->getMessage());
}
redirect('settings-psb.php#drive');

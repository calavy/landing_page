<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

content()->ensurePsbTables();

$id = (int) ($_GET['id'] ?? 0);
$key = psb_formulir_doc_key((string) ($_GET['doc'] ?? ''));
$row = $id > 0 ? content()->getPsbMinat($id) : null;
if (!$row || $key === '') {
    flash('error', 'Dokumen tidak ditemukan.');
    redirect('psb-pendaftar.php');
}

$docs = psb_formulir_saved_docs(isset($row['dokumen']) ? (string) $row['dokumen'] : null);
$file = $docs[$key] ?? null;
if (!$file) {
    flash('error', 'Berkas dokumen tidak ditemukan.');
    redirect('psb-pendaftar.php');
}

$downloadName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $file['name']) ?: ($key . '.bin');
$mime = $file['mime'] !== '' ? $file['mime'] : 'application/octet-stream';
$bytes = null;
$path = $file['path'] !== '' ? psb_formulir_file_path($file['path']) : null;

if ($path) {
    $bytes = (string) file_get_contents($path);
} elseif ($file['drive_id'] !== '') {
    try {
        $bytes = psb_drive_download($file['drive_id']);
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect('psb-pendaftar.php');
    }
}

if ($bytes === null) {
    flash('error', 'Berkas dokumen tidak ditemukan.');
    redirect('psb-pendaftar.php');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) strlen($bytes));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
echo $bytes;
exit;

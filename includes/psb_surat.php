<?php
declare(strict_types=1);

function psb_surat_font(bool $bold = false): string
{
    $file = $bold ? 'C:\\Windows\\Fonts\\arialbd.ttf' : 'C:\\Windows\\Fonts\\arial.ttf';
    if (is_file($file)) {
        return $file;
    }
    return $bold ? 'C:\\Windows\\Fonts\\ARIALUNI.TTF' : 'C:\\Windows\\Fonts\\arial.ttf';
}

/** @return list<string> */
function psb_surat_wrap(string $text, string $font, int $size, int $maxWidth): array
{
    $words = preg_split('/\s+/', trim($text)) ?: [];
    $lines = [];
    $current = '';
    foreach ($words as $word) {
        $try = $current === '' ? $word : $current . ' ' . $word;
        $box = imagettfbbox($size, 0, $font, $try);
        $width = abs(($box[2] ?? 0) - ($box[0] ?? 0));
        if ($width > $maxWidth && $current !== '') {
            $lines[] = $current;
            $current = $word;
        } else {
            $current = $try;
        }
    }
    if ($current !== '') {
        $lines[] = $current;
    }
    return $lines !== [] ? $lines : ['-'];
}

/** @param array<string, mixed> $row */
function psb_surat_jpeg(array $row, array $settings): string
{
    $w = 1240;
    $h = 1754;
    $im = imagecreatetruecolor($w, $h);
    $white = imagecolorallocate($im, 255, 255, 255);
    $navy = imagecolorallocate($im, 12, 31, 61);
    $gold = imagecolorallocate($im, 180, 140, 40);
    $muted = imagecolorallocate($im, 70, 80, 96);
    imagefilledrectangle($im, 0, 0, $w, $h, $white);
    imagefilledrectangle($im, 0, 0, $w, 28, $navy);
    imagefilledrectangle($im, 0, $h - 28, $w, $h, $navy);
    imagerectangle($im, 48, 48, $w - 49, $h - 49, $gold);

    $regular = psb_surat_font(false);
    $bold = psb_surat_font(true);
    $site = trim((string) ($settings['site_name'] ?? 'A.P.I Nailul Muna'));

    imagettftext($im, 28, 0, 90, 130, $navy, $bold, $site);
    imagettftext($im, 16, 0, 90, 168, $muted, $regular, 'Pondok Pesantren — Penerimaan Santri Baru');
    imageline($im, 90, 196, $w - 90, 196, $gold);

    imagettftext($im, 26, 0, 90, 260, $navy, $bold, 'SURAT KETERANGAN DITERIMA');
    imagettftext($im, 15, 0, 90, 300, $muted, $regular, 'Nomor: PSB/' . str_pad((string) ($row['id'] ?? '0'), 4, '0', STR_PAD_LEFT) . '/' . date('Y'));

    $intro = 'Dengan ini menerangkan bahwa calon santri berikut telah diterima sebagai santri di ' . $site . '.';
    $y = 360;
    foreach (psb_surat_wrap($intro, $regular, 16, $w - 180) as $line) {
        imagettftext($im, 16, 0, 90, $y, $navy, $regular, $line);
        $y += 32;
    }

    $fields = [
        'Nama santri' => (string) ($row['nama_santri'] ?? '-'),
        'Umur' => isset($row['umur']) && $row['umur'] !== '' && $row['umur'] !== null ? (string) $row['umur'] . ' tahun' : '-',
        'Jenjang pendidikan' => (string) ($row['jenjang'] ?? '-'),
        'Alamat' => trim((string) ($row['alamat'] ?? '')) !== '' ? (string) $row['alamat'] : '-',
        'Nama orang tua' => (string) ($row['nama_wali'] ?? '-'),
        'Tanggal daftar' => psb_wa_format_tanggal((string) ($row['created_at'] ?? '')),
        'Tanggal diterima' => !empty($row['diterima_at']) ? psb_wa_format_tanggal((string) $row['diterima_at']) : date('d-m-Y H:i'),
        'Status' => 'Diterima',
    ];

    $y += 24;
    foreach ($fields as $label => $value) {
        imagettftext($im, 15, 0, 90, $y, $muted, $regular, $label);
        $lines = psb_surat_wrap($value, $bold, 16, 700);
        foreach ($lines as $i => $line) {
            imagettftext($im, 16, 0, 380, $y + ($i * 28), $navy, $bold, $line);
        }
        $y += max(42, count($lines) * 28 + 14);
    }

    $y += 30;
    $note = 'Surat ini menjadi bukti bahwa santri tersebut sudah diterima. Simpan dokumen ini untuk keperluan daftar ulang.';
    foreach (psb_surat_wrap($note, $regular, 15, $w - 180) as $line) {
        imagettftext($im, 15, 0, 90, $y, $navy, $regular, $line);
        $y += 28;
    }

    imagettftext($im, 15, 0, 780, 1480, $navy, $regular, 'Muntilan, ' . date('d-m-Y'));
    imagettftext($im, 15, 0, 780, 1512, $navy, $regular, 'Panitia PSB');
    imagettftext($im, 15, 0, 780, 1640, $navy, $bold, $site);

    ob_start();
    imagejpeg($im, null, 90);
    $jpeg = (string) ob_get_clean();
    imagedestroy($im);
    return $jpeg;
}

function psb_pdf_from_jpeg(string $jpeg, int $imgW, int $imgH): string
{
    $pageW = 595;
    $pageH = 842;
    $objects = [];
    $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageW . ' ' . $pageH . '] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>';
    $objects[] = '<< /Type /XObject /Subtype /Image /Width ' . $imgW . ' /Height ' . $imgH . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($jpeg) . " >>\nstream\n" . $jpeg . "\nendstream";
    $content = 'q ' . $pageW . ' 0 0 ' . $pageH . ' 0 0 cm /Im0 Do Q';
    $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $i => $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $obj . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xref . "\n%%EOF";
    return $pdf;
}

/** @param array<string, mixed> $row */
function psb_download_surat_pdf(array $row, array $settings): never
{
    $jpeg = psb_surat_jpeg($row, $settings);
    $info = getimagesizefromstring($jpeg);
    $pdf = psb_pdf_from_jpeg($jpeg, (int) ($info[0] ?? 1240), (int) ($info[1] ?? 1754));
    $slug = preg_replace('/[^a-z0-9]+/i', '-', (string) ($row['nama_santri'] ?? 'santri')) ?: 'santri';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="surat-diterima-' . strtolower($slug) . '.pdf"');
    header('Content-Length: ' . (string) strlen($pdf));
    echo $pdf;
    exit;
}

<?php
declare(strict_types=1);

/** @param list<array<string, mixed>> $rows */
function psb_export_rows(array $rows): array
{
    $out = [[
        'Tanggal daftar',
        'Tanggal diterima',
        'Nama santri',
        'Umur',
        'Jenjang pendidikan',
        'Alamat',
        'Nama orang tua',
        'WhatsApp',
        'Status',
    ]];
    foreach ($rows as $row) {
        $out[] = [
            psb_wa_format_tanggal((string) ($row['created_at'] ?? '')),
            !empty($row['diterima_at']) ? psb_wa_format_tanggal((string) $row['diterima_at']) : '-',
            (string) ($row['nama_santri'] ?? ''),
            (string) ($row['umur'] ?? ''),
            (string) ($row['jenjang'] ?? ''),
            (string) ($row['alamat'] ?? ''),
            (string) ($row['nama_wali'] ?? ''),
            (string) ($row['no_wa'] ?? ''),
            (($row['status'] ?? '') === 'diterima') ? 'Diterima' : 'Daftar',
        ];
    }
    return $out;
}

/** @param list<array<string, mixed>> $rows */
function psb_download_csv(array $rows, string $filename): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach (psb_export_rows($rows) as $line) {
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

function psb_xlsx_col(int $index): string
{
    $name = '';
    $n = $index + 1;
    while ($n > 0) {
        $n--;
        $name = chr(65 + ($n % 26)) . $name;
        $n = intdiv($n, 26);
    }
    return $name;
}

function psb_xlsx_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** @param list<array<string, mixed>> $rows */
function psb_download_xlsx(array $rows, string $filename): never
{
    $sheetRows = psb_export_rows($rows);
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach ($sheetRows as $r => $cols) {
        $sheet .= '<row r="' . ($r + 1) . '">';
        foreach ($cols as $c => $value) {
            $cell = psb_xlsx_col($c) . ($r + 1);
            $sheet .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . psb_xlsx_escape((string) $value) . '</t></is></c>';
        }
        $sheet .= '</row>';
    }
    $sheet .= '</sheetData></worksheet>';

    $tmp = tempnam(sys_get_temp_dir(), 'psbxl');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Santri diterima" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string) filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

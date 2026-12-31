<?php
declare(strict_types=1);

function psb_defaults(): array
{
    return [
        'psb_header_tag' => 'Penerimaan Santri Baru',
        'psb_hero_kicker' => 'Penerimaan Santri Baru',
        'psb_hero_title' => 'Mondok, ngaji, dan siap hadapi masa depan.',
        'psb_hero_lead' => 'Kenali program dan fasilitas pondok, lalu daftar secara online.',
        'psb_cta_form_title' => 'Isi formulir pendaftaran',
        'psb_cta_form_text' => 'Formulir tidak ditampilkan di halaman ini. Buka halaman formulir untuk mengisi data.',
        'psb_cta_form_btn' => 'Isi formulir',
        'psb_cta_biaya_title' => 'Informasi biaya',
        'psb_cta_biaya_text' => 'Rincian nominal tidak ditampilkan di sini. Buka halaman informasi biaya.',
        'psb_cta_biaya_btn' => 'Lihat informasi biaya',
        'psb_program_kicker' => 'Kegiatan santri',
        'psb_program_title' => 'Program',
        'psb_kajian_title' => 'Program kajian',
        'psb_kajian_items' => "Kajian kitab kuning\nPembelajaran umum\nJamaah\nMujahadah\nTahsinul Khot\nBandongan bacaan Al-Qur'an",
        'psb_ekstra_title' => 'Ekstrakurikuler',
        'psb_ekstra_items' => "Khithobah (Latihan MC, Qiro'ah, Ro'is Tahlil, Sambutan-Sambutan, da'i)\nBahsul Masail\nQiro'ah\nRabbana\nPencak Silat (Pagar Nusa)\nKemasyarakatan (Mulai dari praktik walimatul hamli sampai Talqin Mayit)",
        'psb_sarana_kicker' => 'Fasilitas pesantren',
        'psb_sarana_title' => 'Sarana Pendukung Pendidikan',
        'psb_sarana_items' => "Masjid & Musholla\nPerpustakaan\nLaboratorium Komputer\nAsrama Santri\nRuang Tahfidz\nLapangan Olahraga",
        'psb_galeri_kicker' => 'Foto pondok',
        'psb_galeri_title' => 'Galeri',
        'psb_galeri_lead' => 'Kegiatan santri dan fasilitas pondok dalam satu galeri.',
        'psb_galeri_empty' => 'Belum ada foto. Tambahkan foto kegiatan atau fasilitas di panel admin.',
        'psb_visi_kicker' => 'Arah pondok',
        'psb_visi_title' => 'Visi & misi',
        'psb_kontak_kicker' => 'Hubungi kami',
        'psb_kontak_title' => 'Kontak & info',
        'psb_footer_text' => 'A.P.I Nailul Muna, Muntilan — PSB Online',
        'psb_color_navy' => '#0c1f3d',
        'psb_color_gold' => '#c9a227',
        'psb_color_cream' => '#f7f6f1',
        'psb_hero_height' => '420',
        'psb_hero_scale' => '100',
        'psb_hero_align' => 'center',
        'psb_hero_position' => 'bottom',
        'psb_hero_x' => '50',
        'psb_hero_y' => '100',
        'psb_hero_bg_mode' => 'solid',
        'psb_hero_image_putri' => '',
        'psb_hero_bg_image' => '',
        'psb_hero_overlay' => '45',
        'psb_hero_slides' => '',
        'psb_hero_interval' => '6',
        'psb_hero_vh' => '75',
        'psb_hero_santri_pct' => '70',
        'psb_hero_focus' => 'tengah',
        'psb_color_grad_from' => '#0c1f3d',
        'psb_color_grad_to' => '#1d4e89',
        'psb_grad_angle' => '160',
    ];
}

function psb_hex_color(array $s, string $key): string
{
    $value = strtolower(trim((string) ($s[$key] ?? '')));
    if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
        return $value;
    }
    $defaults = psb_defaults();
    return (string) ($defaults[$key] ?? '#0c1f3d');
}

function psb_lighten_hex(string $hex, float $amount = 0.72): string
{
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $r = (int) round($r + (255 - $r) * $amount);
    $g = (int) round($g + (255 - $g) * $amount);
    $b = (int) round($b + (255 - $b) * $amount);
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

function psb_hero_putri_image(array $s): string
{
    $custom = trim((string) ($s['psb_hero_image_putri'] ?? ''));
    if ($custom !== '') {
        return asset_url($custom);
    }
    return asset_url('assets/santri-putri.png');
}

function psb_hero_height(array $s): int
{
    $height = (int) ($s['psb_hero_height'] ?? 0);
    if ($height < 240) {
        return 420;
    }
    return max(240, min(640, $height));
}

function psb_hero_scale(array $s): int
{
    $scale = (int) ($s['psb_hero_scale'] ?? 100);
    if ($scale < 70 || $scale > 140) {
        return 100;
    }
    return $scale;
}

function psb_hero_display_height(array $s): int
{
    $height = (int) round(psb_hero_height($s) * psb_hero_scale($s) / 100);
    return max(240, min(640, $height));
}

function psb_hero_choice(array $s, string $key, array $allowed, string $fallback): string
{
    $value = (string) ($s[$key] ?? '');
    return in_array($value, $allowed, true) ? $value : $fallback;
}

function psb_hero_axis(array $s, string $axis): int
{
    $key = $axis === 'y' ? 'psb_hero_y' : 'psb_hero_x';
    if (isset($s[$key]) && is_numeric($s[$key])) {
        return max(0, min(100, (int) $s[$key]));
    }
    if ($axis === 'y') {
        return match (psb_hero_choice($s, 'psb_hero_position', ['top', 'center', 'bottom'], 'bottom')) {
            'top' => 0,
            'center' => 50,
            default => 100,
        };
    }
    return match (psb_hero_choice($s, 'psb_hero_align', ['left', 'center', 'right'], 'center')) {
        'left' => 0,
        'right' => 100,
        default => 50,
    };
}

function psb_hero_bg_mode(array $s): string
{
    $mode = (string) ($s['psb_hero_bg_mode'] ?? '');
    return in_array($mode, ['solid', 'gradient', 'photo'], true) ? $mode : 'solid';
}

function psb_hero_overlay(array $s): int
{
    $overlay = (int) ($s['psb_hero_overlay'] ?? 45);
    return max(0, min(80, $overlay));
}

function psb_css_url(string $url): string
{
    $url = str_replace(['\\', '"', "'", '(', ')'], ['\\\\', '\\"', "\\'", '\\(', '\\)'], $url);
    return 'url("' . $url . '")';
}

function psb_grad_angle(array $s): int
{
    $angle = (int) ($s['psb_grad_angle'] ?? 160);
    return max(0, min(360, $angle));
}

function psb_hero_bg(array $s): string
{
    $navy = function_exists('psb_theme_hex') ? psb_theme_hex($s, 'psb_theme_primary') : psb_hex_color($s, 'psb_color_navy');
    $mode = psb_hero_bg_mode($s);
    $image = asset_url($s['psb_hero_bg_image'] ?? '');
    if ($mode === 'photo' && $image !== '') {
        $alpha = psb_hero_overlay($s) / 100;
        $overlay = function_exists('psb_hex_rgba') ? psb_hex_rgba($navy, $alpha) : $navy;
        return 'linear-gradient(' . $overlay . ', ' . $overlay . '), ' . psb_css_url($image);
    }
    if ($mode !== 'gradient') {
        return $navy;
    }
    $from = psb_hex_color($s, 'psb_color_grad_from');
    $to = psb_hex_color($s, 'psb_color_grad_to');
    return 'linear-gradient(' . psb_grad_angle($s) . 'deg, ' . $from . ', ' . $to . ')';
}

function psb_val(array $s, string $key): string
{
    $v = trim((string) ($s[$key] ?? ''));
    if ($v !== '') {
        return $v;
    }
    $defaults = psb_defaults();
    return (string) ($defaults[$key] ?? '');
}

/** @return list<string> */
function psb_lines(array $s, string $key): array
{
    $out = [];
    foreach (preg_split('/\R/u', psb_val($s, $key)) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

function psb_biaya_hex(string $color, string $fallback = '#337048'): string
{
    $color = strtolower(trim($color));
    return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : $fallback;
}

function psb_biaya_role(array $group): string
{
    $role = strtolower(trim((string) ($group['role'] ?? '')));
    if ($role === 'jenjang' || $role === 'umum') {
        return $role;
    }
    $title = strtoupper((string) ($group['title'] ?? ''));
    if (str_contains($title, 'PENDAFTARAN') || str_contains($title, 'PONDOK')) {
        return 'umum';
    }
    return 'jenjang';
}

/** @return list<array{title:string,color:string,visible:bool,role:string,items:list<array{name:string,detail:string,visible:bool}>}> */
function psb_biaya_default_groups(array $s): array
{
    return [
        [
            'title' => 'PENDAFTARAN PONDOK',
            'color' => '#337048',
            'visible' => true,
            'role' => 'umum',
            'items' => [
                ['name' => 'Pendaftaran Pondok', 'detail' => 'Rp150.000', 'visible' => true],
                ['name' => 'Bangunan', 'detail' => 'Rp200.000', 'visible' => true],
                ['name' => 'Seragam', 'detail' => 'Rp350.000', 'visible' => true],
                ['name' => 'Uang Pokok Koperasi', 'detail' => 'Rp100.000', 'visible' => true],
                ['name' => 'Rak & Almari', 'detail' => 'Rp700.000', 'visible' => true],
                ['name' => 'LKS', 'detail' => 'Rp150.000', 'visible' => true],
                ['name' => 'HIS', 'detail' => 'Rp150.000', 'visible' => true],
                ['name' => 'Raport', 'detail' => 'Rp55.000', 'visible' => true],
                ['name' => 'KIS (Kartu Identitas Santri)', 'detail' => 'Rp15.000', 'visible' => true],
            ],
        ],
        [
            'title' => 'Tafaqquh',
            'color' => '#337048',
            'visible' => true,
            'role' => 'jenjang',
            'items' => [
                ['name' => 'Uang makan @2x Makan', 'detail' => 'Rp220.000', 'visible' => true],
                ['name' => 'SPP', 'detail' => 'Rp200.000', 'visible' => true],
                ['name' => 'Uang jajan', 'detail' => 'Rp300.000', 'visible' => true],
            ],
        ],
        [
            'title' => 'Wustho',
            'color' => '#c9a227',
            'visible' => true,
            'role' => 'jenjang',
            'items' => [
                ['name' => 'Uang makan @2x Makan', 'detail' => 'Rp220.000', 'visible' => true],
                ['name' => 'SPP', 'detail' => 'Rp210.000', 'visible' => true],
                ['name' => 'Uang jajan', 'detail' => 'Rp300.000', 'visible' => true],
            ],
        ],
        [
            'title' => 'Ulya',
            'color' => '#1f6b45',
            'visible' => true,
            'role' => 'jenjang',
            'items' => [
                ['name' => 'Uang makan @2x Makan', 'detail' => 'Rp220.000', 'visible' => true],
                ['name' => 'SPP', 'detail' => 'Rp220.000', 'visible' => true],
                ['name' => 'Uang jajan', 'detail' => 'Rp300.000', 'visible' => true],
            ],
        ],
    ];
}

function psb_biaya_parse_amount(string $detail): ?int
{
    $digits = preg_replace('/[^\d]/', '', $detail);
    if ($digits === null || $digits === '') {
        return null;
    }
    return (int) $digits;
}

function psb_biaya_format_rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

/** @param list<array{name:string,detail:string,visible:bool}> $items */
function psb_biaya_group_total(array $items): ?int
{
    $total = 0;
    $found = false;
    foreach ($items as $item) {
        $amount = psb_biaya_parse_amount((string) ($item['detail'] ?? ''));
        if ($amount === null) {
            continue;
        }
        $total += $amount;
        $found = true;
    }
    return $found ? $total : null;
}

/** @param list<array{title:string,color:string,visible:bool,role?:string,items:list<array{name:string,detail:string,visible:bool}>}> $groups */
function psb_biaya_shared_total(array $groups): int
{
    $total = 0;
    foreach ($groups as $group) {
        if (empty($group['visible']) || psb_biaya_role($group) !== 'umum') {
            continue;
        }
        $items = array_values(array_filter(
            $group['items'],
            static fn(array $item): bool => !empty($item['visible'])
        ));
        $total += psb_biaya_group_total($items) ?? 0;
    }
    return $total;
}

/**
 * @param list<array{title:string,color:string,visible:bool,role?:string,items:list<array{name:string,detail:string,visible:bool}>}> $groups
 * @return list<array{title:string,color:string,monthly:int,total:int}>
 */
function psb_biaya_jenjang_totals(array $groups): array
{
    $shared = psb_biaya_shared_total($groups);
    $out = [];
    foreach ($groups as $group) {
        if (empty($group['visible']) || psb_biaya_role($group) !== 'jenjang') {
            continue;
        }
        $items = array_values(array_filter(
            $group['items'],
            static fn(array $item): bool => !empty($item['visible'])
        ));
        if ($items === []) {
            continue;
        }
        $monthly = psb_biaya_group_total($items) ?? 0;
        $out[] = [
            'title' => (string) $group['title'],
            'color' => psb_biaya_hex((string) ($group['color'] ?? '')),
            'monthly' => $monthly,
            'total' => $shared + $monthly,
        ];
    }
    return $out;
}

/**
 * @param mixed $raw
 * @return list<array{title:string,color:string,visible:bool,items:list<array{name:string,detail:string,visible:bool}>}>
 */
function psb_biaya_normalize_groups($raw): array
{
    if (!is_array($raw)) {
        return [];
    }

    $groups = [];
    foreach ($raw as $group) {
        if (!is_array($group)) {
            continue;
        }
        $items = [];
        foreach (($group['items'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            $detail = trim((string) ($item['detail'] ?? ''));
            if ($name === '' && $detail === '') {
                continue;
            }
            $items[] = [
                'name' => $name !== '' ? $name : 'Item',
                'detail' => $detail,
                'visible' => !empty($item['visible']),
            ];
        }
        $title = trim((string) ($group['title'] ?? ''));
        if ($title === '' && $items === []) {
            continue;
        }
        $normalized = [
            'title' => $title !== '' ? $title : 'Bagian biaya',
            'color' => psb_biaya_hex((string) ($group['color'] ?? '')),
            'visible' => !empty($group['visible']),
            'role' => psb_biaya_role(['role' => (string) ($group['role'] ?? ''), 'title' => $title !== '' ? $title : 'Bagian biaya']),
            'items' => $items,
        ];
        $groups[] = $normalized;
    }

    return $groups;
}

/** @return list<array{title:string,color:string,visible:bool,items:list<array{name:string,detail:string,visible:bool}>}> */
function psb_biaya_groups(array $s): array
{
    $raw = trim((string) ($s['psb_biaya_groups'] ?? ''));
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        $groups = psb_biaya_normalize_groups($decoded);
        if ($groups !== []) {
            return $groups;
        }
    }

    return psb_biaya_default_groups($s);
}

/** @return list<array{title:string,color:string,visible:bool,items:list<array{name:string,detail:string,visible:bool}>}> */
function psb_biaya_groups_from_post(array $post): array
{
    return psb_biaya_normalize_groups($post['biaya_groups'] ?? []);
}

/** @param list<array{title:string,color:string,visible:bool,items:list<array{name:string,detail:string,visible:bool}>}> $groups */
function psb_biaya_groups_json(array $groups): string
{
    return (string) json_encode(array_values($groups), JSON_UNESCAPED_UNICODE);
}

function psb_hero_int(array $s, string $key, int $min, int $max, int $fallback): int
{
    $raw = trim((string) ($s[$key] ?? ''));
    if ($raw === '' || !preg_match('/^-?\d+$/', $raw)) {
        return $fallback;
    }
    $value = (int) $raw;
    if ($value < $min || $value > $max) {
        return $fallback;
    }
    return $value;
}

function psb_hero_interval(array $s): int
{
    return psb_hero_int($s, 'psb_hero_interval', 4, 10, 6);
}

function psb_hero_vh(array $s): int
{
    return psb_hero_int($s, 'psb_hero_vh', 55, 90, 75);
}

function psb_hero_santri_pct(array $s): int
{
    return psb_hero_int($s, 'psb_hero_santri_pct', 50, 85, 70);
}

function psb_hero_focus(array $s): string
{
    $focus = (string) ($s['psb_hero_focus'] ?? 'tengah');
    return in_array($focus, ['atas', 'tengah', 'bawah'], true) ? $focus : 'tengah';
}

function psb_hero_focus_css(array $s): string
{
    return match (psb_hero_focus($s)) {
        'atas' => 'center top',
        'bawah' => 'center bottom',
        default => 'center center',
    };
}

/** @return list<array{path:string}> */
function psb_hero_default_slides(): array
{
    $slides = [];
    $candidates = [
        'images/hero-asrama.jpg',
        'images/kelas.jpg',
        'images/lab.jpg',
        'images/acara.jpg',
        'images/asrama.jpg',
        'images/hero-bangunan.jpg',
        'images/bangunan.jpg',
        'images/bangunan.jpeg',
        'images/bangunan.png',
        'images/bangunan.webp',
    ];
    foreach ($candidates as $file) {
        if (is_file(BASE_PATH . '/' . $file)) {
            $slides[] = ['path' => $file];
        }
    }
    return $slides;
}

/**
 * @param list<array{path:string}> $base
 * @param list<array{path:string}> $extra
 * @return list<array{path:string}>
 */
function psb_hero_merge_slides(array $base, array $extra): array
{
    $seen = [];
    $slides = [];
    foreach (array_merge($base, $extra) as $slide) {
        $path = trim((string) ($slide['path'] ?? ''));
        if ($path === '' || isset($seen[$path])) {
            continue;
        }
        $seen[$path] = true;
        $slides[] = ['path' => $path];
    }
    return $slides;
}

/** @return list<array{path:string}> */
function psb_hero_slides(array $s): array
{
    $raw = trim((string) ($s['psb_hero_slides'] ?? ''));
    if ($raw === '') {
        return psb_hero_default_slides();
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return psb_hero_default_slides();
    }
    $slides = [];
    foreach ($decoded as $row) {
        $path = trim((string) (is_array($row) ? ($row['path'] ?? '') : $row));
        if ($path === '' || preg_match('#^https?://#i', $path) || str_contains($path, '..')) {
            continue;
        }
        $slides[] = ['path' => $path];
    }
    return $slides;
}

/** @return list<array{path:string}> */
function psb_hero_public_slides(array $s): array
{
    $slides = psb_hero_slides($s);
    if (count($slides) >= 2) {
        return $slides;
    }
    return psb_hero_merge_slides($slides, psb_hero_default_slides());
}

function psb_hero_slide_url(string $path): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if ($path !== '' && is_file(BASE_PATH . '/' . $path)) {
        return public_url($path);
    }
    return asset_url($path);
}

function psb_hero_slide_is_upload(string $path): bool
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    return str_starts_with($path, 'images/img_');
}

function psb_hero_banner_style(array $s): string
{
    return '--tinggi-hero: ' . psb_hero_vh($s) . 'vh'
        . '; --psb-hero-vh: ' . psb_hero_vh($s) . 'vh'
        . '; --psb-santri-h: ' . psb_hero_santri_pct($s) . '%'
        . '; --psb-hero-focus: ' . psb_hero_focus_css($s);
}

function psb_hero_root_style(array $s): string
{
    return '--tinggi-hero:' . psb_hero_vh($s) . 'vh'
        . ';--psb-santri-h:' . psb_hero_santri_pct($s) . '%'
        . ';--psb-hero-focus:' . psb_hero_focus_css($s);
}

function psb_hero_store_upload(array $file): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($error));
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $name = (string) ($file['name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Berkas unggahan tidak valid.');
    }
    $mime = detect_image_mime($tmp, $name);
    if ($mime === null) {
        throw new RuntimeException('Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.');
    }
    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'images';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $ext = match ($mime) {
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $filename = uniqid('img_', true) . '.' . $ext;
    $target = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Tidak dapat menyimpan file.');
    }
    compress_uploaded_image($target, $mime);
    return 'images/' . $filename;
}

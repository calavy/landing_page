<?php
declare(strict_types=1);

function psb_defaults(): array
{
    return [
        'psb_header_tag' => 'Penerimaan Santri Baru',
        'psb_hero_kicker' => 'Penerimaan Santri Baru',
        'psb_hero_title' => 'Informasi pendaftaran',
        'psb_hero_lead' => 'Kenali program, fasilitas, dan visi pondok di halaman ini. Pengisian formulir dan rincian biaya dibuka lewat tombol terpisah.',
        'psb_cta_form_title' => 'Isi formulir pendaftaran',
        'psb_cta_form_text' => 'Formulir tidak ditampilkan di halaman ini. Buka halaman formulir untuk mengisi data.',
        'psb_cta_form_btn' => 'Isi formulir',
        'psb_cta_biaya_title' => 'Informasi biaya',
        'psb_cta_biaya_text' => 'Rincian nominal tidak ditampilkan di sini. Buka halaman informasi biaya.',
        'psb_cta_biaya_btn' => 'Lihat informasi biaya',
        'psb_program_kicker' => 'Kegiatan santri',
        'psb_program_title' => 'Program',
        'psb_kajian_title' => '1. Program kajian',
        'psb_kajian_items' => "Kajian kitab kuning\nPembelajaran umum\nJamaah\nMujahadah\nTahsinul Khot\nBandongan bacaan Al-Qur'an",
        'psb_ekstra_title' => '2. Ekstrakurikuler',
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
        'psb_hero_bg_image' => '',
        'psb_hero_overlay' => '45',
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
    $navy = psb_hex_color($s, 'psb_color_navy');
    $mode = psb_hero_bg_mode($s);
    $image = asset_url($s['psb_hero_bg_image'] ?? '');
    if ($mode === 'photo' && $image !== '') {
        $alpha = number_format(psb_hero_overlay($s) / 100, 2, '.', '');
        return 'linear-gradient(rgba(8, 18, 36, ' . $alpha . '), rgba(8, 18, 36, ' . $alpha . ')), ' . psb_css_url($image);
    }
    if ($mode !== 'gradient') {
        return $navy;
    }
    $from = psb_hex_color($s, 'psb_color_grad_from');
    $to = psb_hex_color($s, 'psb_color_grad_to');
    return 'linear-gradient(' . psb_grad_angle($s) . 'deg, ' . $from . ', ' . $to . ')';
}

function psb_theme_style(array $s): string
{
    $navy = psb_hex_color($s, 'psb_color_navy');
    $gold = psb_hex_color($s, 'psb_color_gold');
    $cream = psb_hex_color($s, 'psb_color_cream');
    $photo = psb_hero_bg_mode($s) === 'photo' && asset_url($s['psb_hero_bg_image'] ?? '') !== '';
    return '--navy:' . $navy
        . ';--gold:' . $gold
        . ';--gold-light:' . psb_lighten_hex($gold)
        . ';--cream:' . $cream
        . ';--psb-page:' . $cream
        . ';--psb-hero-bg:' . psb_hero_bg($s)
        . ';--psb-hero-bg-size:' . ($photo ? 'cover' : 'auto');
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

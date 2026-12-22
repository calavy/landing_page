<?php
declare(strict_types=1);

function psb_whatsapp_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }
    $path = BASE_PATH . '/config/whatsapp.php';
    $loaded = is_file($path) ? require $path : [];
    $phone = trim((string) ($loaded['phone'] ?? '+62 812-3456-7890'));
    $digits = preg_replace('/\D+/', '', (string) ($loaded['digits'] ?? $phone)) ?? '';
    if (function_exists('content')) {
        try {
            $settings = content()->getSettings();
            $dbPhone = trim((string) ($settings['footer_phone'] ?? ''));
            $dbUrl = trim((string) ($settings['footer_whatsapp'] ?? ''));
            if ($dbPhone !== '') {
                $phone = $dbPhone;
            }
            if ($dbUrl !== '' && preg_match('/(\d{8,15})/', $dbUrl, $m)) {
                $digits = $m[1];
            } elseif ($dbPhone !== '') {
                $digits = preg_replace('/\D+/', '', $dbPhone) ?? $digits;
            }
        } catch (Throwable $e) {
            // Database belum siap; pakai file konfigurasi.
        }
    }
    if ($digits === '') {
        $digits = '6281234567890';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    $config = [
        'phone' => $phone !== '' ? $phone : '+62 812-3456-7890',
        'digits' => $digits,
        'url' => 'https://wa.me/' . $digits,
    ];
    return $config;
}

function psb_whatsapp_phone(): string
{
    return psb_whatsapp_config()['phone'];
}

function psb_whatsapp_url(): string
{
    return psb_whatsapp_config()['url'];
}

function psb_apply_whatsapp_settings(array $s): array
{
    $s['footer_phone'] = psb_whatsapp_phone();
    $s['footer_whatsapp'] = psb_whatsapp_url();
    return $s;
}

/** @return array<string, string> */
function psb_theme_defaults(): array
{
    return [
        'psb_theme_primary' => '#337048',
        'psb_theme_accent' => '#c9a227',
        'psb_theme_page' => '#ebebea',
        'psb_theme_card' => '#ffffff',
        'psb_theme_text' => '#1a3f2c',
        'psb_theme_button_text' => '#1a3f2c',
    ];
}

/** @return array<string, string> */
function psb_theme_labels(): array
{
    return [
        'psb_theme_primary' => 'Warna utama',
        'psb_theme_accent' => 'Warna aksen',
        'psb_theme_page' => 'Latar halaman',
        'psb_theme_card' => 'Latar kartu',
        'psb_theme_text' => 'Teks',
        'psb_theme_button_text' => 'Teks tombol',
    ];
}

function psb_theme_hex(array $s, string $key): string
{
    $value = strtolower(trim((string) ($s[$key] ?? '')));
    if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
        return $value;
    }
    $legacy = [
        'psb_theme_primary' => 'psb_color_navy',
        'psb_theme_accent' => 'psb_color_gold',
        'psb_theme_page' => 'psb_color_cream',
    ];
    if (isset($legacy[$key])) {
        $old = strtolower(trim((string) ($s[$legacy[$key]] ?? '')));
        if (preg_match('/^#[0-9a-f]{6}$/', $old) && $key !== 'psb_theme_accent') {
            return $old;
        }
        if ($key === 'psb_theme_accent' && preg_match('/^#[0-9a-f]{6}$/', $old) && $old !== '#ecedef') {
            return $old;
        }
    }
    $defaults = psb_theme_defaults();
    return $defaults[$key] ?? '#337048';
}

/** @return array<string, string> */
function psb_theme_colors(array $s): array
{
    $out = [];
    foreach (array_keys(psb_theme_defaults()) as $key) {
        $out[$key] = psb_theme_hex($s, $key);
    }
    return $out;
}

function psb_hex_is_valid(string $value): bool
{
    return (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', trim($value));
}

function psb_hex_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    return [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2)),
    ];
}

function psb_hex_channel(float $channel): float
{
    $c = $channel / 255;
    return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
}

function psb_relative_luminance(string $hex): float
{
    [$r, $g, $b] = psb_hex_rgb($hex);
    return 0.2126 * psb_hex_channel((float) $r)
        + 0.7152 * psb_hex_channel((float) $g)
        + 0.0722 * psb_hex_channel((float) $b);
}

function psb_contrast_ratio(string $foreground, string $background): float
{
    $l1 = psb_relative_luminance($foreground);
    $l2 = psb_relative_luminance($background);
    $lighter = max($l1, $l2);
    $darker = min($l1, $l2);
    return ($lighter + 0.05) / ($darker + 0.05);
}

function psb_contrast_text(string $background): string
{
    $white = psb_contrast_ratio('#ffffff', $background);
    $dark = psb_contrast_ratio('#1a3f2c', $background);
    return $white >= $dark ? '#ffffff' : '#1a3f2c';
}

function psb_hex_rgba(string $hex, float $alpha): string
{
    [$r, $g, $b] = psb_hex_rgb($hex);
    $alpha = max(0, min(1, $alpha));
    return 'rgba(' . $r . ', ' . $g . ', ' . $b . ', ' . rtrim(rtrim(number_format($alpha, 2, '.', ''), '0'), '.') . ')';
}

function psb_mix_hex(string $hex, string $with, float $amount): string
{
    [$r1, $g1, $b1] = psb_hex_rgb($hex);
    [$r2, $g2, $b2] = psb_hex_rgb($with);
    $amount = max(0, min(1, $amount));
    return sprintf(
        '#%02x%02x%02x',
        (int) round($r1 + ($r2 - $r1) * $amount),
        (int) round($g1 + ($g2 - $g1) * $amount),
        (int) round($b1 + ($b2 - $b1) * $amount)
    );
}

/** @return list<string> */
function psb_theme_contrast_warnings(array $colors): array
{
    $pairs = [
        ['Teks di latar halaman', $colors['psb_theme_text'], $colors['psb_theme_page']],
        ['Teks di latar kartu', $colors['psb_theme_text'], $colors['psb_theme_card']],
        ['Teks tombol di warna aksen', $colors['psb_theme_button_text'], $colors['psb_theme_accent']],
        ['Teks header di warna utama', psb_contrast_text($colors['psb_theme_primary']), $colors['psb_theme_primary']],
    ];
    $warnings = [];
    foreach ($pairs as [$label, $fg, $bg]) {
        $ratio = psb_contrast_ratio($fg, $bg);
        if ($ratio < 4.5) {
            $warnings[] = $label . ' kontrasnya ' . number_format($ratio, 2, ',', '.') . ':1, di bawah 4,5:1.';
        }
    }
    return $warnings;
}

function psb_theme_style(array $s): string
{
    $colors = psb_theme_colors($s);
    $primary = $colors['psb_theme_primary'];
    $accent = $colors['psb_theme_accent'];
    $page = $colors['psb_theme_page'];
    $card = $colors['psb_theme_card'];
    $text = $colors['psb_theme_text'];
    $buttonText = $colors['psb_theme_button_text'];
    $onPrimary = psb_contrast_text($primary);
    $accentSoft = psb_mix_hex($accent, $card, 0.72);
    $muted = psb_mix_hex($text, $page, 0.38);
    $line = psb_mix_hex($text, $card, 0.82);
    $mint = psb_mix_hex($primary, $card, 0.88);
    $photo = psb_hero_bg_mode($s) === 'photo' && asset_url($s['psb_hero_bg_image'] ?? '') !== '';
    $heroBg = psb_hero_bg($s);

    return '--warna-utama:' . $primary
        . ';--warna-aksen:' . $accent
        . ';--latar-halaman:' . $page
        . ';--latar-kartu:' . $card
        . ';--teks:' . $text
        . ';--teks-tombol:' . $buttonText
        . ';--teks-header:' . $onPrimary
        . ';--teks-hero:' . $onPrimary
        . ';--teks-redup:' . $muted
        . ';--garis:' . $line
        . ';--aksen-muda:' . $accentSoft
        . ';--mint:' . $mint
        . ';--navy:' . $primary
        . ';--emerald:' . $primary
        . ';--gold:' . $accent
        . ';--gold-light:' . $accentSoft
        . ';--cream:' . $page
        . ';--psb-page:' . $page
        . ';--psb-hero-bg:' . $heroBg
        . ';--psb-hero-bg-size:' . ($photo ? 'cover' : 'auto')
        . ';--overlay-gelap:' . psb_hex_rgba($primary, 0.55)
        . ';--bayangan:' . psb_hex_rgba($text, 0.08)
        . ';--bayangan-kuat:' . psb_hex_rgba($text, 0.22)
        . ';--bahaya-latar:' . psb_mix_hex('#7a1e2b', $card, 0.88)
        . ';--bahaya-teks:#7a1e2b'
        . ';--sukses-teks:' . psb_mix_hex($primary, '#000000', 0.25);
}

<?php

declare(strict_types=1);

/**
 * Satu tempat untuk URL halaman awal PSB.
 * Lokal memakai XAMPP. Selain itu memakai domain PWA yang sudah dipakai pondok.
 */
function beranda_psb_url(): string
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    if ($host === 'localhost' || $host === '127.0.0.1') {
        return 'http://localhost/pwa_nailulmuna/psb/';
    }

    return 'https://pwa.nailulmuna.id/psb/';
}

function beranda_psb_base(): string
{
    return rtrim(beranda_psb_url(), '/') . '/';
}

function beranda_psb_daftar_url(): string
{
    return beranda_psb_base() . 'daftar.php';
}

function beranda_psb_biaya_url(): string
{
    return beranda_psb_base() . 'biaya.php';
}

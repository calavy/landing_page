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
    ];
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

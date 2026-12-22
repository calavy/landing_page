<?php
declare(strict_types=1);

$page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
if ($page === 'index.php') {
    require __DIR__ . '/header-beranda.php';
    return;
}

require __DIR__ . '/header-psb.php';

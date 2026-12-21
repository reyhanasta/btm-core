<?php

/**
 * Bootstrap PHPUnit.
 *
 * Variabel .env proyek bisa terbawa ke lingkungan proses (mis. diekspor shell).
 * Adaptor ServerConstAdapter Laravel membaca $_SERVER lebih dulu, sehingga nilai
 * tersebut mengalahkan phpunit.xml dan .env.testing. Buang lapisan $_SERVER yang
 * berasal dari .env proyek agar konfigurasi test ditentukan oleh phpunit.xml
 * dan .env.testing.
 *
 * Nilai dari <php><env> PHPUnit (putenv + $_ENV) dan .env.testing tetap utuh.
 */
$envFile = dirname(__DIR__).'/.env';

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || str_contains($line, '=') === false) {
            continue;
        }

        $key = trim(substr($line, 0, (int) strpos($line, '=')));

        if ($key !== '') {
            unset($_SERVER[$key]);
        }
    }
}

require __DIR__.'/../vendor/autoload.php';

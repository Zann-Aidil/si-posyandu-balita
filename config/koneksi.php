<?php
declare(strict_types=1);

$dbHost = getenv('POSYANDU_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('POSYANDU_DB_PORT') ?: '3306';
$dbNama = getenv('POSYANDU_DB_NAME') ?: 'si_posyandu_balita';
$dbUser = getenv('POSYANDU_DB_USER') ?: 'root';
$dbPass = getenv('POSYANDU_DB_PASS') ?: '';

$pdoPosyandu = null;
$pesanGalatKoneksi = null;

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbNama);
    $pdoPosyandu = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    $pesanGalatKoneksi = 'Tidak dapat terhubung ke database MySQL Posyandu. Pastikan layanan MySQL aktif dan berkas database/posyandu_balita.sql sudah diimpor.';
}

function bersihkanTeks(?string $nilai): string
{
    return htmlspecialchars(trim((string) $nilai), ENT_QUOTES, 'UTF-8');
}

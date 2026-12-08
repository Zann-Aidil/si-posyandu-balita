<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$balitaId = filter_input(INPUT_POST, 'balita_id', FILTER_VALIDATE_INT);

if (!$balitaId || $balitaId <= 0 || $pdoPosyandu === null) {
    header('Location: index.php?pesan=gagal_hapus');
    exit;
}

try {
    $stmt = $pdoPosyandu->prepare('DELETE FROM balita WHERE id = :id');
    $stmt->execute(['id' => $balitaId]);
    header('Location: index.php?pesan=balita_dihapus');
    exit;
} catch (PDOException $e) {
    header('Location: index.php?pesan=gagal_hapus');
    exit;
}

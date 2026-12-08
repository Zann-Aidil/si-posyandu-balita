<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';

$daftarGalat = [];
$isian = [
    'nomor_kms' => '',
    'nama_balita' => '',
    'jenis_kelamin' => 'L',
    'tanggal_lahir' => '',
    'nama_ibu' => '',
    'lingkungan' => 'Lingkungan I',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($isian) as $kunci) {
        $isian[$kunci] = trim((string) ($_POST[$kunci] ?? ''));
    }

    if ($isian['nomor_kms'] === '' || !preg_match('/^KMS-\d{4}-\d{3}$/', $isian['nomor_kms'])) {
        $daftarGalat[] = 'Nomor KMS wajib memakai format KMS-TAHUN-NOMOR, misalnya KMS-2025-014.';
    }

    if (mb_strlen($isian['nama_balita']) < 3) {
        $daftarGalat[] = 'Nama lengkap balita minimal 3 karakter.';
    }

    if (!in_array($isian['jenis_kelamin'], ['L', 'P'], true)) {
        $daftarGalat[] = 'Pilih jenis kelamin Laki-laki atau Perempuan.';
    }

    if ($isian['tanggal_lahir'] === '' || strtotime($isian['tanggal_lahir']) === false) {
        $daftarGalat[] = 'Tanggal lahir balita tidak valid.';
    } elseif (strtotime($isian['tanggal_lahir']) > time()) {
        $daftarGalat[] = 'Tanggal lahir tidak boleh melewati hari ini.';
    }

    if (mb_strlen($isian['nama_ibu']) < 3) {
        $daftarGalat[] = 'Nama ibu kandung atau wali minimal 3 karakter.';
    }

    if ($isian['lingkungan'] === '') {
        $daftarGalat[] = 'Lingkungan tempat tinggal wajib diisi.';
    }

    if ($pdoPosyandu === null) {
        $daftarGalat[] = $pesanGalatKoneksi ?? 'Koneksi database belum tersedia.';
    }

    if (empty($daftarGalat) && $pdoPosyandu !== null) {
        try {
            $stmt = $pdoPosyandu->prepare(
                'INSERT INTO balita (nomor_kms, nama_balita, jenis_kelamin, tanggal_lahir, nama_ibu, lingkungan)
                 VALUES (:nomor_kms, :nama_balita, :jenis_kelamin, :tanggal_lahir, :nama_ibu, :lingkungan)'
            );
            $stmt->execute($isian);
            header('Location: index.php?pesan=balita_tersimpan');
            exit;
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $daftarGalat[] = 'Nomor KMS tersebut sudah terdaftar pada buku induk Posyandu.';
            } else {
                $daftarGalat[] = 'Gagal menyimpan data balita ke database MySQL.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Buku KMS Balita Baru | SI Posyandu Melati</title>
    <link rel="stylesheet" href="assets/css/posyandu.css">
</head>
<body>
    <a class="lompat-konten" href="#konten-utama">Lewati ke formulir pendaftaran balita</a>

    <header class="kepala-situs">
        <div class="wadah baris-kepala">
            <div>
                <p class="nama-pos">Posyandu Melati Kelurahan Sei Sikambing</p>
                <p class="keterangan-pos">Buku Induk Balita dan Pemantauan Pertumbuhan Bulanan</p>
            </div>
            <nav class="nav-utama" aria-label="Menu pelayanan posyandu">
                <ul>
                    <li><a href="index.php">Daftar Balita</a></li>
                    <li><a href="tambah_balita.php" aria-current="page">Daftar KMS Baru</a></li>
                    <li><a href="timbangan.php">Input Timbangan</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="konten-utama" class="wadah ruang-utama">
        <section class="kartu-panel" aria-labelledby="judul-halaman">
            <h1 id="judul-halaman">Pendaftaran Buku KMS Balita Baru</h1>
            <p class="teks-bantu">Isi identitas anak sesuai kartu keluarga atau buku KIA sebelum penimbangan pertama.</p>

            <?php if ($pesanGalatKoneksi !== null): ?>
                <div class="kotak-pesan pesan-galat" role="alert">
                    <strong>Gangguan database:</strong> <?= bersihkanTeks($pesanGalatKoneksi) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($daftarGalat)): ?>
                <div class="kotak-pesan pesan-galat" role="alert">
                    <strong>Data belum dapat disimpan:</strong>
                    <ul>
                        <?php foreach ($daftarGalat as $galat): ?>
                            <li><?= bersihkanTeks($galat) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="tambah_balita.php" class="kisi-form" data-form-pantau>
                <div class="bidang-form">
                    <label for="nomor_kms">Nomor Kartu Menuju Sehat (KMS)</label>
                    <input
                        type="text"
                        id="nomor_kms"
                        name="nomor_kms"
                        placeholder="Contoh: KMS-2025-015"
                        value="<?= bersihkanTeks($isian['nomor_kms']) ?>"
                        required
                    >
                </div>

                <div class="bidang-form">
                    <label for="nama_balita">Nama Lengkap Balita</label>
                    <input
                        type="text"
                        id="nama_balita"
                        name="nama_balita"
                        placeholder="Masukkan nama anak"
                        value="<?= bersihkanTeks($isian['nama_balita']) ?>"
                        required
                    >
                </div>

                <div class="bidang-form">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="L" <?= $isian['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                        <option value="P" <?= $isian['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                    </select>
                </div>

                <div class="bidang-form">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        value="<?= bersihkanTeks($isian['tanggal_lahir']) ?>"
                        required
                    >
                </div>

                <div class="bidang-form">
                    <label for="nama_ibu">Nama Ibu Kandung / Wali</label>
                    <input
                        type="text"
                        id="nama_ibu"
                        name="nama_ibu"
                        placeholder="Masukkan nama ibu kandung"
                        value="<?= bersihkanTeks($isian['nama_ibu']) ?>"
                        required
                    >
                </div>

                <div class="bidang-form">
                    <label for="lingkungan">Wilayah Lingkungan</label>
                    <select id="lingkungan" name="lingkungan" required>
                        <?php foreach (['Lingkungan I', 'Lingkungan II', 'Lingkungan III', 'Lingkungan IV'] as $ling): ?>
                            <option value="<?= $ling ?>" <?= $isian['lingkungan'] === $ling ? 'selected' : '' ?>>
                                <?= $ling ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="baris-aksi-form">
                    <button type="submit" class="tombol-primer" <?= $pdoPosyandu === null ? 'disabled' : '' ?>>
                        Simpan Data Balita
                    </button>
                    <a href="index.php" class="tombol-garis">Kembali ke Buku Induk</a>
                </div>

                <div class="indikator-proses" role="status" aria-live="polite" hidden>
                    Menyimpan data buku KMS baru ke database Posyandu...
                </div>
            </form>
        </section>
    </main>

    <footer class="kaki-situs">
        <div class="wadah">
            Pelayanan Rutin Posyandu Melati. Pencatatan buku induk balita usia 0 sampai 59 bulan.
        </div>
    </footer>

    <script src="assets/js/posyandu.js" defer></script>
</body>
</html>

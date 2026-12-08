<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kms.php';

$balitaTerpilih = filter_input(INPUT_GET, 'balita_id', FILTER_VALIDATE_INT) ?: 0;
$daftarGalat = [];

$isian = [
    'balita_id' => $balitaTerpilih > 0 ? (string) $balitaTerpilih : '',
    'tanggal_kunjungan' => date('Y-m-d'),
    'berat_badan_kg' => '',
    'tinggi_badan_cm' => '',
    'imunisasi_diberikan' => '',
    'vitamin_a' => 'Tidak',
    'catatan_kader' => '',
];

$daftarBalita = [];
$riwayatTerbaru = [];

if ($pdoPosyandu !== null) {
    try {
        $daftarBalita = $pdoPosyandu
            ->query('SELECT id, nomor_kms, nama_balita, jenis_kelamin, tanggal_lahir FROM balita ORDER BY nama_balita ASC')
            ->fetchAll();
    } catch (PDOException $e) {
        $pesanGalatKoneksi = 'Gagal memuat daftar balita untuk pencatatan timbangan.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($isian) as $kunci) {
        $isian[$kunci] = trim((string) ($_POST[$kunci] ?? ''));
    }

    $idAnak = (int) $isian['balita_id'];
    $berat = (float) $isian['berat_badan_kg'];
    $tinggi = (float) $isian['tinggi_badan_cm'];

    $dataAnak = null;
    foreach ($daftarBalita as $b) {
        if ((int) $b['id'] === $idAnak) {
            $dataAnak = $b;
            break;
        }
    }

    if ($dataAnak === null) {
        $daftarGalat[] = 'Pilih salah satu nama balita yang terdaftar pada buku induk.';
    }

    if ($isian['tanggal_kunjungan'] === '' || strtotime($isian['tanggal_kunjungan']) === false) {
        $daftarGalat[] = 'Tanggal kunjungan penimbangan tidak valid.';
    }

    if ($berat < 1.8 || $berat > 35.0) {
        $daftarGalat[] = 'Berat badan balita harus berada di antara 1,80 kg sampai 35,00 kg.';
    }

    if ($tinggi < 40.0 || $tinggi > 130.0) {
        $daftarGalat[] = 'Panjang atau tinggi badan balita harus berada di antara 40,0 cm sampai 130,0 cm.';
    }

    if (!in_array($isian['vitamin_a'], ['Tidak', 'Kapsul Biru', 'Kapsul Merah'], true)) {
        $daftarGalat[] = 'Pilihan pemberian kapsul Vitamin A tidak dikenali.';
    }

    if (empty($daftarGalat) && $pdoPosyandu !== null && $dataAnak !== null) {
        $usiaBulan = hitungUsiaBulan((string) $dataAnak['tanggal_lahir'], $isian['tanggal_kunjungan']);
        if ($usiaBulan > 59) {
            $daftarGalat[] = 'Usia anak pada tanggal kunjungan melebihi batas pemantauan KMS balita (59 bulan).';
        } else {
            $kodePita = tentukanKodePitaKms($usiaBulan, $berat, (string) $dataAnak['jenis_kelamin']);

            try {
                $stmt = $pdoPosyandu->prepare(
                    'INSERT INTO kunjungan_timbangan
                     (balita_id, tanggal_kunjungan, usia_bulan, berat_badan_kg, tinggi_badan_cm, imunisasi_diberikan, vitamin_a, kode_pita_kms, catatan_kader)
                     VALUES
                     (:balita_id, :tanggal_kunjungan, :usia_bulan, :berat_badan_kg, :tinggi_badan_cm, :imunisasi_diberikan, :vitamin_a, :kode_pita_kms, :catatan_kader)'
                );
                $stmt->execute([
                    'balita_id' => $idAnak,
                    'tanggal_kunjungan' => $isian['tanggal_kunjungan'],
                    'usia_bulan' => $usiaBulan,
                    'berat_badan_kg' => $berat,
                    'tinggi_badan_cm' => $tinggi,
                    'imunisasi_diberikan' => $isian['imunisasi_diberikan'] !== '' ? $isian['imunisasi_diberikan'] : null,
                    'vitamin_a' => $isian['vitamin_a'],
                    'kode_pita_kms' => $kodePita,
                    'catatan_kader' => $isian['catatan_kader'] !== '' ? $isian['catatan_kader'] : null,
                ]);

                header('Location: index.php?pesan=timbangan_tersimpan');
                exit;
            } catch (PDOException $e) {
                $daftarGalat[] = 'Gagal menyimpan catatan penimbangan ke database MySQL.';
            }
        }
    }
}

if ($pdoPosyandu !== null && $pesanGalatKoneksi === null) {
    try {
        $riwayatTerbaru = $pdoPosyandu->query(
            'SELECT kt.*, b.nama_balita, b.nomor_kms
             FROM kunjungan_timbangan kt
             INNER JOIN balita b ON b.id = kt.balita_id
             ORDER BY kt.tanggal_kunjungan DESC, kt.id DESC
             LIMIT 15'
        )->fetchAll();
    } catch (PDOException $e) {
        $riwayatTerbaru = [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Timbangan &amp; Imunisasi Bulanan | SI Posyandu Melati</title>
    <link rel="stylesheet" href="assets/css/posyandu.css">
</head>
<body>
    <a class="lompat-konten" href="#konten-utama">Lewati ke formulir penimbangan bulanan</a>

    <header class="kepala-situs">
        <div class="wadah baris-kepala">
            <div>
                <p class="nama-pos">Posyandu Melati Kelurahan Sei Sikambing</p>
                <p class="keterangan-pos">Buku Induk Balita dan Pemantauan Pertumbuhan Bulanan</p>
            </div>
            <nav class="nav-utama" aria-label="Menu pelayanan posyandu">
                <ul>
                    <li><a href="index.php">Daftar Balita</a></li>
                    <li><a href="tambah_balita.php">Daftar KMS Baru</a></li>
                    <li><a href="timbangan.php" aria-current="page">Input Timbangan</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="konten-utama" class="wadah ruang-utama tata-dua-panel">
        <section class="kartu-panel" aria-labelledby="judul-timbangan">
            <h1 id="judul-timbangan">Catat Hasil Timbangan &amp; Imunisasi</h1>
            <p class="teks-bantu">Usia bulan dan kode pita KMS dihitung otomatis dari tanggal lahir balita.</p>

            <?php if ($pesanGalatKoneksi !== null): ?>
                <div class="kotak-pesan pesan-galat" role="alert">
                    <strong>Gangguan database:</strong> <?= bersihkanTeks($pesanGalatKoneksi) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($daftarGalat)): ?>
                <div class="kotak-pesan pesan-galat" role="alert">
                    <strong>Periksa kembali input pengukuran:</strong>
                    <ul>
                        <?php foreach ($daftarGalat as $galat): ?>
                            <li><?= bersihkanTeks($galat) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($pesanGalatKoneksi === null && empty($daftarBalita)): ?>
                <div class="kotak-pesan pesan-aksen" role="status">
                    <strong>Belum ada peserta balita terdaftar.</strong>
                    Silakan buka halaman <a href="tambah_balita.php">Daftar KMS Baru</a> terlebih dahulu sebelum mengisi hasil timbangan.
                </div>
            <?php endif; ?>

            <form method="post" action="timbangan.php" id="form-timbangan-kms" data-form-pantau>
                <div class="bidang-form">
                    <label for="balita_id">Pilih Peserta Balita</label>
                    <select id="balita_id" name="balita_id" required <?= empty($daftarBalita) ? 'disabled' : '' ?>>
                        <option value="">Pilih nama balita dan nomor KMS</option>
                        <?php foreach ($daftarBalita as $b): ?>
                            <option
                                value="<?= (int) $b['id'] ?>"
                                data-lahir="<?= bersihkanTeks($b['tanggal_lahir']) ?>"
                                data-jk="<?= bersihkanTeks($b['jenis_kelamin']) ?>"
                                <?= (int) $isian['balita_id'] === (int) $b['id'] ? 'selected' : '' ?>
                            >
                                <?= bersihkanTeks($b['nomor_kms']) ?> : <?= bersihkanTeks($b['nama_balita']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bidang-form">
                    <label for="tanggal_kunjungan">Tanggal Pelayanan Posyandu</label>
                    <input
                        type="date"
                        id="tanggal_kunjungan"
                        name="tanggal_kunjungan"
                        value="<?= bersihkanTeks($isian['tanggal_kunjungan']) ?>"
                        required
                    >
                </div>

                <div class="baris-dua-input">
                    <div class="bidang-form">
                        <label for="berat_badan_kg">Berat Badan (kg)</label>
                        <input
                            type="number"
                            id="berat_badan_kg"
                            name="berat_badan_kg"
                            step="0.05"
                            min="1.80"
                            max="35.00"
                            placeholder="Contoh: 9.45"
                            value="<?= bersihkanTeks($isian['berat_badan_kg']) ?>"
                            required
                        >
                    </div>

                    <div class="bidang-form">
                        <label for="tinggi_badan_cm">Tinggi / Panjang Badan (cm)</label>
                        <input
                            type="number"
                            id="tinggi_badan_cm"
                            name="tinggi_badan_cm"
                            step="0.1"
                            min="40.0"
                            max="130.0"
                            placeholder="Contoh: 78.5"
                            value="<?= bersihkanTeks($isian['tinggi_badan_cm']) ?>"
                            required
                        >
                    </div>
                </div>

                <div id="pratinjau-pita-kms" class="kotak-pesan pesan-aksen" aria-live="polite">
                    <strong>Pratinjau pita KMS:</strong> Pilih nama balita dan masukkan berat badan untuk melihat estimasi usia bulan serta pita KMS.
                </div>

                <div class="bidang-form">
                    <label for="vitamin_a">Pemberian Kapsul Vitamin A</label>
                    <select id="vitamin_a" name="vitamin_a">
                        <option value="Tidak" <?= $isian['vitamin_a'] === 'Tidak' ? 'selected' : '' ?>>Tidak Diberikan Bulan Ini</option>
                        <option value="Kapsul Biru" <?= $isian['vitamin_a'] === 'Kapsul Biru' ? 'selected' : '' ?>>Kapsul Biru (6 sampai 11 bulan)</option>
                        <option value="Kapsul Merah" <?= $isian['vitamin_a'] === 'Kapsul Merah' ? 'selected' : '' ?>>Kapsul Merah (12 sampai 59 bulan)</option>
                    </select>
                </div>

                <div class="bidang-form">
                    <label for="imunisasi_diberikan">Imunisasi Bulan Ini (Kosongkan Jika Tidak Ada)</label>
                    <input
                        type="text"
                        id="imunisasi_diberikan"
                        name="imunisasi_diberikan"
                        maxlength="80"
                        placeholder="Contoh: Polio Tetes 3 atau Campak Rubella"
                        value="<?= bersihkanTeks($isian['imunisasi_diberikan']) ?>"
                    >
                </div>

                <div class="bidang-form">
                    <label for="catatan_kader">Catatan Kader / Konseling Gizi</label>
                    <input
                        type="text"
                        id="catatan_kader"
                        name="catatan_kader"
                        maxlength="180"
                        placeholder="Contoh: Dianjurkan tambah lauk telur dan ikan"
                        value="<?= bersihkanTeks($isian['catatan_kader']) ?>"
                    >
                </div>

                <div class="baris-aksi-form">
                    <button type="submit" class="tombol-primer" <?= empty($daftarBalita) ? 'disabled' : '' ?>>
                        Catat Hasil Timbangan
                    </button>
                </div>

                <div class="indikator-proses" role="status" aria-live="polite" hidden>
                    Menghitung pita KMS dan menyimpan catatan kunjungan...
                </div>
            </form>
        </section>

        <section class="kartu-panel" aria-labelledby="judul-riwayat-kunjungan">
            <h2 id="judul-riwayat-kunjungan">15 Kunjungan Penimbangan Terbaru</h2>
            <?php if (empty($riwayatTerbaru)): ?>
                <div class="kotak-pesan pesan-aksen" role="status">
                    <strong>Belum ada riwayat kunjungan timbangan.</strong>
                    Hasil pengukuran yang disimpan melalui formulir di samping akan muncul di daftar ini.
                </div>
            <?php else: ?>
                <div class="bungkus-tabel">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Balita</th>
                                <th scope="col">Pengukuran</th>
                                <th scope="col">Terjemahan KMS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatTerbaru as $rw): ?>
                                <?php $terjemahan = terjemahkanKodePitaKms((string) $rw['kode_pita_kms']); ?>
                                <tr>
                                    <td><?= bersihkanTeks($rw['tanggal_kunjungan']) ?></td>
                                    <td>
                                        <div class="teks-tebal"><?= bersihkanTeks($rw['nama_balita']) ?></div>
                                        <span class="kode-kms"><?= bersihkanTeks($rw['nomor_kms']) ?></span>
                                    </td>
                                    <td class="angka-tabular">
                                        <?= number_format((float) $rw['berat_badan_kg'], 2, ',', '.') ?> kg /
                                        <?= number_format((float) $rw['tinggi_badan_cm'], 1, ',', '.') ?> cm
                                        <div class="teks-kecil">Usia <?= (int) $rw['usia_bulan'] ?> bulan</div>
                                    </td>
                                    <td>
                                        <span class="lencana <?= bersihkanTeks($terjemahan['kelas_css']) ?>">
                                            <?= bersihkanTeks($terjemahan['status_gizi']) ?>
                                        </span>
                                        <div class="teks-kecil"><?= bersihkanTeks($terjemahan['kelompok_usia']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="kaki-situs">
        <div class="wadah">
            Posyandu Melati Kelurahan Sei Sikambing. Pencatatan berat badan dacin, tinggi badan, Vitamin A, dan imunisasi dasar.
        </div>
    </footer>

    <script src="assets/js/posyandu.js" defer></script>
</body>
</html>

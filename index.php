<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kms.php';

$filterLingkungan = trim((string) ($_GET['lingkungan'] ?? ''));
$kataCari = trim((string) ($_GET['q'] ?? ''));
$kodePesan = trim((string) ($_GET['pesan'] ?? ''));

$daftarBalita = [];
$ringkasan = [
    'total_balita' => 0,
    'perlu_pantau' => 0,
    'sudah_timbang' => 0,
];

if ($pdoPosyandu !== null) {
    try {
        $sql = 'SELECT b.*,
                    kt.tanggal_kunjungan,
                    kt.usia_bulan,
                    kt.berat_badan_kg,
                    kt.tinggi_badan_cm,
                    kt.vitamin_a,
                    kt.kode_pita_kms
                FROM balita b
                LEFT JOIN kunjungan_timbangan kt ON kt.id = (
                    SELECT k2.id
                    FROM kunjungan_timbangan k2
                    WHERE k2.balita_id = b.id
                    ORDER BY k2.tanggal_kunjungan DESC, k2.id DESC
                    LIMIT 1
                )
                WHERE 1=1';
        $param = [];

        if ($filterLingkungan !== '') {
            $sql .= ' AND b.lingkungan = :lingkungan';
            $param['lingkungan'] = $filterLingkungan;
        }

        if ($kataCari !== '') {
            $sql .= ' AND (b.nama_balita LIKE :cari1 OR b.nomor_kms LIKE :cari2 OR b.nama_ibu LIKE :cari3)';
            $polaCari = '%' . $kataCari . '%';
            $param['cari1'] = $polaCari;
            $param['cari2'] = $polaCari;
            $param['cari3'] = $polaCari;
        }

        $sql .= ' ORDER BY b.nomor_kms ASC';
        $stmt = $pdoPosyandu->prepare($sql);
        $stmt->execute($param);
        $daftarBalita = $stmt->fetchAll();

        $ringkasan['total_balita'] = count($daftarBalita);
        foreach ($daftarBalita as $baris) {
            if (!empty($baris['kode_pita_kms'])) {
                $ringkasan['sudah_timbang']++;
                if (str_ends_with($baris['kode_pita_kms'], 'BGM') || str_ends_with($baris['kode_pita_kms'], 'KNG')) {
                    $ringkasan['perlu_pantau']++;
                }
            }
        }
    } catch (PDOException $e) {
        $pesanGalatKoneksi = 'Gagal membaca tabel buku induk balita. Pastikan struktur tabel sesuai database/posyandu_balita.sql.';
    }
}

$petaNotifikasi = [
    'balita_tersimpan' => ['jenis' => 'pesan-sukses', 'teks' => 'Data buku KMS balita baru berhasil disimpan ke buku induk.'],
    'timbangan_tersimpan' => ['jenis' => 'pesan-sukses', 'teks' => 'Hasil penimbangan bulanan dan kode pita KMS berhasil dicatat.'],
    'balita_dihapus' => ['jenis' => 'pesan-sukses', 'teks' => 'Data balita beserta riwayat kunjungannya telah dihapus.'],
    'gagal_hapus' => ['jenis' => 'pesan-galat', 'teks' => 'Penghapusan data gagal diproses. Periksa koneksi database lalu ulangi.'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Induk Balita &amp; Status KMS | SI Posyandu Melati</title>
    <link rel="stylesheet" href="assets/css/posyandu.css">
</head>
<body>
    <a class="lompat-konten" href="#konten-utama">Lewati ke daftar buku induk balita</a>

    <header class="kepala-situs">
        <div class="wadah baris-kepala">
            <div>
                <p class="nama-pos">Posyandu Melati Kelurahan Sei Sikambing</p>
                <p class="keterangan-pos">Buku Induk Balita dan Pemantauan Pertumbuhan Bulanan</p>
            </div>
            <nav class="nav-utama" aria-label="Menu pelayanan posyandu">
                <ul>
                    <li><a href="index.php" aria-current="page">Daftar Balita</a></li>
                    <li><a href="tambah_balita.php">Daftar KMS Baru</a></li>
                    <li><a href="timbangan.php">Input Timbangan</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="konten-utama" class="wadah ruang-utama">
        <div class="kepala-seksi">
            <div>
                <h1>Buku Induk Pemantauan Pertumbuhan Balita</h1>
                <p class="teks-bantu">Rekap penimbangan terakhir dan penerjemahan kode pita KMS per lingkungan.</p>
            </div>
            <a href="tambah_balita.php" class="tombol-primer">Daftarkan Balita Baru</a>
        </div>

        <?php if (isset($petaNotifikasi[$kodePesan])): ?>
            <div class="kotak-pesan <?= $petaNotifikasi[$kodePesan]['jenis'] ?>" role="status">
                <?= bersihkanTeks($petaNotifikasi[$kodePesan]['teks']) ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanGalatKoneksi !== null): ?>
            <div class="kotak-pesan pesan-galat" role="alert">
                <strong>Koneksi database gagal:</strong> <?= bersihkanTeks($pesanGalatKoneksi) ?>
            </div>
        <?php endif; ?>

        <section class="pita-metrik" aria-label="Ringkasan data ditampilkan">
            <div class="kartu-metrik">
                <span class="label-metrik">Balita Tercatat (Saringan Aktif)</span>
                <strong class="angka-metrik"><?= (int) $ringkasan['total_balita'] ?> anak</strong>
            </div>
            <div class="kartu-metrik">
                <span class="label-metrik">Memiliki Catatan Timbangan</span>
                <strong class="angka-metrik"><?= (int) $ringkasan['sudah_timbang'] ?> anak</strong>
            </div>
            <div class="kartu-metrik kartu-metrik-aksen">
                <span class="label-metrik">Pita Kuning / BGM (Perlu Tindak Lanjut)</span>
                <strong class="angka-metrik"><?= (int) $ringkasan['perlu_pantau'] ?> anak</strong>
            </div>
        </section>

        <section class="kartu-panel" aria-labelledby="judul-saringan">
            <h2 id="judul-saringan">Saring Buku Induk Balita</h2>
            <form method="get" action="index.php" class="baris-saringan" data-form-pantau>
                <div class="bidang-form">
                    <label for="q">Cari Nama Anak, Ibu, atau Nomor KMS</label>
                    <input
                        type="search"
                        id="q"
                        name="q"
                        placeholder="Contoh: KMS-2024 atau Aisyah"
                        value="<?= bersihkanTeks($kataCari) ?>"
                    >
                </div>

                <div class="bidang-form">
                    <label for="filter_lingkungan">Lingkungan</label>
                    <select id="filter_lingkungan" name="lingkungan">
                        <option value="">Semua Lingkungan</option>
                        <?php foreach (['Lingkungan I', 'Lingkungan II', 'Lingkungan III', 'Lingkungan IV'] as $ling): ?>
                            <option value="<?= $ling ?>" <?= $filterLingkungan === $ling ? 'selected' : '' ?>>
                                <?= $ling ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="aksi-saringan">
                    <button type="submit" class="tombol-garis">Terapkan Saringan</button>
                    <?php if ($kataCari !== '' || $filterLingkungan !== ''): ?>
                        <a href="index.php" class="tombol-garis">Atur Ulang</a>
                    <?php endif; ?>
                </div>

                <div class="indikator-proses" role="status" aria-live="polite" hidden>
                    Memuat ulang daftar balita sesuai saringan...
                </div>
            </form>

            <?php if ($pesanGalatKoneksi === null && empty($daftarBalita)): ?>
                <div class="kotak-pesan pesan-aksen" role="status">
                    <strong>Belum ada data balita yang sesuai.</strong>
                    <?php if ($kataCari !== '' || $filterLingkungan !== ''): ?>
                        Ubah kata kunci pencarian atau pilih Semua Lingkungan untuk menampilkan seluruh peserta Posyandu.
                    <?php else: ?>
                        Buku induk masih kosong. Pilih tombol Daftarkan Balita Baru di atas untuk mencatat peserta pertama.
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($daftarBalita)): ?>
                <div class="bungkus-tabel">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nomor KMS &amp; Anak</th>
                                <th scope="col">Ibu &amp; Lingkungan</th>
                                <th scope="col">Timbangan Terakhir</th>
                                <th scope="col">Status Pita KMS</th>
                                <th scope="col">Tindakan Kader</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarBalita as $anak): ?>
                                <?php
                                $infoKms = !empty($anak['kode_pita_kms'])
                                    ? terjemahkanKodePitaKms((string) $anak['kode_pita_kms'])
                                    : null;
                                ?>
                                <tr>
                                    <td>
                                        <span class="kode-kms"><?= bersihkanTeks($anak['nomor_kms']) ?></span>
                                        <div class="teks-tebal">
                                            <?= bersihkanTeks($anak['nama_balita']) ?>
                                            (<?= $anak['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>)
                                        </div>
                                        <div class="teks-kecil">Lahir: <?= bersihkanTeks($anak['tanggal_lahir']) ?></div>
                                    </td>
                                    <td>
                                        <div>Ibu: <?= bersihkanTeks($anak['nama_ibu']) ?></div>
                                        <div class="teks-kecil"><?= bersihkanTeks($anak['lingkungan']) ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($anak['tanggal_kunjungan'])): ?>
                                            <div class="angka-tabular">
                                                <strong><?= number_format((float) $anak['berat_badan_kg'], 2, ',', '.') ?> kg</strong>
                                                / <?= number_format((float) $anak['tinggi_badan_cm'], 1, ',', '.') ?> cm
                                            </div>
                                            <div class="teks-kecil">
                                                Usia <?= (int) $anak['usia_bulan'] ?> bln (<?= bersihkanTeks($anak['tanggal_kunjungan']) ?>)
                                            </div>
                                            <div class="teks-kecil">Vitamin A: <?= bersihkanTeks($anak['vitamin_a']) ?></div>
                                        <?php else: ?>
                                            <span class="teks-kecil">Belum ada catatan timbangan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($infoKms !== null): ?>
                                            <span class="lencana <?= bersihkanTeks($infoKms['kelas_css']) ?>">
                                                <?= bersihkanTeks($infoKms['status_gizi']) ?>
                                            </span>
                                            <div class="teks-kecil" style="margin-top: 0.3rem;">
                                                Kode: <span class="kode-kms"><?= bersihkanTeks($infoKms['kode_asli']) ?></span>
                                            </div>
                                            <div class="teks-kecil"><?= bersihkanTeks($infoKms['tindak_lanjut']) ?></div>
                                        <?php else: ?>
                                            <span class="lencana lencana-netral">Menunggu Penimbangan Pertama</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="grup-tombol-tabel">
                                            <a
                                                href="timbangan.php?balita_id=<?= (int) $anak['id'] ?>"
                                                class="tombol-garis tombol-kecil"
                                            >
                                                Catat Timbangan
                                            </a>
                                            <form
                                                method="post"
                                                action="hapus_balita.php"
                                                data-konfirmasi-hapus="<?= bersihkanTeks($anak['nama_balita']) ?>"
                                            >
                                                <input type="hidden" name="balita_id" value="<?= (int) $anak['id'] ?>">
                                                <button type="submit" class="tombol-bahaya tombol-kecil">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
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
            Posyandu Melati Kelurahan Sei Sikambing. Kode pita KMS mengikuti kelompok usia U06, U12, U24, dan U59.
        </div>
    </footer>

    <script src="assets/js/posyandu.js" defer></script>
</body>
</html>

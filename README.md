# SI Posyandu Balita

Aplikasi web berbasis PHP Native dan MySQL untuk pencatatan buku induk balita, penimbangan berat serta tinggi badan bulanan, riwayat pemberian kapsul Vitamin A, dan imunisasi dasar di Posyandu lingkungan. Sandi kelompok usia dan pita KMS pada database (`KMS-U24-HJU`, `KMS-U12-KNG`, `KMS-U24-BGM`) diterjemahkan menjadi keterangan status pertumbuhan dan saran tindak lanjut kader.

## Tumpukan Teknologi

- PHP 8.2 Native menggunakan ekstensi PDO MySQL (tanpa kerangka kerja tambahan)
- MySQL 8.0 / MariaDB untuk tabel buku induk dan riwayat kunjungan
- HTML5, CSS3 responsif tiga titik patah, dan Vanilla JavaScript
- Konfigurasi Apache `.htaccess` dan `Dockerfile`

## Struktur Tabel dan Modul

| Berkas / Tabel | Kegunaan |
| --- | --- |
| `balita` | Menyimpan nomor KMS, nama anak, jenis kelamin, tanggal lahir, nama ibu, dan lingkungan |
| `kunjungan_timbangan` | Menyimpan hasil timbangan bulanan, tinggi badan, usia bulan, Vitamin A, imunisasi, dan kode pita KMS |
| `includes/pola_kms.php` | Menghitung usia bulan, menetapkan kode pita KMS, dan menerjemahkan kode database ke status gizi terbaca |
| `index.php` | Menampilkan buku induk balita dengan pencarian nama/KMS, saringan lingkungan, dan tindakan hapus |
| `tambah_balita.php` | Formulir pendaftaran peserta KMS baru beserta validasi format nomor KMS |
| `timbangan.php` | Formulir pencatatan pengukuran bulanan dengan pratinjau pita KMS langsung di sisi klien |

## Cara Menjalankan Lokal

Menggunakan XAMPP, Laragon, atau PHP bawaan:

1. Buat database di MySQL lalu impor berkas `database/posyandu_balita.sql`.
2. Sesuaikan variabel lingkungan atau nilai bawaan host, pengguna, dan kata sandi MySQL pada `config/koneksi.php`.
3. Jalankan server pengembangan dari direktori proyek:

```bash
php -S localhost:8000
```

4. Buka `http://localhost:8000` di peramban.

Jika menggunakan Docker, bangun citra lewat `docker build -t si-posyandu-balita .` lalu jalankan kontainer dengan variabel lingkungan `POSYANDU_DB_HOST`, `POSYANDU_DB_NAME`, `POSYANDU_DB_USER`, dan `POSYANDU_DB_PASS` yang mengarah ke server MySQL Anda.

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE), hak cipta (c) 2026 Fauzan Aidil Luthfi.

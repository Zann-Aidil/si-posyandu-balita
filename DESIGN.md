# Arah Desain Antarmuka: SI Posyandu Balita

Dial: ENERGY 1 / RHYTHM 2 / MOTION 1

## Pembacaan Produk (Design Read)
Aplikasi ini digunakan oleh kader meja pencatatan Posyandu lingkungan untuk mendaftarkan balita, mencatat berat badan dacin serta tinggi badan bulanan, dan langsung membaca status pita Kartu Menuju Sehat (KMS). Tampilan meniru buku induk kertas Posyandu yang hangat, mudah dipindai, dan jelas memisahkan balita pita hijau dari balita yang membutuhkan tindak lanjut gizi.

## Alasan Keputusan Visual (Satu Baris per Keputusan)
- Latar krem buku KIA (`#FAF8F5`) dan kartu putih (`#FFFFFF`) menjaga kenyamanan mata kader saat mencatat puluhan peserta berurutan.
- Warna inti toska tua (`#0F5C5C`) mengikat bilah navigasi halaman aktif, tombol aksi primer, dan cincin fokus papan ketik dengan rasio kontras di atas 7:1 terhadap teks putih.
- Warna aksen jingga hangat (`#FFF1E6` dengan teks `#8A3B08`) difokuskan untuk penanda pita kuning KMS, pratinjau perhitungan usia bulan, dan kondisi data kosong.
- Lencana status pita KMS selalu memadukan teks eksplisit (`Pita Hijau`, `Pita Kuning`, `Bawah Garis Merah`) serta garis tepi tegas sehingga tidak bergantung pada warna semata.
- Tipografi sistem sans-serif dipasangkan dengan `tabular-nums` pada angka kilogram serta sentimeter dan monospace untuk sandi nomor KMS (`KMS-2024-011`).
- Komposisi mengikuti `RHYTHM 2`: halaman buku induk memakai tiga metrik ringkas di atas tabel saringan penuh, sedangkan halaman timbangan memakai tata letak dua kolom asimetris 5:7 antara formulir pengukuran dan riwayat kunjungan terbaru.
- Gerak dibatasi pada `MOTION 1` tanpa animasi dekoratif agar formulir tetap ringan di perangkat peramban lama milik pos kelurahan.

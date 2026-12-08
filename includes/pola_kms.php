<?php
declare(strict_types=1);

function hitungUsiaBulan(string $tanggalLahir, string $tanggalAcuan): int
{
    $lahir = new DateTimeImmutable($tanggalLahir);
    $acuan = new DateTimeImmutable($tanggalAcuan);

    if ($acuan < $lahir) {
        return 0;
    }

    $selisih = $lahir->diff($acuan);
    return ($selisih->y * 12) + $selisih->m;
}

function tentukanKodePitaKms(int $usiaBulan, float $beratKg, string $jenisKelamin): string
{
    if ($usiaBulan <= 6) {
        $segmenUsia = 'U06';
        $medianAcuan = 3.3 + ($usiaBulan * 0.72);
    } elseif ($usiaBulan <= 12) {
        $segmenUsia = 'U12';
        $medianAcuan = 7.6 + (($usiaBulan - 6) * 0.35);
    } elseif ($usiaBulan <= 24) {
        $segmenUsia = 'U24';
        $medianAcuan = 9.6 + (($usiaBulan - 12) * 0.22);
    } else {
        $segmenUsia = 'U59';
        $medianAcuan = 12.2 + ((min($usiaBulan, 59) - 24) * 0.16);
    }

    // Koreksi acuan sederhana untuk kurva perempuan sebelum memetakan pita warna KMS.
    if ($jenisKelamin === 'P') {
        $medianAcuan -= 0.4;
    }

    $rasio = $medianAcuan > 0 ? ($beratKg / $medianAcuan) : 1.0;

    if ($rasio < 0.76) {
        $kodeWarna = 'BGM';
    } elseif ($rasio < 0.86) {
        $kodeWarna = 'KNG';
    } elseif ($rasio <= 1.22) {
        $kodeWarna = 'HJU';
    } else {
        $kodeWarna = 'ATS';
    }

    return sprintf('KMS-%s-%s', $segmenUsia, $kodeWarna);
}

function terjemahkanKodePitaKms(string $kodePita): array
{
    $bagian = explode('-', strtoupper(trim($kodePita)));
    $segmenUsia = $bagian[1] ?? 'U59';
    $kodeWarna = $bagian[2] ?? 'HJU';

    $petaUsia = [
        'U06' => 'Kelompok 0 sampai 6 bulan (ASI Eksklusif)',
        'U12' => 'Kelompok 7 sampai 12 bulan (MP-ASI Awal)',
        'U24' => 'Kelompok 13 sampai 24 bulan (Baduta)',
        'U59' => 'Kelompok 25 sampai 59 bulan (Balita Prasekolah)',
    ];

    $petaStatus = [
        'HJU' => [
            'status_gizi' => 'Pita Hijau (Pertumbuhan Sesuai Usia)',
            'tindak_lanjut' => 'Lanjutkan penimbangan rutin bulan depan',
            'kelas_css' => 'lencana-hijau',
        ],
        'KNG' => [
            'status_gizi' => 'Pita Kuning (Perlu Pemantauan Asupan)',
            'tindak_lanjut' => 'Edukasi porsi MP-ASI dan pantau kenaikan bulan depan',
            'kelas_css' => 'lencana-aksen',
        ],
        'BGM' => [
            'status_gizi' => 'Bawah Garis Merah (Rujuk Bidan / Puskesmas)',
            'tindak_lanjut' => 'Rujuk pemeriksaan gizi dan pemberian PMT pemulihan',
            'kelas_css' => 'lencana-galat',
        ],
        'ATS' => [
            'status_gizi' => 'Di Atas Garis Kuning Atas (Risiko Berat Lebih)',
            'tindak_lanjut' => 'Konsultasi pola makan seimbang bersama petugas gizi',
            'kelas_css' => 'lencana-aksen',
        ],
    ];

    $detailStatus = $petaStatus[$kodeWarna] ?? $petaStatus['HJU'];

    return [
        'kode_asli' => $kodePita,
        'kelompok_usia' => $petaUsia[$segmenUsia] ?? 'Kelompok 0 sampai 59 bulan',
        'status_gizi' => $detailStatus['status_gizi'],
        'tindak_lanjut' => $detailStatus['tindak_lanjut'],
        'kelas_css' => $detailStatus['kelas_css'],
    ];
}

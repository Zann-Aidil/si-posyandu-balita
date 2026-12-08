(function () {
    const daftarFormPantau = document.querySelectorAll('form[data-form-pantau]');
    daftarFormPantau.forEach(function (form) {
        form.addEventListener('submit', function () {
            const indikator = form.querySelector('.indikator-proses');
            const tombolKirim = form.querySelector('button[type="submit"]');
            if (indikator) {
                indikator.hidden = false;
            }
            if (tombolKirim) {
                tombolKirim.disabled = true;
            }
        });
    });

    const daftarFormHapus = document.querySelectorAll('form[data-konfirmasi-hapus]');
    daftarFormHapus.forEach(function (form) {
        form.addEventListener('submit', function (peristiwa) {
            const namaAnak = form.getAttribute('data-konfirmasi-hapus') || 'balita ini';
            const setuju = window.confirm(
                'Hapus data KMS ' + namaAnak + ' beserta seluruh riwayat penimbangannya?'
            );
            if (!setuju) {
                peristiwa.preventDefault();
            }
        });
    });

    const pilihanBalita = document.getElementById('balita_id');
    const inputTanggal = document.getElementById('tanggal_kunjungan');
    const inputBerat = document.getElementById('berat_badan_kg');
    const kotakPratinjau = document.getElementById('pratinjau-pita-kms');

    function hitungSelisihBulan(tglLahirStr, tglKunjunganStr) {
        const lahir = new Date(tglLahirStr + 'T00:00:00');
        const acuan = new Date(tglKunjunganStr + 'T00:00:00');
        if (isNaN(lahir.getTime()) || isNaN(acuan.getTime()) || acuan < lahir) {
            return -1;
        }
        let bulan = (acuan.getFullYear() - lahir.getFullYear()) * 12;
        bulan += acuan.getMonth() - lahir.getMonth();
        if (acuan.getDate() < lahir.getDate()) {
            bulan -= 1;
        }
        return Math.max(0, bulan);
    }

    function perbaruiPratinjauKms() {
        if (!pilihanBalita || !inputTanggal || !inputBerat || !kotakPratinjau) {
            return;
        }

        const opsi = pilihanBalita.options[pilihanBalita.selectedIndex];
        const tglLahir = opsi ? opsi.getAttribute('data-lahir') : '';
        const jk = opsi ? opsi.getAttribute('data-jk') : 'L';
        const berat = parseFloat(inputBerat.value);

        if (!tglLahir || isNaN(berat) || berat <= 0) {
            kotakPratinjau.className = 'kotak-pesan pesan-aksen';
            kotakPratinjau.innerHTML =
                '<strong>Pratinjau pita KMS:</strong> Pilih nama balita dan masukkan berat badan untuk melihat estimasi usia bulan serta pita KMS.';
            return;
        }

        const usiaBulan = hitungSelisihBulan(tglLahir, inputTanggal.value);
        if (usiaBulan < 0 || usiaBulan > 59) {
            kotakPratinjau.className = 'kotak-pesan pesan-galat';
            kotakPratinjau.innerHTML =
                '<strong>Usia di luar rentang KMS balita:</strong> Periksa tanggal pelayanan (maksimal pemantauan 59 bulan).';
            return;
        }

        let segmen = 'U59';
        let median = 12.2 + (Math.min(usiaBulan, 59) - 24) * 0.16;
        if (usiaBulan <= 6) {
            segmen = 'U06';
            median = 3.3 + usiaBulan * 0.72;
        } else if (usiaBulan <= 12) {
            segmen = 'U12';
            median = 7.6 + (usiaBulan - 6) * 0.35;
        } else if (usiaBulan <= 24) {
            segmen = 'U24';
            median = 9.6 + (usiaBulan - 12) * 0.22;
        }

        if (jk === 'P') {
            median -= 0.4;
        }

        const rasio = berat / median;
        let kodeWarna = 'HJU';
        let keterangan = 'Pita Hijau (Pertumbuhan Sesuai Usia)';
        if (rasio < 0.76) {
            kodeWarna = 'BGM';
            keterangan = 'Bawah Garis Merah (Rujuk Bidan / Puskesmas)';
        } else if (rasio < 0.86) {
            kodeWarna = 'KNG';
            keterangan = 'Pita Kuning (Perlu Pemantauan Asupan)';
        } else if (rasio > 1.22) {
            kodeWarna = 'ATS';
            keterangan = 'Di Atas Garis Kuning Atas (Risiko Berat Lebih)';
        }

        const kodePenuh = 'KMS-' + segmen + '-' + kodeWarna;
        kotakPratinjau.className = kodeWarna === 'BGM' ? 'kotak-pesan pesan-galat' : 'kotak-pesan pesan-aksen';
        kotakPratinjau.innerHTML =
            '<strong>Estimasi KMS [' + kodePenuh + ']:</strong> Usia ' +
            usiaBulan + ' bulan, status ' + keterangan + '.';
    }

    if (pilihanBalita && inputTanggal && inputBerat) {
        pilihanBalita.addEventListener('change', perbaruiPratinjauKms);
        inputTanggal.addEventListener('change', perbaruiPratinjauKms);
        inputBerat.addEventListener('input', perbaruiPratinjauKms);
    }
})();

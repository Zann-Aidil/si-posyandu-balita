CREATE DATABASE IF NOT EXISTS si_posyandu_balita
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE si_posyandu_balita;

CREATE TABLE IF NOT EXISTS balita (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor_kms VARCHAR(24) NOT NULL UNIQUE,
    nama_balita VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tanggal_lahir DATE NOT NULL,
    nama_ibu VARCHAR(100) NOT NULL,
    lingkungan VARCHAR(40) NOT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kunjungan_timbangan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    balita_id INT UNSIGNED NOT NULL,
    tanggal_kunjungan DATE NOT NULL,
    usia_bulan TINYINT UNSIGNED NOT NULL,
    berat_badan_kg DECIMAL(4, 2) NOT NULL,
    tinggi_badan_cm DECIMAL(5, 2) NOT NULL,
    imunisasi_diberikan VARCHAR(80) NULL,
    vitamin_a ENUM('Tidak', 'Kapsul Biru', 'Kapsul Merah') NOT NULL DEFAULT 'Tidak',
    kode_pita_kms VARCHAR(16) NOT NULL,
    catatan_kader VARCHAR(180) NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kunjungan_balita FOREIGN KEY (balita_id) REFERENCES balita(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO balita (nomor_kms, nama_balita, jenis_kelamin, tanggal_lahir, nama_ibu, lingkungan) VALUES
('KMS-2024-011', 'Arjuna Pratama Daulay', 'L', '2024-06-14', 'Siti Aminah Siregar', 'Lingkungan III'),
('KMS-2025-004', 'Aisyah Humaira Nasution', 'P', '2025-02-08', 'Dewi Sartika Harahap', 'Lingkungan I'),
('KMS-2023-029', 'Rafa Alfarizi Sinaga', 'L', '2023-11-21', 'Maimunah Lubis', 'Lingkungan II');

INSERT INTO kunjungan_timbangan
(balita_id, tanggal_kunjungan, usia_bulan, berat_badan_kg, tinggi_badan_cm, imunisasi_diberikan, vitamin_a, kode_pita_kms, catatan_kader)
VALUES
(1, '2026-10-05', 28, 12.40, 88.50, 'Booster DPT-HB-Hib', 'Kapsul Merah', 'KMS-U24-HJU', 'Berat naik 300 gram dari bulan lalu'),
(2, '2026-10-05', 20, 9.10, 79.00, 'Campak Rubella Lanjutan', 'Kapsul Merah', 'KMS-U12-KNG', 'Nafsu makan sempat turun setelah demam ringan'),
(3, '2026-10-05', 35, 10.20, 89.00, NULL, 'Tidak', 'KMS-U24-BGM', 'Dirujuk konsultasi PMT ke bidan kelurahan');

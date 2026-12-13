-- Referensi kanonik modul Perencanaan.
-- Dipakai bersama oleh artisan perencanaan:etl dan DAG Airflow dags/perencanaan.py.
-- Pemisah statement: baris berisi "-- @@"

CREATE TABLE IF NOT EXISTS staging_area.ref_skpa (
    id_skpa VARCHAR(20) NOT NULL PRIMARY KEY,
    nama_skpa VARCHAR(200) NOT NULL,
    bidang_urusan VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
-- @@
CREATE TABLE IF NOT EXISTS staging_area.ref_wilayah (
    id_kabupaten_kota CHAR(2) NOT NULL PRIMARY KEY,
    nama_kabupaten_kota VARCHAR(150) NOT NULL,
    jenis VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
-- @@
CREATE TABLE IF NOT EXISTS staging_area.ref_satuan (
    alias VARCHAR(50) NOT NULL PRIMARY KEY,
    satuan_kanonik VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
-- @@
DELETE FROM staging_area.ref_skpa;
-- @@
INSERT INTO staging_area.ref_skpa (id_skpa, nama_skpa, bidang_urusan) VALUES
('SKPA-01', 'Dinas Lingkungan Hidup dan Kehutanan Aceh', 'Lingkungan Hidup dan Kehutanan'),
('SKPA-02', 'Dinas Energi dan Sumber Daya Mineral Aceh', 'Energi dan Sumber Daya Mineral'),
('SKPA-03', 'Dinas Pengairan Aceh', 'Pekerjaan Umum dan Pengairan'),
('SKPA-04', 'Dinas Pertanian dan Perkebunan Aceh', 'Pertanian dan Pangan'),
('SKPA-05', 'Badan Perencanaan Pembangunan Daerah Aceh', 'Perencanaan Pembangunan Daerah'),
('SKPA-06', 'Dinas Kesehatan Aceh', 'Kesehatan'),
('SKPA-07', 'Dinas Pendidikan Aceh', 'Pendidikan'),
('SKPA-08', 'Dinas Perhubungan Aceh', 'Perhubungan dan Transportasi'),
('SKPA-09', 'Dinas Kelautan dan Perikanan Aceh', 'Kelautan dan Perikanan'),
('SKPA-10', 'Dinas Sosial Aceh', 'Sosial dan Penanggulangan Bencana');
-- @@
DELETE FROM staging_area.ref_wilayah;
-- @@
-- id_kabupaten_kota mengikuti skema sumber db_perencanaan (bukan kode BPS).
-- Join peta memakai nama ternormalisasi, bukan id ini.
INSERT INTO staging_area.ref_wilayah (id_kabupaten_kota, nama_kabupaten_kota, jenis) VALUES
('01', 'Kota Banda Aceh', 'Kota'),
('02', 'Kota Sabang', 'Kota'),
('03', 'Kota Langsa', 'Kota'),
('04', 'Kota Lhokseumawe', 'Kota'),
('05', 'Kabupaten Aceh Barat', 'Kabupaten'),
('06', 'Kabupaten Aceh Barat Daya', 'Kabupaten'),
('07', 'Kabupaten Aceh Besar', 'Kabupaten'),
('08', 'Kabupaten Aceh Jaya', 'Kabupaten'),
('09', 'Kabupaten Aceh Selatan', 'Kabupaten'),
('10', 'Kabupaten Aceh Singkil', 'Kabupaten'),
('11', 'Kabupaten Aceh Tamiang', 'Kabupaten'),
('12', 'Kabupaten Aceh Tengah', 'Kabupaten'),
('13', 'Kabupaten Aceh Tenggara', 'Kabupaten'),
('14', 'Kabupaten Aceh Utara', 'Kabupaten'),
('15', 'Kabupaten Gayo Lues', 'Kabupaten'),
('16', 'Kabupaten Pidie', 'Kabupaten'),
('17', 'Kabupaten Pidie Jaya', 'Kabupaten'),
('18', 'Kabupaten Simeulue', 'Kabupaten'),
('19', 'Kabupaten Bireuen', 'Kabupaten'),
('20', 'Kabupaten Nagan Raya', 'Kabupaten'),
('21', 'Kota Subulussalam', 'Kota'),
('22', 'Kabupaten Bener Meriah', 'Kabupaten'),
('23', 'Kabupaten Aceh Timur', 'Kabupaten');
-- @@
DELETE FROM staging_area.ref_satuan;
-- @@
-- 4 satuan inti + satuan valid lain (Title Case konsisten). Alias tak dikenal
-- sengaja dibiarkan apa adanya agar tertangkap gate validasi.
INSERT INTO staging_area.ref_satuan (alias, satuan_kanonik) VALUES
('ton', 'Ton'),
('tons', 'Ton'),
('tonase', 'Ton'),
('ha', 'Hektar'),
('hektar', 'Hektar'),
('hektare', 'Hektar'),
('km', 'Kilometer'),
('kilometer', 'Kilometer'),
('unit', 'Unit'),
('buah', 'Unit'),
('paket', 'Unit'),
('lokasi', 'Lokasi'),
('dokumen', 'Dokumen'),
('sekolah', 'Sekolah'),
('desa', 'Desa'),
('kwp', 'kWp'),
('sampel', 'Sampel'),
('ruang', 'Ruang');

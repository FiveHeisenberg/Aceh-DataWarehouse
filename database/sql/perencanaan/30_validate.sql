-- Gate validasi modul Perencanaan.
-- Semua query mengembalikan satu bentuk: check_name | value | expected | status.
-- status FAIL = pipeline harus berhenti sebelum dipakai aplikasi.
-- Pemisah statement: baris berisi "-- @@"

-- ============================================================
-- 1. SKPA: tepat 10, semuanya sesuai ref kanonik
-- ============================================================
SELECT 'skpa_unik' AS check_name,
       CAST(COUNT(DISTINCT id_skpa) AS CHAR) AS value,
       '10' AS expected,
       IF(COUNT(DISTINCT id_skpa) = 10, 'PASS', 'FAIL') AS status
FROM dwh.dim_perencanaan_skpa
-- @@
SELECT 'skpa_nonkanonik' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.dim_perencanaan_skpa d
WHERE NOT EXISTS (
    SELECT 1 FROM staging_area.ref_skpa r
    WHERE r.id_skpa = d.id_skpa AND r.nama_skpa = d.nama_skpa
);
-- @@
SELECT 'skpa_bidang_tidak_kapital' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.dim_perencanaan_skpa
WHERE bidang_urusan COLLATE utf8mb4_bin REGEXP '^[a-z]'
   OR bidang_urusan LIKE '%  %';
-- @@
-- ============================================================
-- 2. Wilayah: 23 kab/kota, id 2 digit, semua match GeoJSON (via norm nama)
-- ============================================================
SELECT 'kabupaten_kota_unik' AS check_name,
       CAST(COUNT(DISTINCT id_kabupaten_kota) AS CHAR) AS value,
       '23' AS expected,
       IF(COUNT(DISTINCT id_kabupaten_kota) = 23, 'PASS', 'FAIL') AS status
FROM dwh.dim_perencanaan_wilayah
-- @@
SELECT 'kabupaten_kota_id_bukan_2_digit' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.dim_perencanaan_wilayah
WHERE CHAR_LENGTH(id_kabupaten_kota) <> 2
-- @@
SELECT 'kabupaten_kota_tidak_match_geojson' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM (
    SELECT DISTINCT
        LOWER(TRIM(REGEXP_REPLACE(nama_kabupaten_kota, '^(Kabupaten|Kota|Kab\\.)[[:space:]]+', ''))) AS kunci
    FROM dwh.dim_perencanaan_wilayah
) k
WHERE k.kunci NOT IN (
    'simeulue', 'aceh singkil', 'aceh selatan', 'aceh tenggara', 'aceh timur', 'aceh tengah',
    'aceh barat', 'aceh besar', 'pidie', 'bireuen', 'aceh utara', 'aceh barat daya', 'gayo lues',
    'aceh tamiang', 'nagan raya', 'aceh jaya', 'bener meriah', 'pidie jaya',
    'banda aceh', 'sabang', 'lhokseumawe', 'langsa', 'subulussalam'
);
-- @@
-- ============================================================
-- 3. Satuan fisik: hanya nilai kanonik
-- ============================================================
SELECT 'satuan_tidak_kanonik' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM (
    SELECT DISTINCT satuan_fisik
    FROM dwh.fact_perencanaan_realisasi
    WHERE satuan_fisik IS NOT NULL AND satuan_fisik <> ''
) s
WHERE s.satuan_fisik NOT IN (
    'Ton', 'Hektar', 'Kilometer', 'Unit',
    'Lokasi', 'Dokumen', 'Sekolah', 'Desa', 'kWp', 'Sampel', 'Ruang'
);
-- @@
-- ============================================================
-- 4. Fakta: terisi, kunci surrogate lengkap, anomali ter-flag
-- ============================================================
SELECT 'fact_realisasi_baris' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '>0' AS expected,
       IF(COUNT(*) > 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_realisasi
-- @@
SELECT 'fact_evaluasi_baris' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '>0' AS expected,
       IF(COUNT(*) > 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_evaluasi
-- @@
SELECT 'fact_realisasi_kunci_kosong' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_realisasi
WHERE kegiatan_key IS NULL OR program_key IS NULL OR skpa_key IS NULL
   OR wilayah_key IS NULL OR waktu_key IS NULL
-- @@
SELECT 'fact_evaluasi_kunci_kosong' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_evaluasi
WHERE program_key IS NULL OR kegiatan_key IS NULL OR skpa_key IS NULL
   OR wilayah_key IS NULL OR waktu_key IS NULL
-- @@
SELECT 'anomali_ter_flag' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '>0' AS expected,
       IF(COUNT(*) > 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_realisasi
WHERE is_anomali = 1
-- @@
SELECT 'anomali_tanpa_label' AS check_name,
       CAST(COUNT(*) AS CHAR) AS value,
       '0' AS expected,
       IF(COUNT(*) = 0, 'PASS', 'FAIL') AS status
FROM dwh.fact_perencanaan_realisasi
WHERE is_anomali = 1 AND (flag_anomali IS NULL OR flag_anomali = '')

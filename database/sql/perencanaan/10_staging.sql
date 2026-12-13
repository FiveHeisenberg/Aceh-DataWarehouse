-- Transform raw_data -> staging_area (bersih + kanonik + flag anomali).
-- Pemisah statement: baris berisi "-- @@"

DELETE FROM staging_area.stg_perencanaan_skpa;
-- @@
INSERT INTO staging_area.stg_perencanaan_skpa
    (id, id_skpa, kode_skpa, nama_skpa, bidang_urusan, sumber_database, waktu_ekstraksi)
SELECT
    r.id,
    TRIM(r.id_skpa),
    NULLIF(TRIM(r.kode_skpa), ''),
    COALESCE(ref.nama_skpa, REGEXP_REPLACE(TRIM(r.nama_skpa), '\\s+', ' ')),
    COALESCE(ref.bidang_urusan, REGEXP_REPLACE(TRIM(r.bidang_urusan), '\\s+', ' ')),
    r.sumber_database,
    r.waktu_ekstraksi
FROM raw_data.raw_perencanaan_skpa r
LEFT JOIN staging_area.ref_skpa ref ON ref.id_skpa = TRIM(r.id_skpa);
-- @@
DELETE FROM staging_area.stg_perencanaan_program;
-- @@
INSERT INTO staging_area.stg_perencanaan_program
    (id, id_program, id_skpa, kode_program, nama_program, bidang_urusan, tahun_anggaran,
     sumber_dana, pagu_anggaran_program, status_program, sumber_database, waktu_ekstraksi)
SELECT
    r.id,
    TRIM(r.id_program),
    TRIM(r.id_skpa),
    NULLIF(TRIM(r.kode_program), ''),
    REGEXP_REPLACE(TRIM(r.nama_program), '\\s+', ' '),
    ref.bidang_urusan,
    CAST(NULLIF(LEFT(TRIM(r.tahun_anggaran), 4), '') AS UNSIGNED),
    CASE LOWER(REGEXP_REPLACE(TRIM(r.sumber_dana), '\\s+', ' '))
        WHEN 'apba' THEN 'APBA'
        WHEN 'apbn' THEN 'APBN'
        WHEN 'hibah' THEN 'Non-APBA / Hibah'
        WHEN 'non-apba / hibah' THEN 'Non-APBA / Hibah'
        WHEN 'non apba / hibah' THEN 'Non-APBA / Hibah'
        ELSE REGEXP_REPLACE(TRIM(r.sumber_dana), '\\s+', ' ')
    END,
    CAST(NULLIF(TRIM(r.pagu_anggaran_program), '') AS DECIMAL(18,2)),
    CASE LOWER(REGEXP_REPLACE(TRIM(r.status_program), '\\s+', ' '))
        WHEN 'berjalan' THEN 'Berjalan'
        WHEN 'selesai' THEN 'Selesai'
        WHEN 'ditunda' THEN 'Ditunda'
        WHEN 'belum mulai' THEN 'Belum Mulai'
        ELSE REGEXP_REPLACE(TRIM(r.status_program), '\\s+', ' ')
    END,
    r.sumber_database,
    r.waktu_ekstraksi
FROM raw_data.raw_perencanaan_program r
LEFT JOIN staging_area.ref_skpa ref ON ref.id_skpa = TRIM(r.id_skpa);
-- @@
DELETE FROM staging_area.stg_perencanaan_kegiatan;
-- @@
INSERT INTO staging_area.stg_perencanaan_kegiatan
    (id, id_kegiatan, id_program, kode_kegiatan, nama_kegiatan, id_desa, nama_desa,
     id_kecamatan, nama_kecamatan, id_kabupaten_kota, nama_kabupaten_kota,
     pagu_anggaran_kegiatan, tanggal_mulai, tanggal_selesai, status_kegiatan,
     sumber_database, waktu_ekstraksi)
SELECT
    r.id,
    TRIM(r.id_kegiatan),
    TRIM(r.id_program),
    NULLIF(TRIM(r.kode_kegiatan), ''),
    REGEXP_REPLACE(TRIM(r.nama_kegiatan), '\\s+', ' '),
    -- Zero-pad kode wilayah: sumber menulis '1012' / '401' / '1' untuk kode
    -- yang sama dengan '01012' / '0401' / '01'. Tanpa padding, satu desa bisa
    -- muncul dua kali di dim_wilayah (uk_wilayah = id_desa).
    NULLIF(LPAD(TRIM(r.id_desa), 5, '0'), ''),
    REGEXP_REPLACE(TRIM(r.nama_desa), '\\s+', ' '),
    NULLIF(LPAD(TRIM(r.id_kecamatan), 4, '0'), ''),
    REGEXP_REPLACE(TRIM(r.nama_kecamatan), '\\s+', ' '),
    LPAD(TRIM(r.id_kabupaten_kota), 2, '0'),
    w.nama_kabupaten_kota,
    CAST(NULLIF(TRIM(r.pagu_anggaran_kegiatan), '') AS DECIMAL(18,2)),
    CASE
        WHEN r.tanggal_mulai IS NULL OR TRIM(r.tanggal_mulai) = '' THEN NULL
        WHEN TRIM(r.tanggal_mulai) IN ('0000-00-00', '1970-01-01') THEN NULL
        ELSE STR_TO_DATE(TRIM(r.tanggal_mulai), '%Y-%m-%d')
    END,
    CASE
        WHEN r.tanggal_selesai IS NULL OR TRIM(r.tanggal_selesai) = '' THEN NULL
        WHEN TRIM(r.tanggal_selesai) IN ('0000-00-00', '1970-01-01') THEN NULL
        ELSE STR_TO_DATE(TRIM(r.tanggal_selesai), '%Y-%m-%d')
    END,
    CASE LOWER(REGEXP_REPLACE(TRIM(r.status_kegiatan), '\\s+', ' '))
        WHEN 'berjalan' THEN 'Berjalan'
        WHEN 'selesai' THEN 'Selesai'
        WHEN 'terkendala' THEN 'Terkendala'
        WHEN 'ditunda' THEN 'Ditunda'
        WHEN 'belum mulai' THEN 'Belum Mulai'
        ELSE REGEXP_REPLACE(TRIM(r.status_kegiatan), '\\s+', ' ')
    END,
    r.sumber_database,
    r.waktu_ekstraksi
FROM raw_data.raw_perencanaan_kegiatan r
LEFT JOIN staging_area.ref_wilayah w
    ON w.id_kabupaten_kota = LPAD(TRIM(r.id_kabupaten_kota), 2, '0');
-- @@
DELETE FROM staging_area.stg_perencanaan_target;
-- @@
INSERT INTO staging_area.stg_perencanaan_target
    (id, id_target, id_kegiatan, tahun, triwulan, indikator_kinerja,
     target_fisik_nilai, satuan_fisik, target_persentase, target_anggaran,
     sumber_database, waktu_ekstraksi)
SELECT
    r.id,
    TRIM(r.id_target),
    TRIM(r.id_kegiatan),
    CAST(NULLIF(LEFT(TRIM(r.tahun), 4), '') AS UNSIGNED),
    CASE
        WHEN UPPER(TRIM(r.triwulan)) REGEXP '^TW[1-4]$' THEN UPPER(TRIM(r.triwulan))
        WHEN LOWER(TRIM(r.triwulan)) IN ('tahunan', 'annual') THEN 'Tahunan'
        ELSE REGEXP_REPLACE(TRIM(r.triwulan), '\\s+', ' ')
    END,
    REGEXP_REPLACE(TRIM(r.indikator_kinerja), '\\s+', ' '),
    CAST(NULLIF(TRIM(r.target_fisik_nilai), '') AS DECIMAL(12,2)),
    COALESCE(sat.satuan_kanonik, REGEXP_REPLACE(TRIM(r.satuan_fisik), '\\s+', ' ')),
    CAST(NULLIF(TRIM(r.target_persentase), '') AS DECIMAL(5,2)),
    CAST(NULLIF(TRIM(r.target_anggaran), '') AS DECIMAL(18,2)),
    r.sumber_database,
    r.waktu_ekstraksi
FROM raw_data.raw_perencanaan_target r
LEFT JOIN staging_area.ref_satuan sat
    ON sat.alias = LOWER(REGEXP_REPLACE(TRIM(r.satuan_fisik), '\\s+', ' '));
-- @@
DELETE FROM staging_area.stg_perencanaan_realisasi;
-- @@
-- Baris duplikat TIDAK dibuang: keduanya dimuat lalu ditandai
-- flag_anomali = 'Duplikat Laporan' agar muncul di Log Anomali halaman
-- Target & Realisasi. Tanggal tidak valid diisi fallback akhir triwulan.
-- Urutan prioritas flag: Tanggal > Duplikat > Jurnal Koreksi > Over-Target > Pagu Nol.
INSERT INTO staging_area.stg_perencanaan_realisasi
    (id, id_realisasi, id_kegiatan, id_target, tanggal_lapor, triwulan,
     realisasi_fisik_nilai, realisasi_fisik_persen, realisasi_anggaran,
     serapan_anggaran_persen, kendala_lapangan, is_anomali, flag_anomali,
     sumber_database, waktu_ekstraksi)
SELECT
    x.id,
    x.id_realisasi,
    x.id_kegiatan,
    x.id_target,
    CASE WHEN x.tanggal_valid = 1 THEN x.tanggal_parsed ELSE x.tanggal_fallback END,
    x.triwulan_canonical,
    x.realisasi_fisik_nilai,
    x.realisasi_fisik_persen,
    x.realisasi_anggaran,
    x.serapan_anggaran_persen,
    x.kendala_lapangan,
    CASE WHEN x.flag_anomali IS NULL THEN 0 ELSE 1 END,
    x.flag_anomali,
    x.sumber_database,
    x.waktu_ekstraksi
FROM (
    SELECT
        d.*,
        CASE
            WHEN d.tanggal_valid = 0 THEN 'Tanggal Tidak Valid'
            WHEN d.dup_count > 1 THEN 'Duplikat Laporan'
            WHEN d.realisasi_anggaran < 0 OR d.serapan_anggaran_persen < 0 THEN 'Jurnal Koreksi'
            WHEN d.realisasi_fisik_persen > 110 THEN 'Over-Target'
            WHEN COALESCE(d.pagu_kegiatan, 0) = 0 AND d.realisasi_anggaran > 0 THEN 'Pagu Nol'
            ELSE NULL
        END AS flag_anomali
    FROM (
        SELECT
            r.id,
            TRIM(r.id_realisasi) AS id_realisasi,
            TRIM(r.id_kegiatan) AS id_kegiatan,
            TRIM(r.id_target) AS id_target,
            REGEXP_REPLACE(TRIM(r.kendala_lapangan), '\\s+', ' ') AS kendala_lapangan,
            CASE
                WHEN UPPER(TRIM(r.triwulan)) REGEXP '^TW[1-4]$' THEN UPPER(TRIM(r.triwulan))
                ELSE REGEXP_REPLACE(TRIM(r.triwulan), '\\s+', ' ')
            END AS triwulan_canonical,
            CAST(NULLIF(TRIM(r.realisasi_fisik_nilai), '') AS DECIMAL(12,2)) AS realisasi_fisik_nilai,
            CAST(NULLIF(TRIM(r.realisasi_fisik_persen), '') AS DECIMAL(5,2)) AS realisasi_fisik_persen,
            CAST(NULLIF(TRIM(r.realisasi_anggaran), '') AS DECIMAL(18,2)) AS realisasi_anggaran,
            CAST(NULLIF(TRIM(r.serapan_anggaran_persen), '') AS DECIMAL(5,2)) AS serapan_anggaran_persen,
            r.sumber_database,
            r.waktu_ekstraksi,
            CASE
                WHEN r.tanggal_lapor IS NULL OR TRIM(r.tanggal_lapor) = '' THEN 0
                WHEN TRIM(r.tanggal_lapor) IN ('0000-00-00', '1970-01-01') THEN 0
                WHEN STR_TO_DATE(TRIM(r.tanggal_lapor), '%Y-%m-%d') IS NULL THEN 0
                ELSE 1
            END AS tanggal_valid,
            STR_TO_DATE(TRIM(r.tanggal_lapor), '%Y-%m-%d') AS tanggal_parsed,
            DATE_SUB(
                DATE_ADD(MAKEDATE(COALESCE(CAST(t.tahun AS UNSIGNED), 2026), 1),
                         INTERVAL (COALESCE(tw.tw_num, 4) * 3) MONTH),
                INTERVAL 1 DAY
            ) AS tanggal_fallback,
            k.pagu_anggaran_kegiatan AS pagu_kegiatan,
            COUNT(*) OVER (
                PARTITION BY TRIM(r.id_kegiatan), UPPER(TRIM(r.triwulan)),
                             TRIM(r.realisasi_fisik_nilai), TRIM(r.realisasi_anggaran),
                             LOWER(REGEXP_REPLACE(TRIM(r.kendala_lapangan), '\\s+', ' '))
            ) AS dup_count
        FROM raw_data.raw_perencanaan_realisasi r
        LEFT JOIN staging_area.stg_perencanaan_target t ON t.id_target = TRIM(r.id_target)
        LEFT JOIN staging_area.stg_perencanaan_kegiatan k ON k.id_kegiatan = TRIM(r.id_kegiatan)
        LEFT JOIN (
            SELECT 'TW1' AS tw, 1 AS tw_num UNION ALL
            SELECT 'TW2', 2 UNION ALL
            SELECT 'TW3', 3 UNION ALL
            SELECT 'TW4', 4
        ) tw ON tw.tw = UPPER(TRIM(r.triwulan))
    ) d
) x;
-- @@
DELETE FROM staging_area.stg_perencanaan_evaluasi;
-- @@
INSERT INTO staging_area.stg_perencanaan_evaluasi
    (id, id_evaluasi, id_program, id_kegiatan, id_realisasi, periode_evaluasi,
     tanggal_evaluasi, skor_capaian_kinerja, predikat_kinerja, status_tindak_lanjut,
     catatan_evaluasi, rekomendasi_kebijakan, evaluator_skpa, sumber_database, waktu_ekstraksi)
SELECT
    r.id,
    TRIM(r.id_evaluasi),
    NULLIF(TRIM(r.id_program), ''),
    NULLIF(TRIM(r.id_kegiatan), ''),
    NULLIF(TRIM(r.id_realisasi), ''),
    REGEXP_REPLACE(TRIM(r.periode_evaluasi), '\\s+', ' '),
    CASE
        WHEN r.tanggal_evaluasi IS NULL OR TRIM(r.tanggal_evaluasi) = '' THEN NULL
        WHEN TRIM(r.tanggal_evaluasi) IN ('0000-00-00', '1970-01-01') THEN NULL
        ELSE STR_TO_DATE(TRIM(r.tanggal_evaluasi), '%Y-%m-%d')
    END,
    CAST(NULLIF(TRIM(r.skor_capaian_kinerja), '') AS DECIMAL(5,2)),
    CASE LOWER(REGEXP_REPLACE(TRIM(r.predikat_kinerja), '\\s+', ' '))
        WHEN 'sangat tinggi' THEN 'Sangat Tinggi'
        WHEN 'tinggi' THEN 'Tinggi'
        WHEN 'sedang' THEN 'Sedang'
        WHEN 'rendah' THEN 'Rendah'
        WHEN 'sangat rendah' THEN 'Sangat Rendah'
        ELSE REGEXP_REPLACE(TRIM(r.predikat_kinerja), '\\s+', ' ')
    END,
    CASE LOWER(REGEXP_REPLACE(TRIM(r.status_tindak_lanjut), '\\s+', ' '))
        WHEN 'evaluasi ulang' THEN 'Evaluasi Ulang'
        WHEN 'perlu percepatan' THEN 'Perlu Percepatan'
        WHEN 'dipertahankan' THEN 'Dipertahankan'
        ELSE REGEXP_REPLACE(TRIM(r.status_tindak_lanjut), '\\s+', ' ')
    END,
    NULLIF(REGEXP_REPLACE(TRIM(r.catatan_evaluasi), '\\s+', ' '), ''),
    NULLIF(REGEXP_REPLACE(TRIM(r.rekomendasi_kebijakan), '\\s+', ' '), ''),
    NULLIF(REGEXP_REPLACE(TRIM(r.evaluator_skpa), '\\s+', ' '), ''),
    r.sumber_database,
    r.waktu_ekstraksi
FROM raw_data.raw_perencanaan_evaluasi r;

-- Load staging_area -> dwh (idempoten: INSERT ... ON DUPLICATE KEY UPDATE).
-- Aman dijalankan berulang: dimensi di-upsert, fakta di-upsert per business key,
-- lalu baris fakta yang sudah tidak ada di staging dibersihkan.
-- Pemisah statement: baris berisi "-- @@"

-- ============================================================
-- 1. Dimensi SKPA
-- ============================================================
INSERT INTO dwh.dim_perencanaan_skpa
    (id_skpa, kode_skpa, nama_skpa, bidang_urusan, sumber_database, waktu_load)
SELECT
    s.id_skpa,
    s.kode_skpa,
    s.nama_skpa,
    s.bidang_urusan,
    s.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_skpa s
ON DUPLICATE KEY UPDATE
    kode_skpa = VALUES(kode_skpa),
    nama_skpa = VALUES(nama_skpa),
    bidang_urusan = VALUES(bidang_urusan),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 2. Dimensi Program (skpa_key di-resolve lewat id_skpa)
-- ============================================================
INSERT INTO dwh.dim_perencanaan_program
    (skpa_key, id_program, kode_program, nama_program, bidang_urusan, tahun_anggaran,
     sumber_dana, pagu_anggaran_program, status_program, sumber_database, waktu_load)
SELECT
    s.skpa_key,
    p.id_program,
    p.kode_program,
    p.nama_program,
    p.bidang_urusan,
    p.tahun_anggaran,
    p.sumber_dana,
    p.pagu_anggaran_program,
    p.status_program,
    p.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_program p
LEFT JOIN dwh.dim_perencanaan_skpa s ON s.id_skpa = p.id_skpa
ON DUPLICATE KEY UPDATE
    skpa_key = VALUES(skpa_key),
    kode_program = VALUES(kode_program),
    nama_program = VALUES(nama_program),
    bidang_urusan = VALUES(bidang_urusan),
    tahun_anggaran = VALUES(tahun_anggaran),
    sumber_dana = VALUES(sumber_dana),
    pagu_anggaran_program = VALUES(pagu_anggaran_program),
    status_program = VALUES(status_program),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 3. Dimensi Wilayah (1 baris per desa, nama kab/kota kanonik dari ref)
-- ============================================================
INSERT INTO dwh.dim_perencanaan_wilayah
    (id_desa, nama_desa, id_kecamatan, nama_kecamatan, id_kabupaten_kota,
     nama_kabupaten_kota, sumber_database, waktu_load)
SELECT DISTINCT
    k.id_desa,
    k.nama_desa,
    k.id_kecamatan,
    k.nama_kecamatan,
    k.id_kabupaten_kota,
    w.nama_kabupaten_kota,
    k.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_kegiatan k
INNER JOIN staging_area.ref_wilayah w ON w.id_kabupaten_kota = k.id_kabupaten_kota
WHERE k.id_desa IS NOT NULL AND k.id_desa <> ''
ON DUPLICATE KEY UPDATE
    nama_desa = VALUES(nama_desa),
    id_kecamatan = VALUES(id_kecamatan),
    nama_kecamatan = VALUES(nama_kecamatan),
    id_kabupaten_kota = VALUES(id_kabupaten_kota),
    nama_kabupaten_kota = VALUES(nama_kabupaten_kota),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 4. Dimensi Kegiatan
-- ============================================================
INSERT INTO dwh.dim_perencanaan_kegiatan
    (program_key, wilayah_key, id_kegiatan, kode_kegiatan, nama_kegiatan,
     pagu_anggaran_kegiatan, tanggal_mulai, tanggal_selesai, status_kegiatan,
     sumber_database, waktu_load)
SELECT
    p.program_key,
    w.wilayah_key,
    k.id_kegiatan,
    k.kode_kegiatan,
    k.nama_kegiatan,
    k.pagu_anggaran_kegiatan,
    k.tanggal_mulai,
    k.tanggal_selesai,
    k.status_kegiatan,
    k.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_kegiatan k
LEFT JOIN dwh.dim_perencanaan_program p ON p.id_program = k.id_program
LEFT JOIN dwh.dim_perencanaan_wilayah w ON w.id_desa = k.id_desa
ON DUPLICATE KEY UPDATE
    program_key = VALUES(program_key),
    wilayah_key = VALUES(wilayah_key),
    kode_kegiatan = VALUES(kode_kegiatan),
    nama_kegiatan = VALUES(nama_kegiatan),
    pagu_anggaran_kegiatan = VALUES(pagu_anggaran_kegiatan),
    tanggal_mulai = VALUES(tanggal_mulai),
    tanggal_selesai = VALUES(tanggal_selesai),
    status_kegiatan = VALUES(status_kegiatan),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 5. Dimensi Waktu (hanya tanggal yang dipakai fakta)
--    waktu_key = YYYYMMDD
-- ============================================================
INSERT INTO dwh.dim_perencanaan_waktu
    (waktu_key, tanggal, hari, bulan, nama_bulan, kuartal, tahun, waktu_load)
SELECT
    CAST(DATE_FORMAT(d.tgl, '%Y%m%d') AS UNSIGNED),
    d.tgl,
    DAY(d.tgl),
    MONTH(d.tgl),
    ELT(MONTH(d.tgl), 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'),
    QUARTER(d.tgl),
    YEAR(d.tgl),
    NOW()
FROM (
    SELECT DISTINCT tanggal_lapor AS tgl
    FROM staging_area.stg_perencanaan_realisasi
    WHERE tanggal_lapor IS NOT NULL
    UNION
    SELECT DISTINCT tanggal_evaluasi AS tgl
    FROM staging_area.stg_perencanaan_evaluasi
    WHERE tanggal_evaluasi IS NOT NULL
) d
ON DUPLICATE KEY UPDATE
    tanggal = VALUES(tanggal),
    hari = VALUES(hari),
    bulan = VALUES(bulan),
    nama_bulan = VALUES(nama_bulan),
    kuartal = VALUES(kuartal),
    tahun = VALUES(tahun);
-- @@
-- ============================================================
-- 6. Fakta Realisasi
--    Skor & metrik target diambil dari target (TRG-*), realisasi dari RLS-*.
-- ============================================================
INSERT INTO dwh.fact_perencanaan_realisasi
    (kegiatan_key, program_key, skpa_key, wilayah_key, waktu_key, id_realisasi, id_target,
     tahun, triwulan, indikator_kinerja, satuan_fisik, target_fisik_nilai, target_anggaran,
     realisasi_fisik_nilai, realisasi_fisik_persen, realisasi_anggaran, serapan_anggaran_persen,
     kendala_lapangan, is_anomali, flag_anomali, sumber_database, waktu_load)
SELECT
    k.kegiatan_key,
    k.program_key,
    p.skpa_key,
    k.wilayah_key,
    wt.waktu_key,
    r.id_realisasi,
    r.id_target,
    t.tahun,
    r.triwulan,
    t.indikator_kinerja,
    t.satuan_fisik,
    t.target_fisik_nilai,
    t.target_anggaran,
    r.realisasi_fisik_nilai,
    r.realisasi_fisik_persen,
    r.realisasi_anggaran,
    r.serapan_anggaran_persen,
    r.kendala_lapangan,
    COALESCE(r.is_anomali, 0),
    r.flag_anomali,
    r.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_realisasi r
LEFT JOIN staging_area.stg_perencanaan_target t ON t.id_target = r.id_target
LEFT JOIN dwh.dim_perencanaan_kegiatan k ON k.id_kegiatan = r.id_kegiatan
LEFT JOIN dwh.dim_perencanaan_program p ON p.program_key = k.program_key
LEFT JOIN dwh.dim_perencanaan_waktu wt ON wt.tanggal = r.tanggal_lapor
ON DUPLICATE KEY UPDATE
    kegiatan_key = VALUES(kegiatan_key),
    program_key = VALUES(program_key),
    skpa_key = VALUES(skpa_key),
    wilayah_key = VALUES(wilayah_key),
    waktu_key = VALUES(waktu_key),
    id_target = VALUES(id_target),
    tahun = VALUES(tahun),
    triwulan = VALUES(triwulan),
    indikator_kinerja = VALUES(indikator_kinerja),
    satuan_fisik = VALUES(satuan_fisik),
    target_fisik_nilai = VALUES(target_fisik_nilai),
    target_anggaran = VALUES(target_anggaran),
    realisasi_fisik_nilai = VALUES(realisasi_fisik_nilai),
    realisasi_fisik_persen = VALUES(realisasi_fisik_persen),
    realisasi_anggaran = VALUES(realisasi_anggaran),
    serapan_anggaran_persen = VALUES(serapan_anggaran_persen),
    kendala_lapangan = VALUES(kendala_lapangan),
    is_anomali = VALUES(is_anomali),
    flag_anomali = VALUES(flag_anomali),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 7. Fakta Evaluasi
-- ============================================================
INSERT INTO dwh.fact_perencanaan_evaluasi
    (program_key, kegiatan_key, skpa_key, wilayah_key, waktu_key, id_evaluasi, id_realisasi,
     periode_evaluasi, skor_capaian_kinerja, predikat_kinerja, status_tindak_lanjut,
     catatan_evaluasi, rekomendasi_kebijakan, evaluator_skpa, sumber_database, waktu_load)
SELECT
    p.program_key,
    k.kegiatan_key,
    p.skpa_key,
    k.wilayah_key,
    wt.waktu_key,
    e.id_evaluasi,
    e.id_realisasi,
    e.periode_evaluasi,
    e.skor_capaian_kinerja,
    e.predikat_kinerja,
    e.status_tindak_lanjut,
    e.catatan_evaluasi,
    e.rekomendasi_kebijakan,
    e.evaluator_skpa,
    e.sumber_database,
    NOW()
FROM staging_area.stg_perencanaan_evaluasi e
LEFT JOIN dwh.dim_perencanaan_program p ON p.id_program = e.id_program
LEFT JOIN dwh.dim_perencanaan_kegiatan k ON k.id_kegiatan = e.id_kegiatan
LEFT JOIN dwh.dim_perencanaan_waktu wt ON wt.tanggal = e.tanggal_evaluasi
ON DUPLICATE KEY UPDATE
    program_key = VALUES(program_key),
    kegiatan_key = VALUES(kegiatan_key),
    skpa_key = VALUES(skpa_key),
    wilayah_key = VALUES(wilayah_key),
    waktu_key = VALUES(waktu_key),
    id_realisasi = VALUES(id_realisasi),
    periode_evaluasi = VALUES(periode_evaluasi),
    skor_capaian_kinerja = VALUES(skor_capaian_kinerja),
    predikat_kinerja = VALUES(predikat_kinerja),
    status_tindak_lanjut = VALUES(status_tindak_lanjut),
    catatan_evaluasi = VALUES(catatan_evaluasi),
    rekomendasi_kebijakan = VALUES(rekomendasi_kebijakan),
    evaluator_skpa = VALUES(evaluator_skpa),
    sumber_database = VALUES(sumber_database),
    waktu_load = NOW();
-- @@
-- ============================================================
-- 8. Bersihkan fakta yang tidak ada lagi di staging (full extract)
-- ============================================================
DELETE f FROM dwh.fact_perencanaan_realisasi f
LEFT JOIN staging_area.stg_perencanaan_realisasi s ON s.id_realisasi = f.id_realisasi
WHERE s.id_realisasi IS NULL;
-- @@
DELETE f FROM dwh.fact_perencanaan_evaluasi f
LEFT JOIN staging_area.stg_perencanaan_evaluasi s ON s.id_evaluasi = f.id_evaluasi
WHERE s.id_evaluasi IS NULL;

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema DWH modul Perencanaan.
 *
 * Tabel dwh.dim_perencanaan_* / dwh.fact_perencanaan_* sudah ada di Aiven.
 * Migration ini idempoten: setiap create dijaga hasTable(), setiap kolom baru
 * dijaga hasColumn(), sehingga aman dijalankan pada database yang sudah terisi.
 */
return new class extends Migration
{
    private string $conn = 'mysql';

    public function up(): void
    {
        $schema = Schema::connection($this->conn);

        // ---------------- Referensi staging (kanonik) ----------------
        // Kolom referensi wajib se-collation dengan tabel staging/raw
        // (utf8mb4_0900_ai_ci). Kalau mengikuti collation koneksi Laravel
        // (unicode_ci), join ke kolom staging gagal dengan error 1267.
        if (! $schema->hasTable('staging_area.ref_skpa')) {
            $schema->create('staging_area.ref_skpa', function (Blueprint $table) {
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->string('id_skpa', 20)->primary();
                $table->string('nama_skpa', 200);
                $table->string('bidang_urusan', 150);
            });
        }

        if (! $schema->hasTable('staging_area.ref_wilayah')) {
            $schema->create('staging_area.ref_wilayah', function (Blueprint $table) {
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->char('id_kabupaten_kota', 2)->primary();
                $table->string('nama_kabupaten_kota', 150);
                $table->string('jenis', 20);
            });
        }

        if (! $schema->hasTable('staging_area.ref_satuan')) {
            $schema->create('staging_area.ref_satuan', function (Blueprint $table) {
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->string('alias', 50)->primary();
                $table->string('satuan_kanonik', 50);
            });
        }

        // ---------------- Dimensi ----------------
        if (! $schema->hasTable('dwh.dim_perencanaan_skpa')) {
            $schema->create('dwh.dim_perencanaan_skpa', function (Blueprint $table) {
                $table->increments('skpa_key');
                $table->string('id_skpa', 20)->unique('uk_skpa');
                $table->string('kode_skpa', 30)->nullable();
                $table->string('nama_skpa', 200)->nullable();
                $table->string('bidang_urusan', 150)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        if (! $schema->hasTable('dwh.dim_perencanaan_program')) {
            $schema->create('dwh.dim_perencanaan_program', function (Blueprint $table) {
                $table->increments('program_key');
                $table->integer('skpa_key')->nullable()->index('idx_program_skpa');
                $table->string('id_program', 20)->unique('uk_program');
                $table->string('kode_program', 30)->nullable();
                $table->string('nama_program', 250)->nullable();
                $table->string('bidang_urusan', 150)->nullable();
                $table->year('tahun_anggaran')->nullable();
                $table->string('sumber_dana', 30)->nullable();
                $table->decimal('pagu_anggaran_program', 18, 2)->nullable();
                $table->string('status_program', 30)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        if (! $schema->hasTable('dwh.dim_perencanaan_kegiatan')) {
            $schema->create('dwh.dim_perencanaan_kegiatan', function (Blueprint $table) {
                $table->bigIncrements('kegiatan_key');
                $table->integer('program_key')->nullable()->index('idx_kegiatan_program');
                $table->integer('wilayah_key')->nullable()->index('idx_kegiatan_wilayah');
                $table->string('id_kegiatan', 20)->unique('uk_kegiatan');
                $table->string('kode_kegiatan', 40)->nullable();
                $table->string('nama_kegiatan', 300)->nullable();
                $table->decimal('pagu_anggaran_kegiatan', 18, 2)->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('status_kegiatan', 30)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        if (! $schema->hasTable('dwh.dim_perencanaan_waktu')) {
            $schema->create('dwh.dim_perencanaan_waktu', function (Blueprint $table) {
                $table->integer('waktu_key')->primary();
                $table->date('tanggal');
                $table->integer('hari')->nullable();
                $table->integer('bulan')->nullable();
                $table->string('nama_bulan', 20)->nullable();
                $table->integer('kuartal')->nullable();
                $table->integer('tahun')->nullable();
                $table->dateTime('waktu_load');
            });
        }

        if (! $schema->hasTable('dwh.dim_perencanaan_wilayah')) {
            $schema->create('dwh.dim_perencanaan_wilayah', function (Blueprint $table) {
                $table->increments('wilayah_key');
                $table->string('id_desa', 10)->unique('uk_wilayah');
                $table->string('nama_desa', 150)->nullable();
                $table->string('id_kecamatan', 10)->nullable();
                $table->string('nama_kecamatan', 150)->nullable();
                $table->char('id_kabupaten_kota', 2)->nullable();
                $table->string('nama_kabupaten_kota', 150)->nullable();
                $table->string('nama_provinsi', 100)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        // ---------------- Fakta ----------------
        if (! $schema->hasTable('dwh.fact_perencanaan_realisasi')) {
            $schema->create('dwh.fact_perencanaan_realisasi', function (Blueprint $table) {
                $table->bigIncrements('realisasi_key');
                $table->bigInteger('kegiatan_key')->nullable()->index('idx_fact_realisasi_kegiatan');
                $table->integer('program_key')->nullable()->index('idx_fact_realisasi_program');
                $table->integer('skpa_key')->nullable()->index('idx_fact_realisasi_skpa');
                $table->integer('wilayah_key')->nullable()->index('idx_fact_realisasi_wilayah');
                $table->integer('waktu_key')->nullable()->index('idx_fact_realisasi_waktu');
                $table->string('id_realisasi', 20)->unique('uk_fact_realisasi');
                $table->string('id_target', 20)->nullable();
                $table->year('tahun')->nullable();
                $table->string('triwulan', 10)->nullable();
                $table->string('indikator_kinerja', 300)->nullable();
                $table->string('satuan_fisik', 50)->nullable();
                $table->decimal('target_fisik_nilai', 12, 2)->nullable();
                $table->decimal('target_anggaran', 18, 2)->nullable();
                $table->decimal('realisasi_fisik_nilai', 12, 2)->nullable();
                $table->decimal('realisasi_fisik_persen', 5, 2)->nullable();
                $table->decimal('realisasi_anggaran', 18, 2)->nullable();
                $table->decimal('serapan_anggaran_persen', 5, 2)->nullable();
                $table->text('kendala_lapangan')->nullable();
                $table->boolean('is_anomali')->default(false);
                $table->string('flag_anomali', 50)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        if (! $schema->hasTable('dwh.fact_perencanaan_evaluasi')) {
            $schema->create('dwh.fact_perencanaan_evaluasi', function (Blueprint $table) {
                $table->bigIncrements('evaluasi_key');
                $table->integer('program_key')->nullable()->index('idx_fact_evaluasi_program');
                $table->bigInteger('kegiatan_key')->nullable()->index('idx_fact_evaluasi_kegiatan');
                $table->integer('skpa_key')->nullable()->index('idx_fact_evaluasi_skpa');
                $table->integer('wilayah_key')->nullable()->index('idx_fact_evaluasi_wilayah');
                $table->integer('waktu_key')->nullable()->index('idx_fact_evaluasi_waktu');
                $table->string('id_evaluasi', 20)->unique('uk_fact_evaluasi');
                $table->string('id_realisasi', 20)->nullable();
                $table->string('periode_evaluasi', 30)->nullable();
                $table->decimal('skor_capaian_kinerja', 5, 2)->nullable();
                $table->string('predikat_kinerja', 30)->nullable();
                $table->string('status_tindak_lanjut', 30)->nullable();
                $table->text('catatan_evaluasi')->nullable();
                $table->text('rekomendasi_kebijakan')->nullable();
                $table->string('evaluator_skpa', 150)->nullable();
                $table->string('sumber_database', 100)->nullable();
                $table->dateTime('waktu_load');
            });
        }

        // ---------------- Kolom tambahan (tabel sudah ada) ----------------
        if (! $schema->hasColumn('staging_area.stg_perencanaan_realisasi', 'flag_anomali')) {
            $schema->table('staging_area.stg_perencanaan_realisasi', function (Blueprint $table) {
                $table->string('flag_anomali', 50)->nullable()->after('is_anomali');
            });
        }

        if (! $schema->hasColumn('dwh.fact_perencanaan_realisasi', 'flag_anomali')) {
            $schema->table('dwh.fact_perencanaan_realisasi', function (Blueprint $table) {
                $table->string('flag_anomali', 50)->nullable()->after('is_anomali');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus tabel DWH: data hasil ETL tidak boleh hilang
        // hanya karena rollback migration. Hapus manual bila benar-benar perlu.
    }
};

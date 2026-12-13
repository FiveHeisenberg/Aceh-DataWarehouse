<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ETL modul Perencanaan: raw_data -> staging_area -> dwh -> gate validasi.
 *
 * Semua logika transform ada di database/sql/perencanaan/*.sql supaya sumber
 * kebenarannya satu: dipakai command ini (lokal/CI) maupun DAG Airflow
 * (dags/perencanaan.py membaca file yang sama).
 *
 *   php artisan perencanaan:etl
 *   php artisan perencanaan:etl --only=dwh
 *   php artisan perencanaan:etl --validate-only
 */
class PerencanaanEtlCommand extends Command
{
    protected $signature = 'perencanaan:etl
                            {--only= : Jalankan satu langkah saja (ref|staging|dwh)}
                            {--skip-validate : Lewati gate validasi}
                            {--validate-only : Hanya jalankan gate validasi}';

    protected $description = 'ETL modul Perencanaan: normalisasi staging lalu load ke DWH + gate validasi';

    private const STEP_FILES = [
        'ref' => '00_ref.sql',
        'staging' => '10_staging.sql',
        'dwh' => '20_dwh.sql',
    ];

    public function handle(): int
    {
        $db = DB::connection('mysql');
        $sqlPath = database_path('sql/perencanaan');

        // Tabel DWH/raw memakai utf8mb4_0900_ai_ci, sedangkan koneksi Laravel
        // default utf8mb4_unicode_ci. REGEXP_REPLACE() mengembalikan string
        // dengan collation koneksi, sehingga COALESCE/UNION dengan kolom tabel
        // gagal (error 1267). Samakan collation sesi, bukan collation global.
        $db->unprepared("SET SESSION collation_connection = 'utf8mb4_0900_ai_ci'");

        if ($this->option('validate-only')) {
            return $this->runValidation($sqlPath);
        }

        $only = $this->option('only');
        $steps = $only ? [$only] : array_keys(self::STEP_FILES);

        foreach ($steps as $step) {
            if (! isset(self::STEP_FILES[$step])) {
                $this->error("Langkah tidak dikenal: {$step}. Pilihan: ".implode(', ', array_keys(self::STEP_FILES)));

                return self::FAILURE;
            }

            $this->info("==> {$step}: ".self::STEP_FILES[$step]);
            $start = microtime(true);
            $executed = $this->runSqlFile($db, $sqlPath.'/'.self::STEP_FILES[$step]);
            $this->line(sprintf('    %d statement dalam %.2f detik', $executed, microtime(true) - $start));
        }

        $this->newLine();
        $this->table(
            ['Tabel', 'Baris'],
            [
                ['dwh.dim_perencanaan_skpa', $db->table('dwh.dim_perencanaan_skpa')->count()],
                ['dwh.dim_perencanaan_program', $db->table('dwh.dim_perencanaan_program')->count()],
                ['dwh.dim_perencanaan_kegiatan', $db->table('dwh.dim_perencanaan_kegiatan')->count()],
                ['dwh.dim_perencanaan_wilayah', $db->table('dwh.dim_perencanaan_wilayah')->count()],
                ['dwh.dim_perencanaan_waktu', $db->table('dwh.dim_perencanaan_waktu')->count()],
                ['dwh.fact_perencanaan_realisasi', $db->table('dwh.fact_perencanaan_realisasi')->count()],
                ['dwh.fact_perencanaan_evaluasi', $db->table('dwh.fact_perencanaan_evaluasi')->count()],
            ]
        );

        if ($this->option('skip-validate')) {
            $this->warn('Gate validasi dilewati (--skip-validate).');

            return self::SUCCESS;
        }

        return $this->runValidation($sqlPath);
    }

    /**
     * @return int jumlah statement yang dieksekusi
     */
    private function runSqlFile(Connection $db, string $file): int
    {
        if (! is_file($file)) {
            throw new RuntimeException("File SQL tidak ditemukan: {$file}");
        }

        $statements = $this->splitStatements((string) file_get_contents($file));

        foreach ($statements as $sql) {
            $db->unprepared($sql);
        }

        return count($statements);
    }

    /**
     * Pisahkan file SQL pada baris penanda "-- @@" (satu statement per potongan).
     *
     * @return list<string>
     */
    private function splitStatements(string $content): array
    {
        $parts = preg_split('/^\s*--\s*@@\s*$/m', $content) ?: [];
        $parts = array_map('trim', $parts);
        $parts = array_map(fn (string $sql) => rtrim($sql, "; \t\n\r"), $parts);

        return array_values(array_filter($parts, fn (string $sql) => $sql !== ''));
    }

    private function runValidation(string $sqlPath): int
    {
        $this->newLine();
        $this->info('==> Gate validasi');

        $db = DB::connection('mysql');
        $db->unprepared("SET SESSION collation_connection = 'utf8mb4_0900_ai_ci'");

        $rows = $db->select(
            implode("\nUNION ALL\n", $this->splitStatements((string) file_get_contents($sqlPath.'/30_validate.sql')))
        );

        $failed = 0;
        $table = [];

        foreach ($rows as $row) {
            $ok = strtoupper((string) $row->status) === 'PASS';
            $failed += $ok ? 0 : 1;
            $table[] = [
                $row->check_name,
                $row->value,
                $row->expected,
                $ok ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            ];
        }

        $this->table(['Check', 'Nilai', 'Harapan', 'Status'], $table);

        if ($failed > 0) {
            $this->error("{$failed} gate gagal. Data DWH belum layak dipakai halaman Perencanaan.");

            return self::FAILURE;
        }

        $this->info('Semua gate lulus.');

        return self::SUCCESS;
    }
}

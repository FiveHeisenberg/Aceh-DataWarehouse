<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class KetenagakerjaanQueryService
{
    public function load(): array
    {
        $db = DB::connection('mysql');
        $rows = fn ($sql) => collect($db->select($sql));
        // Only the warehouse person key leaves SQL. Pick one latest residence per NIK.
        $people = $rows("
            SELECT p.pencaker_key person, p.pendidikan_terakhir education, p.keahlian_utama skill,
                   p.jenis_kelamin gender, p.status_bekerja employment, r.region, r.residence_date
            FROM dwh.dim_pencaker p
            LEFT JOIN (
                SELECT d.nik, TRIM(REPLACE(l.nama_kabupaten_kota,'Kabupaten ','')) region,
                       t.tanggal residence_date,
                       ROW_NUMBER() OVER (PARTITION BY d.nik ORDER BY t.tanggal DESC, f.fact_dukcapil_penduduk_key DESC) rn
                FROM dwh.dim_dukcapil_penduduk d
                JOIN dwh.fact_dukcapil_penduduk f USING(penduduk_key)
                JOIN dwh.dim_wilayah_penduduk l USING(wilayah_key)
                JOIN dwh.dim_waktu t ON t.waktu_key=f.waktu_key
                WHERE l.nama_provinsi='Aceh'
            ) r ON BINARY p.nik=r.nik AND r.rn=1
        ")->keyBy('person');

        $companies = $rows('SELECT perusahaan_key company, nama_perusahaan employer, sektor_industri sector,
            jml_pekerja_tetap permanent, jml_pekerja_kontrak contract, status_bpjs bpjs FROM dwh.dim_perusahaan');
        // The source vacancy ID is not the dimension surrogate. Only use the latest
        // extraction for quotas and IDs, and keep future openings out of the totals.
        $jobs = $rows("SELECT r.id_lowongan id, r.posisi_jabatan title, r.syarat_pendidikan education,
            r.kuota_penerimaan quota, r.tanggal_buka date, r.tanggal_tutup closing,
            c.nama_perusahaan employer, c.sektor_industri sector, c.perusahaan_key company,
            IF(r.status_aktif=1,'Aktif','Tutup') status, r.waktu_ekstraksi extracted
            FROM raw_data.raw_tb_lowongan r LEFT JOIN dwh.dim_perusahaan c ON BINARY r.nib_perusahaan=c.nib
            WHERE r.waktu_ekstraksi=(SELECT MAX(waktu_ekstraksi) FROM raw_data.raw_tb_lowongan)
            AND r.tanggal_buka<=DATE(r.waktu_ekstraksi)")->keyBy('id');
        $placements = $rows('SELECT p.pencaker_key person,p.id_lowongan job,t.tanggal date,p.jenis_kontrak contract
            FROM dwh.fact_penempatan p LEFT JOIN dwh.dim_waktu t USING(waktu_key) ORDER BY t.tanggal');
        $programs = $rows("SELECT pelatihan_key program,id_pelatihan id,nama_program title,jenis_kejuruan sector,
            kuota_peserta quota,tanggal_pelaksanaan date,
            IF(tanggal_pelaksanaan>DATE(waktu_load),'Terjadwal','Tanggal tercapai') status FROM dwh.dim_pelatihan")->keyBy('program');
        $entries = $rows('SELECT pencaker_key person,pelatihan_key program,tanggal_daftar date,status_peserta status
            FROM dwh.fact_peserta_pelatihan');
        $cases = $rows('SELECT f.id_kasus id,f.kategori_kasus title,f.status_penyelesaian status,t.tanggal date,
            c.nama_perusahaan employer,c.sektor_industri sector,f.perusahaan_key company
            FROM dwh.fact_kasus_hi f LEFT JOIN dwh.dim_perusahaan c USING(perusahaan_key)
            LEFT JOIN dwh.dim_waktu t USING(waktu_key)');
        $loads = $rows(collect(['dim_pencaker', 'dim_perusahaan', 'dim_lowongan', 'dim_pelatihan', 'fact_lowongan',
            'fact_penempatan', 'fact_peserta_pelatihan', 'fact_kasus_hi'])->map(fn ($table) => "SELECT '$table' source, COUNT(*) total, MAX(waktu_load) loaded FROM dwh.$table")->implode(' UNION ALL '));
        $cutoff = substr($loads->max('loaded'), 0, 10);
        foreach ($placements as $row) {
            $job = $jobs->get($row->job);
            $row->valid = $job && $row->date && $row->date >= $job->date && (! $job->closing || $row->date <= $job->closing);
            $row->days = $row->valid ? self::days($job->date, $row->date) : null;
        }
        foreach ([$placements, $entries] as $items) {
            foreach ($items as $row) {
                $row->region = $people->get($row->person)?->region;
            }
        }

        return compact('people', 'companies', 'jobs', 'placements', 'programs', 'entries', 'cases', 'loads', 'cutoff');
    }

    public static function days(string $start, string $end): int
    {
        return (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days;
    }
}

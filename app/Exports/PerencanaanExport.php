<?php

namespace App\Exports;

use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export modul Perencanaan.
 *
 * Tiga jenis lembar sesuai halaman: `evaluasi`, `program`, `target`.
 * Agregat/daftar money & volume mengecualikan baris `Duplikat Laporan`
 * (konsisten dengan PerencanaanController).
 */
class PerencanaanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected string $type;

    protected int $tahun;

    protected ?string $skpa;

    public function __construct(string $type = 'evaluasi', array $params = [])
    {
        $this->type = $type;
        $this->tahun = (int) ($params['tahun'] ?? date('Y'));
        $this->skpa = $params['skpa'] ?? null;
    }

    public function collection(): Enumerable
    {
        $db = DB::connection('mysql');

        return match ($this->type) {
            'program' => $this->programRows($db),
            'target' => $this->targetRows($db),
            default => $this->evaluasiRows($db),
        };
    }

    private function evaluasiRows($db): Enumerable
    {
        $query = $db->table('dwh.fact_perencanaan_evaluasi as e')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'e.skpa_key')
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'e.wilayah_key')
            ->leftJoin('dwh.dim_perencanaan_waktu as wt', 'wt.waktu_key', '=', 'e.waktu_key')
            ->where('wt.tahun', $this->tahun)
            ->select(
                'e.id_evaluasi',
                'e.periode_evaluasi',
                's.nama_skpa',
                'w.nama_kabupaten_kota',
                'e.skor_capaian_kinerja',
                'e.predikat_kinerja',
                'e.status_tindak_lanjut',
                'e.catatan_evaluasi',
                'e.rekomendasi_kebijakan',
                'e.evaluator_skpa'
            );

        if ($this->skpa) {
            $query->where('s.nama_skpa', $this->skpa);
        }

        return $query->orderBy('e.skor_capaian_kinerja')->get();
    }

    private function programRows($db): Enumerable
    {
        $query = $db->table('dwh.dim_perencanaan_program as p')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'p.skpa_key')
            ->where('p.tahun_anggaran', $this->tahun)
            ->select(
                'p.id_program',
                'p.kode_program',
                'p.nama_program',
                's.nama_skpa',
                'p.bidang_urusan',
                'p.tahun_anggaran',
                'p.sumber_dana',
                'p.pagu_anggaran_program',
                'p.status_program'
            );

        if ($this->skpa) {
            $query->where('s.nama_skpa', $this->skpa);
        }

        return $query->orderByDesc('p.pagu_anggaran_program')->get();
    }

    private function targetRows($db): Enumerable
    {
        $query = $db->table('dwh.fact_perencanaan_realisasi as f')
            ->join('dwh.dim_perencanaan_kegiatan as k', 'k.kegiatan_key', '=', 'f.kegiatan_key')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'f.skpa_key')
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->where('f.tahun', $this->tahun)
            ->whereRaw("COALESCE(f.flag_anomali, '') <> 'Duplikat Laporan'")
            ->select(
                'f.id_realisasi',
                'k.id_kegiatan',
                'k.nama_kegiatan',
                's.nama_skpa',
                'w.nama_kabupaten_kota',
                'f.triwulan',
                'f.satuan_fisik',
                'f.target_fisik_nilai',
                'f.realisasi_fisik_nilai',
                'f.realisasi_fisik_persen',
                'f.target_anggaran',
                'f.realisasi_anggaran',
                'f.serapan_anggaran_persen',
                'f.kendala_lapangan',
                'f.flag_anomali'
            );

        if ($this->skpa) {
            $query->where('s.nama_skpa', $this->skpa);
        }

        return $query->orderBy('f.id_realisasi')->get();
    }

    public function headings(): array
    {
        return match ($this->type) {
            'program' => [
                'ID Program', 'Kode', 'Nama Program', 'SKPA', 'Bidang Urusan',
                'Tahun', 'Sumber Dana', 'Pagu (Rp)', 'Status',
            ],
            'target' => [
                'ID Realisasi', 'ID Kegiatan', 'Kegiatan', 'SKPA', 'Kabupaten/Kota',
                'Triwulan', 'Satuan', 'Target Fisik', 'Realisasi Fisik', 'Capaian Fisik (%)',
                'Target Anggaran (Rp)', 'Realisasi Anggaran (Rp)', 'Serapan (%)',
                'Kendala Lapangan', 'Flag Anomali',
            ],
            default => [
                'ID Evaluasi', 'Periode', 'SKPA', 'Kabupaten/Kota', 'Skor',
                'Predikat', 'Tindak Lanjut', 'Catatan', 'Rekomendasi', 'Evaluator',
            ],
        };
    }

    public function map($row): array
    {
        return match ($this->type) {
            'program' => [
                $row->id_program,
                $row->kode_program,
                $row->nama_program,
                $row->nama_skpa,
                $row->bidang_urusan,
                $row->tahun_anggaran,
                $row->sumber_dana,
                (float) $row->pagu_anggaran_program,
                $row->status_program,
            ],
            'target' => [
                $row->id_realisasi,
                $row->id_kegiatan,
                $row->nama_kegiatan,
                $row->nama_skpa,
                $row->nama_kabupaten_kota ?? '-',
                $row->triwulan,
                $row->satuan_fisik,
                (float) $row->target_fisik_nilai,
                (float) $row->realisasi_fisik_nilai,
                (float) $row->realisasi_fisik_persen,
                (float) $row->target_anggaran,
                (float) $row->realisasi_anggaran,
                (float) $row->serapan_anggaran_persen,
                trim((string) $row->kendala_lapangan),
                $row->flag_anomali,
            ],
            default => [
                $row->id_evaluasi,
                $row->periode_evaluasi,
                $row->nama_skpa,
                $row->nama_kabupaten_kota ?? '-',
                (float) $row->skor_capaian_kinerja,
                $row->predikat_kinerja,
                $row->status_tindak_lanjut,
                trim((string) $row->catatan_evaluasi),
                trim((string) $row->rekomendasi_kebijakan),
                $row->evaluator_skpa,
            ],
        };
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0D7A5F'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function title(): string
    {
        return ucfirst($this->type).' Perencanaan '.$this->tahun;
    }
}

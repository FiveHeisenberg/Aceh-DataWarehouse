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

class KepatuhanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $tahun;

    protected $kategori;

    protected $kabupaten;

    public function __construct($tahun = null, $kategori = 'Semua', $kabupaten = 'Semua')
    {
        $this->tahun = $tahun ?? date('Y');
        $this->kategori = $kategori;
        $this->kabupaten = $kabupaten;
    }

    public function collection(): Enumerable
    {
        $db = DB::connection('mysql');

        // Wilayah distinct (1 baris per kab/kota).
        // $wilayah tetap query builder (bukan hasil get()) agar bisa dipakai joinSub().
        $wilayah = $db->table('dwh.dim_dukcapil_kabupaten_kota')
            ->select(['nama_kabupaten_kota', DB::raw('id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci as id_kabupaten_kota')])
            ->distinct();

        // Base query tagihan + join wajib_pajak + wilayah
        $baseQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
            ->leftJoin('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key');

        if ($this->kategori && $this->kategori !== 'Semua') {
            $baseQuery->where('ft.kategori_pajak_key', $this->kategori);
        }
        if ($this->kabupaten && $this->kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $this->kabupaten);
        }
        if ($this->tahun) {
            $baseQuery->where('ft.tahun_pajak', $this->tahun);
        }

        // Matriks per daerah
        return $db->query()->fromSub(
            (clone $baseQuery)
                ->select('w.nama_kabupaten_kota', 'w.id_kabupaten_kota')
                ->selectRaw('COUNT(*) as total_tagihan')
                ->selectRaw('SUM(ft.nominal_tagihan) as total_nominal')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Lunas" THEN 1 ELSE 0 END) as lunas_count')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN 1 ELSE 0 END) as belum_lunas_count')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN ft.nominal_tagihan ELSE 0 END) as tunggakan_nominal')
                ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota'),
            'm'
        )->selectRaw('*,
            CASE WHEN total_tagihan > 0 THEN ROUND((lunas_count / total_tagihan) * 100, 1) ELSE 0 END as pct_patuh,
            CASE WHEN total_tagihan > 0 THEN ROUND((belum_lunas_count / total_tagihan) * 100, 1) ELSE 0 END as pct_tidak_patuh')
            ->orderByDesc('pct_tidak_patuh')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kabupaten/Kota',
            'Total Tagihan',
            'Total Nominal Tagihan',
            'Jumlah Lunas',
            'Jumlah Belum Lunas',
            'Nominal Tunggakan',
            '% Patuh',
            '% Tidak Patuh',
        ];
    }

    public function map($row): array
    {
        return [
            preg_replace('/^(Kabupaten|Kota)\s+/i', '', $row->nama_kabupaten_kota ?? ''),
            $row->total_tagihan,
            $row->total_nominal,
            $row->lunas_count,
            $row->belum_lunas_count,
            $row->tunggakan_nominal,
            $row->pct_patuh.'%',
            $row->pct_tidak_patuh.'%',
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0D9488'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function title(): string
    {
        return 'Kepatuhan Tunggakan '.$this->tahun;
    }
}

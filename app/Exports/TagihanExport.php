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

class TagihanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $search;

    protected $status;

    protected $tahun;

    protected $kabupaten;

    protected $kategoriPajak;

    public function __construct($search = '', $status = 'Semua', $tahun = null, $kabupaten = 'Semua', $kategoriPajak = 'Semua')
    {
        $this->search = $search;
        $this->status = $status;
        $this->tahun = $tahun ?? date('Y');
        $this->kabupaten = $kabupaten;
        $this->kategoriPajak = $kategoriPajak;
    }

    public function collection(): Enumerable
    {
        $db = DB::connection('mysql');

        // Base query dari fact_dispenda_tagihan dengan joins ke dimensi DWH Dispenda
        // Mirip dengan DispendaController::dataTagihan()
        $query = $db->table('dwh.fact_dispenda_tagihan as ft')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            })
            ->leftJoin('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key')
            ->select(
                'ft.id_tagihan',
                'wp.nama_lengkap as nama_wp',
                'k.nama_kabupaten_kota',
                'ft.nominal_tagihan',
                'ft.tanggal_jatuh_tempo',
                'ft.status_tagihan',
                'ft.tahun_pajak'
            );

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('ft.id_tagihan', 'like', "%{$this->search}%")
                    ->orWhere('wp.nama_lengkap', 'like', "%{$this->search}%");
            });
        }

        if ($this->status && $this->status !== 'Semua') {
            $query->where('ft.status_tagihan', $this->status);
        }

        if ($this->tahun) {
            $query->where('ft.tahun_pajak', $this->tahun);
        }

        if ($this->kabupaten && $this->kabupaten !== 'Semua') {
            $query->where('wp.id_kabupaten_kota', $this->kabupaten);
        }

        if ($this->kategoriPajak && $this->kategoriPajak !== 'Semua') {
            $query->where('ft.kategori_pajak_key', $this->kategoriPajak);
        }

        return $query->orderBy('ft.tanggal_jatuh_tempo', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            'ID Tagihan',
            'Wajib Pajak',
            'Kabupaten/Kota',
            'Nominal Tagihan',
            'Jatuh Tempo',
            'Status',
            'Tahun Pajak',
        ];
    }

    public function map($row): array
    {
        return [
            $row->id_tagihan,
            $row->nama_wp,
            preg_replace('/^(Kabupaten|Kota)\s+/i', '', $row->nama_kabupaten_kota ?? ''),
            $row->nominal_tagihan,
            $row->tanggal_jatuh_tempo ? date('d/m/Y', strtotime($row->tanggal_jatuh_tempo)) : '',
            $row->status_tagihan,
            $row->tahun_pajak,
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
        return 'Data Tagihan '.$this->tahun;
    }
}

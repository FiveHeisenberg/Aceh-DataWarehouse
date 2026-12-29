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

class ObjekPajakExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $search;

    protected $kategori;

    protected $kabupaten;

    protected $status;

    public function __construct($search = '', $kategori = 'Semua', $kabupaten = 'Semua', $status = 'Semua')
    {
        $this->search = $search;
        $this->kategori = $kategori;
        $this->kabupaten = $kabupaten;
        $this->status = $status;
    }

    public function collection(): Enumerable
    {
        $db = DB::connection('mysql');

        // Base query dari dim_dispenda_objek_pajak dengan joins ke dimensi DWH Dispenda
        // Mirip dengan DispendaController::objekPajak()
        $query = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->join('dwh.dim_dispenda_kategori_pajak as kp', 'op.id_kategori', '=', 'kp.id_kategori')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            })
            ->select(
                'op.id_objek',
                'kp.nama_pajak',
                'wp.nama_lengkap as pemilik',
                'wp.alamat',
                'k.nama_kabupaten_kota',
                'op.nomor_identitas_aset',
                'op.nilai_aset'
            );

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('op.id_objek', 'like', "%{$this->search}%")
                    ->orWhere('wp.nama_lengkap', 'like', "%{$this->search}%")
                    ->orWhere('op.nomor_identitas_aset', 'like', "%{$this->search}%");
            });
        }

        if ($this->kategori && $this->kategori !== 'Semua') {
            $query->where('op.id_kategori', $this->kategori);
        }

        if ($this->kabupaten && $this->kabupaten !== 'Semua') {
            $query->where('wp.id_kabupaten_kota', $this->kabupaten);
        }

        return $query->orderBy('op.waktu_load', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            'ID Objek',
            'Jenis Pajak',
            'Wajib Pajak (Pemilik)',
            'Alamat',
            'Kabupaten/Kota',
            'Nomor Identitas Aset',
            'Potensi (Nilai Aset)',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->id_objek,
            $row->nama_pajak,
            $row->pemilik,
            $row->alamat,
            preg_replace('/^(Kabupaten|Kota)\s+/i', '', $row->nama_kabupaten_kota ?? ''),
            $row->nomor_identitas_aset,
            $row->nilai_aset,
            'Aktif',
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
        return 'Master Objek Pajak';
    }
}

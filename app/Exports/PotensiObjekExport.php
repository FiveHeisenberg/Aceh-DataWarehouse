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

class PotensiObjekExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $kategori;

    protected $kabupaten;

    public function __construct($kategori = 'Semua', $kabupaten = 'Semua')
    {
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

        // Base query objek pajak
        $baseQuery = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
            ->join('dwh.dim_dispenda_kategori_pajak as kp', 'op.id_kategori', '=', 'kp.id_kategori');

        if ($this->kategori && $this->kategori !== 'Semua') {
            $baseQuery->where('op.id_kategori', $this->kategori);
        }
        if ($this->kabupaten && $this->kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $this->kabupaten);
        }

        // Rekap per kategori
        $rekapKategori = (clone $baseQuery)
            ->select('kp.nama_pajak', 'kp.id_kategori')
            ->selectRaw('COUNT(*) as jumlah_objek')
            ->selectRaw('SUM(op.nilai_aset) as potensi_tahunan')
            ->groupBy('kp.id_kategori', 'kp.nama_pajak')
            ->orderByDesc('potensi_tahunan')
            ->get();

        // Realisasi per kategori (query terpisah)
        $realisasiPerKategori = [];
        foreach ($rekapKategori as $kat) {
            $realisasiQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
                ->join('dwh.fact_dispenda_pembayaran as fp', 'ft.fact_tagihan_key', '=', 'fp.fact_tagihan_key')
                ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
                ->where('ft.kategori_pajak_key', $kat->id_kategori);

            if ($this->kabupaten && $this->kabupaten !== 'Semua') {
                $realisasiQuery->where('wp.id_kabupaten_kota', $this->kabupaten);
            }

            $realisasiPerKategori[$kat->id_kategori] = (int) $realisasiQuery->sum('fp.total_bayar');
        }

        return $rekapKategori->map(function ($kat) use ($realisasiPerKategori) {
            $potensi = (int) $kat->potensi_tahunan;
            $realisasi = $realisasiPerKategori[$kat->id_kategori] ?? 0;
            $pctRealisasi = $potensi > 0 ? round(($realisasi / $potensi) * 100, 1) : 0;

            if ($pctRealisasi >= 90) {
                $status = 'Optimal';
            } elseif ($pctRealisasi >= 60) {
                $status = 'Perlu Akselerasi';
            } else {
                $status = 'Evaluasi Khusus';
            }

            return [
                'nama_pajak' => $kat->nama_pajak,
                'jumlah_objek' => (int) $kat->jumlah_objek,
                'potensi_tahunan' => $potensi,
                'realisasi_tagihan' => $realisasi,
                'pct_realisasi' => $pctRealisasi,
                'status' => $status,
            ];
        })->values();
    }

    public function headings(): array
    {
        return [
            'Kategori Pajak',
            'Jumlah Objek (Unit)',
            'Potensi Tahunan (Rp)',
            'Realisasi Tagihan (Rp)',
            'Persentase Realisasi (%)',
            'Status Optimalisasi',
        ];
    }

    public function map($row): array
    {
        // collection() mengembalikan array hasil map(), bukan object.
        return [
            $row['nama_pajak'],
            $row['jumlah_objek'],
            $row['potensi_tahunan'],
            $row['realisasi_tagihan'],
            $row['pct_realisasi'].'%',
            $row['status'],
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
        return 'Potensi Objek Pajak';
    }
}

<?php

namespace App\Http\Controllers\Dispenda;

use App\Exports\ObjekPajakExport;
use App\Exports\TagihanExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class DispendaController extends Controller
{
    /**
     * Samakan nama wilayah dengan properti GeoJSON (public/aceh-regencies.json)
     * dan dengan label di dropdown: prefix "Kabupaten "/"Kota " dibuang.
     */
    private static function labelWilayah(string $nama): string
    {
        return preg_replace('/^(Kabupaten|Kota)\s+/i', '', $nama);
    }

    /**
     * Angka ringkas untuk tooltip peta, dihitung dari total_nilai (rupiah).
     * Satuan lokal: "M" = Miliar, "Jt" = Juta.
     */
    private static function formatRingkas(int $rupiah): string
    {
        if ($rupiah >= 1_000_000_000) {
            return 'Rp '.number_format($rupiah / 1_000_000_000, 1, ',', '.').' M';
        }

        if ($rupiah >= 1_000_000) {
            return 'Rp '.number_format($rupiah / 1_000_000, 0, ',', '.').' Jt';
        }

        return 'Rp '.number_format($rupiah, 0, ',', '.');
    }

    /**
     * Ambil daftar tahun & wilayah yang valid dari cache DWH, lalu normalisasi input filter.
     */
    private function resolveDashboardFilters(Request $request): array
    {
        $db = DB::connection('mysql');
        $ttl = now()->addMinutes(10);

        $availableYears = Cache::remember('dispenda.dashboard.years', $ttl, function () use ($db) {
            $years = $db->table('dwh.dim_dispenda_waktu')
                ->select('tahun')
                ->whereNotNull('tahun')
                ->distinct()
                ->orderBy('tahun', 'desc')
                ->pluck('tahun')
                ->toArray();

            return empty($years) ? [(int) date('Y')] : array_map('intval', $years);
        });

        $tahun = (int) $request->input('tahun', date('Y'));
        if (! in_array($tahun, $availableYears, true)) {
            $tahun = $availableYears[0];
        }

        $wilayahOptions = Cache::remember('dispenda.dashboard.wilayah', $ttl, function () use ($db) {
            return $db->table('dwh.dim_dukcapil_kabupaten_kota')
                ->select('id_kabupaten_kota', 'nama_kabupaten_kota')
                ->orderBy('nama_kabupaten_kota')
                ->get()
                ->map(fn ($w) => ['id' => $w->id_kabupaten_kota, 'name' => self::labelWilayah((string) $w->nama_kabupaten_kota)])
                ->values();
        });

        $wilayahId = (string) $request->query('wilayah_id', 'all');
        if (! $wilayahOptions->contains('id', $wilayahId)) {
            $wilayahId = 'all';
        }

        return [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'wilayahId' => $wilayahId,
            'wilayahOptions' => $wilayahOptions,
        ];
    }

    /**
     * Query & cache data tren bulanan serta realisasi tanpa tanggal bayar per tahun & wilayah.
     */
    private function getTrenData(int $tahun, string $wilayahId): array
    {
        return Cache::remember("dispenda.dashboard.tren.{$tahun}.{$wilayahId}", now()->addMinutes(10), function () use ($tahun, $wilayahId) {
            $db = DB::connection('mysql');

            $bulanPendapatan = $db->table('dwh.fact_dispenda_pembayaran as fp')
                ->leftJoin('dwh.dim_dispenda_waktu as dw', 'fp.waktu_bayar_key', '=', 'dw.waktu_key')
                ->selectRaw('dw.bulan as bulan, SUM(fp.total_bayar) as total')
                ->whereNotNull('fp.waktu_bayar_key')
                ->where('dw.tahun', $tahun)
                ->when(
                    $wilayahId !== 'all',
                    fn ($q) => $q->join('dwh.fact_dispenda_tagihan as ft', 'fp.fact_tagihan_key', '=', 'ft.fact_tagihan_key')
                        ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                        ->where('wp.id_kabupaten_kota', $wilayahId)
                )
                ->groupBy('dw.bulan')
                ->pluck('total', 'bulan');

            $taxTrend = [];
            foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'] as $i => $nama) {
                $taxTrend[] = [
                    'month' => $nama,
                    'pajak' => (int) ($bulanPendapatan[$i + 1] ?? 0),
                ];
            }

            $tanpaTanggalPendapatan = $db->table('dwh.fact_dispenda_pembayaran as fp')
                ->leftJoin('dwh.fact_dispenda_tagihan as ft', 'fp.fact_tagihan_key', '=', 'ft.fact_tagihan_key')
                ->leftJoin('dwh.dim_dispenda_waktu as dw', 'ft.waktu_key', '=', 'dw.waktu_key')
                ->when(
                    $wilayahId !== 'all',
                    fn ($q) => $q->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                        ->where('wp.id_kabupaten_kota', $wilayahId)
                )
                ->whereNull('fp.tanggal_bayar')
                ->where('dw.tahun', $tahun)
                ->sum('fp.total_bayar');

            return [
                'taxTrend' => $taxTrend,
                'tanpaTanggalPendapatan' => (int) $tanpaTanggalPendapatan,
            ];
        });
    }

    public function index(Request $request)
    {
        $filters = $this->resolveDashboardFilters($request);
        $tahun = $filters['tahun'];
        $wilayahId = $filters['wilayahId'];

        $summary = Cache::remember("dispenda.dashboard.summary.{$tahun}", now()->addMinutes(10), function () use ($tahun) {
            $db = DB::connection('mysql');

            // Base query untuk pembayaran dengan join ke dim_dispenda_waktu via waktu_bayar_key
            $basePembayaran = $db->table('dwh.fact_dispenda_pembayaran as fp')
                ->leftJoin('dwh.dim_dispenda_waktu as dw', 'fp.waktu_bayar_key', '=', 'dw.waktu_key');

            // Realisasi pendapatan = uang yang benar-benar diterima dari DWH Dispenda (fact_dispenda_pembayaran.total_bayar).
            // Filter tahun via dim_dispenda_waktu.tahun
            $totalPendapatan = (clone $basePembayaran)
                ->where('dw.tahun', $tahun)
                ->sum('fp.total_bayar');

            // Base query untuk tagihan dengan join ke dim_dispenda_waktu via waktu_key
            $baseTagihan = $db->table('dwh.fact_dispenda_tagihan as ft')
                ->leftJoin('dwh.dim_dispenda_waktu as dw', 'ft.waktu_key', '=', 'dw.waktu_key');

            // Total tunggakan = nominal tagihan yang belum lunas dari fact_dispenda_tagihan.
            // Filter tahun via dim_dispenda_waktu.tahun
            $totalTunggakan = (clone $baseTagihan)
                ->where('ft.status_tagihan', 'Belum Lunas')
                ->where('dw.tahun', $tahun)
                ->sum('ft.nominal_tagihan');

            // Total ketetapan pajak = SUM(nominal_tagihan) dari fact_dispenda_tagihan.
            // Filter tahun via dim_dispenda_waktu.tahun (sama dengan totalPendapatan & totalTunggakan)
            $totalKetetapan = (clone $baseTagihan)
                ->where('dw.tahun', $tahun)
                ->sum('ft.nominal_tagihan');

            // Efektivitas penagihan = Total Pendapatan / Total Ketetapan * 100%
            $efektivitasPenagihan = $totalKetetapan > 0
                ? round(($totalPendapatan / $totalKetetapan) * 100, 1)
                : 0;

            // Jumlah tagihan lunas/belum lunas dari fact_dispenda_tagihan.
            $jumlahLunas = (clone $baseTagihan)
                ->where('ft.status_tagihan', 'Lunas')
                ->where('dw.tahun', $tahun)
                ->count();

            $jumlahBelumLunas = (clone $baseTagihan)
                ->where('ft.status_tagihan', 'Belum Lunas')
                ->where('dw.tahun', $tahun)
                ->count();

            $jumlahTagihan = $jumlahLunas + $jumlahBelumLunas;
            $rasioKepatuhan = $jumlahTagihan > 0 ? ($jumlahLunas / $jumlahTagihan) * 100 : 0;

            // Peta: realisasi pendapatan per kabupaten/kota dari DWH Dispenda (production-ready).
            // Query: fact_dispenda_tagihan → fact_dispenda_pembayaran → dim_dispenda_wajib_pajak → dim_dukcapil_kabupaten_kota
            // Join via surrogate keys: fact_tagihan_key, wajib_pajak_key
            // Filter tahun pembayaran via dim_dispenda_waktu
            $revenueByRegency = $db->table('dwh.fact_dispenda_tagihan as ft')
                ->leftJoin('dwh.fact_dispenda_pembayaran as fp', 'ft.fact_tagihan_key', '=', 'fp.fact_tagihan_key')
                ->leftJoin('dwh.dim_dispenda_waktu as dw', 'fp.waktu_bayar_key', '=', 'dw.waktu_key')
                ->leftJoin('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', 'wp.id_kabupaten_kota', '=', 'k.id_kabupaten_kota')
                ->whereNotNull('k.nama_kabupaten_kota')
                ->where('dw.tahun', $tahun)
                ->select('k.id_kabupaten_kota', 'k.nama_kabupaten_kota as wilayah')
                ->selectRaw('COALESCE(SUM(fp.total_bayar), 0) as total_nilai')
                ->groupBy('k.id_kabupaten_kota', 'k.nama_kabupaten_kota')
                ->orderBy('k.nama_kabupaten_kota')
                ->get()
                ->map(function ($row) {
                    $total = (int) $row->total_nilai;
                    // value = ratusan ribu (100rb) untuk skala warna lebih granular, label diformat dari total yang sama
                    // 315.000 → 3.15 (bukan 0), biar kabupaten kecil tetap kelihatan beda warna
                    $value = $total / 100_000;

                    return [
                        'id' => (string) $row->id_kabupaten_kota,
                        'name' => self::labelWilayah((string) $row->wilayah),
                        'value' => $value,
                        'total' => $total,
                        'label' => self::formatRingkas($total),
                    ];
                })
                ->values()
                ->all();

            return [
                'totalPendapatan' => (int) $totalPendapatan,
                'totalKetetapan' => (int) $totalKetetapan,
                'efektivitasPenagihan' => $efektivitasPenagihan,
                'totalTunggakan' => (int) $totalTunggakan,
                'rasioKepatuhan' => round($rasioKepatuhan, 1),
                'revenueByRegency' => $revenueByRegency,
            ];
        });

        $tren = $this->getTrenData($tahun, $wilayahId);

        return view('Dispenda.dashboard', [
            'tahun' => $tahun,
            'availableYears' => $filters['availableYears'],
            'totalPendapatan' => $summary['totalPendapatan'],
            'totalKetetapan' => $summary['totalKetetapan'],
            'efektivitasPenagihan' => $summary['efektivitasPenagihan'],
            'totalTunggakan' => $summary['totalTunggakan'],
            'rasioKepatuhan' => $summary['rasioKepatuhan'],
            'revenueByRegency' => $summary['revenueByRegency'],
            'taxTrend' => $tren['taxTrend'],
            'tanpaTanggalPendapatan' => $tren['tanpaTanggalPendapatan'],
            'wilayahId' => $wilayahId,
            'wilayahOptions' => $filters['wilayahOptions'],
        ]);
    }

    /**
     * Endpoint JSON untuk memuat ulang grafik tren penerimaan pajak secara asinkron saat dropdown wilayah diganti.
     */
    public function trenPendapatan(Request $request)
    {
        $filters = $this->resolveDashboardFilters($request);
        $tren = $this->getTrenData($filters['tahun'], $filters['wilayahId']);

        return response()->json([
            'tahun' => $filters['tahun'],
            'wilayah_id' => $filters['wilayahId'],
            'taxTrend' => $tren['taxTrend'],
            'tanpaTanggalPendapatan' => $tren['tanpaTanggalPendapatan'],
        ]);
    }

    public function dataTagihan(Request $request)
    {
        $db = DB::connection('mysql');

        $availableYears = $db->table('dwh.fact_dispenda_tagihan')
            ->select('tahun_pajak')
            ->whereNotNull('tahun_pajak')
            ->distinct()
            ->orderBy('tahun_pajak', 'desc')
            ->pluck('tahun_pajak')
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [(int) date('Y')];
        }

        $wilayahOptions = $db->table('dwh.dim_dukcapil_kabupaten_kota')
            ->select('id_kabupaten_kota', 'nama_kabupaten_kota')
            ->orderBy('nama_kabupaten_kota')
            ->get()
            ->map(fn ($w) => ['id' => $w->id_kabupaten_kota, 'name' => $w->nama_kabupaten_kota])
            ->values();

        $kategoriPajakOptions = $db->table('dwh.dim_dispenda_kategori_pajak')
            ->select('kategori_pajak_key', 'nama_pajak')
            ->whereNotNull('nama_pajak')
            ->orderBy('nama_pajak')
            ->get()
            ->map(fn ($k) => ['id' => $k->kategori_pajak_key, 'name' => $k->nama_pajak])
            ->values();

        $search = $request->input('search', '');
        $status = $request->input('status', 'Semua');
        $tahun = $request->input('tahun', date('Y'));
        $kabupaten = $request->input('kabupaten', 'Semua');
        $kategoriPajak = $request->input('kategori_pajak', 'Semua');

        // Base query dari fact_dispenda_tagihan dengan joins ke dimensi DWH Dispenda
        $baseQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', 'wp.id_kabupaten_kota', '=', 'k.id_kabupaten_kota')
            ->leftJoin('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key');

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('ft.id_tagihan', 'like', "%{$search}%")
                    ->orWhere('wp.nama_lengkap', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'Semua') {
            $baseQuery->where('ft.status_tagihan', $status);
        }

        if ($tahun) {
            $baseQuery->where('ft.tahun_pajak', $tahun);
        }

        if ($kabupaten && $kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $kabupaten);
        }

        if ($kategoriPajak && $kategoriPajak !== 'Semua') {
            $baseQuery->where('ft.kategori_pajak_key', $kategoriPajak);
        }

        $totalTagihan = (clone $baseQuery)->count();
        $totalLunas = (clone $baseQuery)->where('ft.status_tagihan', 'Lunas')->sum('ft.nominal_tagihan');
        $totalBelumLunas = (clone $baseQuery)->where('ft.status_tagihan', 'Belum Lunas')->sum('ft.nominal_tagihan');

        $query = (clone $baseQuery)->select(
            'ft.id_tagihan',
            'wp.nama_lengkap as nama_wp',
            'k.nama_kabupaten_kota',
            'ft.nominal_tagihan',
            'ft.tanggal_jatuh_tempo',
            'ft.status_tagihan'
        );

        $tagihan = $query->orderBy('ft.tanggal_jatuh_tempo', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('Dispenda.data_tagihan', [
            'tagihan' => $tagihan,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'tahun' => (int) $tahun,
                'kabupaten' => $kabupaten,
                'kategori_pajak' => $kategoriPajak,
            ],
            'availableYears' => array_map('intval', $availableYears),
            'wilayahOptions' => $wilayahOptions,
            'kategoriPajakOptions' => $kategoriPajakOptions,
            'statistics' => [
                'totalTagihan' => $totalTagihan,
                'totalLunas' => (int) $totalLunas,
                'totalBelumLunas' => (int) $totalBelumLunas,
            ],
        ]);
    }

    public function detailTagihan($id)
    {
        $db = DB::connection('mysql');

        $detail = $db->table('dwh.fact_dispenda_tagihan as ft')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->leftJoin('dwh.dim_dispenda_objek_pajak as op', 'ft.objek_pajak_key', '=', 'op.objek_pajak_key')
            ->leftJoin('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', 'wp.id_kabupaten_kota', '=', 'k.id_kabupaten_kota')
            ->where('ft.id_tagihan', $id)
            ->select(
                'ft.id_tagihan',
                'ft.tahun_pajak',
                'ft.nominal_tagihan',
                'ft.tanggal_jatuh_tempo',
                'ft.status_tagihan',
                'wp.nik_wp',
                'wp.nama_lengkap as nama_wp',
                'wp.alamat',
                'wp.npwpd',
                'k.nama_kabupaten_kota',
                'kp.nama_pajak',
                'kp.tarif_persentase',
                'op.nomor_identitas_aset',
                'op.rincian_objek',
                'op.nilai_aset'
            )
            ->first();

        if (! $detail) {
            abort(404, 'Tagihan tidak ditemukan');
        }

        return response()->json($detail);
    }

    public function exportTagihan(Request $request)
    {
        $search = $request->input('search', '');
        $status = $request->input('status', 'Semua');
        $tahun = $request->input('tahun', date('Y'));
        $kabupaten = $request->input('kabupaten', 'Semua');
        $kategoriPajak = $request->input('kategori_pajak', 'Semua');

        $filename = 'Data_Tagihan_'.$tahun.'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new TagihanExport($search, $status, $tahun, $kabupaten, $kategoriPajak), $filename);
    }

    public function objekPajak(Request $request)
    {
        $db = DB::connection('mysql');

        $kategoriOptions = $db->table('dwh.dim_dispenda_kategori_pajak')
            ->select('kategori_pajak_key', 'nama_pajak')
            ->whereNotNull('nama_pajak')
            ->orderBy('nama_pajak')
            ->get()
            ->map(fn ($k) => ['id' => $k->kategori_pajak_key, 'name' => $k->nama_pajak])
            ->values();

        $wilayahOptions = $db->table('dwh.dim_dukcapil_kabupaten_kota')
            ->select('id_kabupaten_kota', 'nama_kabupaten_kota')
            ->orderBy('nama_kabupaten_kota')
            ->get()
            ->map(fn ($w) => ['id' => $w->id_kabupaten_kota, 'name' => $w->nama_kabupaten_kota])
            ->values();

        $search = $request->input('search', '');
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');
        $status = $request->input('status', 'Semua');

        $baseQuery = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->join('dwh.dim_dispenda_kategori_pajak as kp', 'op.id_kategori', '=', 'kp.id_kategori')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', 'wp.id_kabupaten_kota', '=', 'k.id_kabupaten_kota');

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('op.id_objek', 'like', "%{$search}%")
                    ->orWhere('wp.nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('op.nomor_identitas_aset', 'like', "%{$search}%");
            });
        }

        if ($kategori && $kategori !== 'Semua') {
            $baseQuery->where('op.id_kategori', $kategori);
        }

        if ($kabupaten && $kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $kabupaten);
        }

        $totalObjek = (clone $baseQuery)->count();
        $totalPotensi = (clone $baseQuery)->sum('op.nilai_aset');

        $thisYear = (int) date('Y');
        $lastYear = $thisYear - 1;

        $countThisYear = (clone $baseQuery)->whereYear('op.tanggal_daftar', $thisYear)->count();
        $countLastYear = (clone $baseQuery)->whereYear('op.tanggal_daftar', $lastYear)->count();

        $pertumbuhan = null;

        // Chart komposisi potensi per kategori (clone $baseQuery untuk ikut filter aktif)
        $komposisiPotensi = (clone $baseQuery)
            ->select('kp.nama_pajak', DB::raw('SUM(op.nilai_aset) as total'))
            ->groupBy('kp.nama_pajak')
            ->orderBy('kp.nama_pajak')
            ->get()
            ->map(fn ($row) => ['nama_pajak' => $row->nama_pajak, 'total' => (int) $row->total])
            ->values();

        $objekPajak = (clone $baseQuery)
            ->select(
                'op.id_objek',
                'kp.nama_pajak',
                'wp.nama_lengkap as pemilik',
                'wp.alamat',
                'k.nama_kabupaten_kota',
                'op.nilai_aset',
                'op.nomor_identitas_aset'
            )
            ->orderBy('op.waktu_load', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('Dispenda.objek_pajak', [
            'objekPajak' => $objekPajak,
            'filters' => [
                'search' => $search,
                'kategori' => $kategori,
                'kabupaten' => $kabupaten,
                'status' => $status,
            ],
            'kategoriOptions' => $kategoriOptions,
            'wilayahOptions' => $wilayahOptions,
            'statistics' => [
                'totalObjek' => $totalObjek,
                'totalPotensi' => (int) $totalPotensi,
                'pertumbuhan' => null,
                'objekTahunIni' => $countThisYear,
                'tahunAcuan' => $thisYear,
            ],
            'chartData' => [
                'trendPendaftaran' => collect(),
                'komposisiPotensi' => $komposisiPotensi,
            ],
        ]);
    }

    public function exportObjekPajak(Request $request)
    {
        $search = $request->input('search', '');
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');
        $status = $request->input('status', 'Semua');

        $filename = 'Master_Objek_Pajak_'.date('Ymd_His').'.xlsx';

        return Excel::download(new ObjekPajakExport($search, $kategori, $kabupaten, $status), $filename);
    }

    public function detailObjekPajak($id)
    {
        $db = DB::connection('mysql');

        $detail = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->join('dwh.dim_dispenda_kategori_pajak as kp', 'op.id_kategori', '=', 'kp.id_kategori')
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', 'wp.id_kabupaten_kota', '=', 'k.id_kabupaten_kota')
            ->where('op.id_objek', $id)
            ->select(
                'op.id_objek',
                'op.nomor_identitas_aset',
                'op.rincian_objek',
                'op.nilai_aset',
                'wp.nik_wp',
                'wp.nama_lengkap as pemilik',
                'wp.alamat',
                'wp.npwpd',
                'k.nama_kabupaten_kota',
                'kp.nama_pajak',
                'kp.tarif_persentase'
            )
            ->first();

        if (! $detail) {
            abort(404, 'Objek pajak tidak ditemukan');
        }

        return response()->json($detail);
    }
}

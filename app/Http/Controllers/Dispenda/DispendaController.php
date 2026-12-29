<?php

namespace App\Http\Controllers\Dispenda;

use App\Exports\KepatuhanExport;
use App\Exports\ObjekPajakExport;
use App\Exports\PotensiObjekExport;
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
                ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                    $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
                })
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
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            })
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
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            })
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
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            });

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
                'objekTahunIni' => 0,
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
            ->leftJoin('dwh.dim_dukcapil_kabupaten_kota as k', function ($join) {
                $join->on('wp.id_kabupaten_kota', '=', DB::raw('k.id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci'));
            })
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

    /**
     * Sidepage 1: Kepatuhan & Tunggakan Pajak
     * Executive analytical dashboard: aggregate compliance analysis, no individual taxpayer data.
     */
    public function kepatuhanTunggakan(Request $request)
    {
        $db = DB::connection('mysql');

        // Available years from fact_dispenda_tagihan
        $availableYears = $db->table('dwh.fact_dispenda_tagihan')
            ->select('tahun_pajak')
            ->whereNotNull('tahun_pajak')
            ->distinct()
            ->orderBy('tahun_pajak', 'desc')
            ->pluck('tahun_pajak')
            ->map('intval')
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [(int) date('Y')];
        }

        // Wilayah distinct (1 baris per kab/kota) — HINDARI fan-out.
        // $wilayah tetap query builder (bukan hasil get()) agar bisa dipakai joinSub().
        $wilayah = $db->table('dwh.dim_dukcapil_kabupaten_kota')
            ->select(['nama_kabupaten_kota', DB::raw('id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci as id_kabupaten_kota')])
            ->distinct();

        $wilayahOptions = (clone $wilayah)->orderBy('nama_kabupaten_kota')->get()->map(fn ($w) => ['id' => $w->id_kabupaten_kota, 'name' => self::labelWilayah((string) $w->nama_kabupaten_kota)])->values();

        // Kategori pajak untuk filter (pakai kategori_pajak_key int dari fact_tagihan)
        $kategoriOptions = $db->table('dwh.dim_dispenda_kategori_pajak')
            ->select('kategori_pajak_key', 'nama_pajak')
            ->whereNotNull('nama_pajak')
            ->orderBy('nama_pajak')
            ->get()
            ->map(fn ($k) => ['id' => $k->kategori_pajak_key, 'name' => $k->nama_pajak])
            ->values();

        // Filter input
        $tahun = $request->input('tahun', date('Y'));
        if (! in_array((int) $tahun, $availableYears, true)) {
            $tahun = $availableYears[0];
        }
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');

        // Base query tagihan + join wajib_pajak + wilayah (pakai subquery distinct)
        $baseQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
            ->leftJoin('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key');

        if ($kategori && $kategori !== 'Semua') {
            $baseQuery->where('ft.kategori_pajak_key', $kategori);
        }
        if ($kabupaten && $kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $kabupaten);
        }
        if ($tahun) {
            $baseQuery->where('ft.tahun_pajak', $tahun);
        }

        // ============================================================
        // 4 KPI TIPOGRAFIS MURNI
        // ============================================================

        // 1. Tingkat Kepatuhan Provinsi
        $totalTagihan = (int) (clone $baseQuery)->count();
        $totalLunas = (int) (clone $baseQuery)->where('ft.status_tagihan', 'Lunas')->count();
        $tingkatKepatuhan = $totalTagihan > 0 ? round(($totalLunas / $totalTagihan) * 100, 1) : 0;

        // 2. Realisasi Lunas (uang masuk aktual dari pembayaran)
        $baseBayar = $db->table('dwh.fact_dispenda_pembayaran as fp')
            ->join('dwh.fact_dispenda_tagihan as ft', 'fp.fact_tagihan_key', '=', 'ft.fact_tagihan_key')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
            ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota');

        if ($tahun) {
            $baseBayar->join('dwh.dim_dispenda_waktu as dw', 'fp.waktu_bayar_key', '=', 'dw.waktu_key')
                ->where('dw.tahun', $tahun);
        }
        if ($kategori && $kategori !== 'Semua') {
            $baseBayar->where('ft.kategori_pajak_key', $kategori);
        }
        if ($kabupaten && $kabupaten !== 'Semua') {
            $baseBayar->where('wp.id_kabupaten_kota', $kabupaten);
        }
        $realisasiLunas = (int) (clone $baseBayar)->sum('fp.total_bayar');

        // 3. Potensi Tertunggak (tagihan Belum Lunas) + rincian jatuh tempo
        $totalBelumLunas = (int) (clone $baseQuery)->where('ft.status_tagihan', 'Belum Lunas')->sum('ft.nominal_tagihan');
        $lewatTempo = (int) (clone $baseQuery)
            ->where('ft.status_tagihan', 'Belum Lunas')
            ->whereNotNull('ft.tanggal_jatuh_tempo')
            ->where('ft.tanggal_jatuh_tempo', '<', now()->toDateString())
            ->sum('ft.nominal_tagihan');
        $belumJatuhTempo = max(0, $totalBelumLunas - $lewatTempo);

        // 4. Daerah Prioritas (top 2 kab/kota % Tidak Patuh tertinggi)
        $daerahPrioritasQuery = $db->query()->fromSub(
            (clone $baseQuery)
                ->select('w.nama_kabupaten_kota', 'w.id_kabupaten_kota')
                ->selectRaw('COUNT(*) as total_tagihan')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Lunas" THEN 1 ELSE 0 END) as lunas')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN ft.nominal_tagihan ELSE 0 END) as tunggakan')
                ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota'),
            'd'
        )->selectRaw('*, CASE WHEN total_tagihan > 0 THEN ROUND((1 - lunas/total_tagihan) * 100, 1) ELSE 0 END as pct_tidak_patuh')
            ->orderByDesc('pct_tidak_patuh')
            ->limit(2)
            ->get();

        $daerahPrioritas = $daerahPrioritasQuery->map(fn ($d) => self::labelWilayah($d->nama_kabupaten_kota).' ('.$d->pct_tidak_patuh.'%)')->implode(', ');
        if (empty($daerahPrioritas)) {
            $daerahPrioritas = 'Tidak ada data';
        }

        // ============================================================
        // CHART 1: 100% Stacked Horizontal Bar — Kepatuhan per Daerah
        // ============================================================
        $chartKepatuhan = (clone $baseQuery)
            ->select('w.nama_kabupaten_kota', 'w.id_kabupaten_kota')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Lunas" THEN 1 ELSE 0 END) as lunas')
            ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN 1 ELSE 0 END) as belum_lunas')
            ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota')
            ->orderByRaw('(SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN 1 ELSE 0 END) / COUNT(*)) DESC')
            ->get()
            ->map(fn ($r) => [
                'daerah' => self::labelWilayah($r->nama_kabupaten_kota),
                'patuh_pct' => $r->total > 0 ? round(($r->lunas / $r->total) * 100, 1) : 0,
                'tidak_patuh_pct' => $r->total > 0 ? round(($r->belum_lunas / $r->total) * 100, 1) : 0,
                'total' => (int) $r->total,
            ])
            ->values();

        // ============================================================
        // CHART 2: Donut Split — Faktor Tunggakan per Kategori Pajak
        // ============================================================
        $tunggakanPerKategori = (clone $baseQuery)
            ->where('ft.status_tagihan', 'Belum Lunas')
            ->select('kp.nama_pajak', 'kp.kategori_pajak_key')
            ->selectRaw('SUM(ft.nominal_tagihan) as total_tunggakan')
            ->selectRaw('COUNT(*) as jumlah_tagihan')
            ->groupBy('kp.kategori_pajak_key', 'kp.nama_pajak')
            ->orderByDesc('total_tunggakan')
            ->get()
            ->map(fn ($r, $k) => [
                'nama_pajak' => $r->nama_pajak,
                'total_tunggakan' => (int) $r->total_tunggakan,
                'jumlah_tagihan' => (int) $r->jumlah_tagihan,
                'pct' => $totalBelumLunas > 0 ? round(($r->total_tunggakan / $totalBelumLunas) * 100, 1) : 0,
                // Palet beragam per kategori (bukan gradasi hijau) agar mudah dibedakan
                'color' => ['#0E7C6B', '#E8833A', '#2563EB', '#7C3AED', '#DC2626', '#0891B2', '#65A30D', '#DB2777'][$k % 8],
            ])
            ->values();

        // ============================================================
        // TABEL: Matriks Analisis Kepatuhan & Arah Kebijakan
        // ============================================================
        $matriks = $db->query()->fromSub(
            (clone $baseQuery)
                ->select('w.nama_kabupaten_kota', 'w.id_kabupaten_kota')
                ->selectRaw('COUNT(*) as total_tagihan')
                ->selectRaw('SUM(ft.nominal_tagihan) as total_nominal')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Lunas" THEN 1 ELSE 0 END) as lunas_count')
                ->selectRaw('SUM(CASE WHEN ft.status_tagihan = "Belum Lunas" THEN 1 ELSE 0 END) as belum_lunas_count')
                ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota'),
            'm'
        )->selectRaw('*,
            CASE WHEN total_tagihan > 0 THEN ROUND((lunas_count / total_tagihan) * 100, 1) ELSE 0 END as pct_patuh,
            CASE WHEN total_tagihan > 0 THEN ROUND((belum_lunas_count / total_tagihan) * 100, 1) ELSE 0 END as pct_tidak_patuh')
            ->orderByDesc('pct_tidak_patuh')
            ->get()
            ->map(function ($row) use ($db, $tingkatKepatuhan, $tahun, $kategori) {
                // Faktor dominan tunggakan per daerah (query terpisah, menghormati filter tahun & kategori)
                $faktorQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
                    ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                    ->join('dwh.dim_dispenda_kategori_pajak as kp', 'ft.kategori_pajak_key', '=', 'kp.kategori_pajak_key')
                    ->where('wp.id_kabupaten_kota', $row->id_kabupaten_kota)
                    ->where('ft.status_tagihan', 'Belum Lunas');

                if ($tahun) {
                    $faktorQuery->where('ft.tahun_pajak', $tahun);
                }
                if ($kategori && $kategori !== 'Semua') {
                    $faktorQuery->where('ft.kategori_pajak_key', $kategori);
                }

                $faktor = $faktorQuery
                    ->select('kp.nama_pajak')
                    ->selectRaw('SUM(ft.nominal_tagihan) as total')
                    ->groupBy('kp.nama_pajak')
                    ->orderByDesc('total')
                    ->limit(2)
                    ->get()
                    ->map(fn ($r) => $r->nama_pajak.' ('.self::formatRingkas($r->total).')')
                    ->implode(', ');

                $faktorText = $faktor ?: 'Tidak ada tunggakan';
                $kebijakan = self::mapKebijakanDariKategori($faktorText);

                return [
                    'daerah' => self::labelWilayah($row->nama_kabupaten_kota),
                    'total_tagihan' => (int) $row->total_tagihan,
                    'total_nominal' => (int) $row->total_nominal,
                    'pct_patuh' => (float) $row->pct_patuh,
                    'pct_tidak_patuh' => (float) $row->pct_tidak_patuh,
                    'faktor_dominan' => $faktorText,
                    'arah_kebijakan' => $kebijakan,
                    // Prioritas bila % tidak patuh daerah melebihi rata-rata tidak patuh provinsi
                    'is_prioritas' => (float) $row->pct_tidak_patuh > (100 - $tingkatKepatuhan) ? 1 : 0,
                ];
            })->values();

        // Data untuk chart JSON
        $chartKepatuhanJson = $chartKepatuhan;
        $tunggakanPerKategoriJson = $tunggakanPerKategori;
        $matriksJson = $matriks;

        return view('Dispenda.kepatuhan_tunggakan', [
            'tahun' => (int) $tahun,
            'availableYears' => $availableYears,
            'kategori' => $kategori,
            'kabupaten' => $kabupaten,
            'wilayahOptions' => $wilayahOptions,
            'kategoriOptions' => $kategoriOptions,
            'kpi' => [
                'tingkat_kepatuhan' => $tingkatKepatuhan,
                'realisasi_lunas' => $realisasiLunas,
                'total_tunggakan' => $totalBelumLunas,
                'lewat_tempo' => $lewatTempo,
                'belum_jatuh_tempo' => $belumJatuhTempo,
                'daerah_prioritas' => $daerahPrioritas,
            ],
            'chartKepatuhan' => $chartKepatuhanJson,
            'tunggakanPerKategori' => $tunggakanPerKategoriJson,
            'matriks' => $matriksJson,
        ]);
    }

    /**
     * Sidepage 2: Potensi & Sebaran Objek Pajak
     * Executive analytical dashboard: spatial potential analysis, tax gap, no individual owner/address data.
     */
    public function potensiObjekPajak(Request $request)
    {
        $db = DB::connection('mysql');

        // Wilayah distinct (1 baris per kab/kota) — HINDARI fan-out.
        // $wilayah tetap query builder (bukan hasil get()) agar bisa dipakai joinSub().
        $wilayah = $db->table('dwh.dim_dukcapil_kabupaten_kota')
            ->select(['nama_kabupaten_kota', DB::raw('id_kabupaten_kota COLLATE utf8mb4_0900_ai_ci as id_kabupaten_kota')])
            ->distinct();

        $wilayahOptions = (clone $wilayah)->orderBy('nama_kabupaten_kota')->get()->map(fn ($w) => ['id' => $w->id_kabupaten_kota, 'name' => self::labelWilayah((string) $w->nama_kabupaten_kota)])->values();

        // Kategori pajak untuk filter (dim_objek_pajak pakai id_kategori varchar)
        $kategoriOptions = $db->table('dwh.dim_dispenda_kategori_pajak')
            ->select('id_kategori', 'nama_pajak')
            ->whereNotNull('nama_pajak')
            ->orderBy('nama_pajak')
            ->get()
            ->map(fn ($k) => ['id' => $k->id_kategori, 'name' => $k->nama_pajak])
            ->values();

        // Filter input
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');

        // Base query objek pajak (join via nik_wp ke wajib_pajak, lalu ke wilayah)
        $baseQuery = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
            ->join('dwh.dim_dispenda_kategori_pajak as kp', 'op.id_kategori', '=', 'kp.id_kategori');

        if ($kategori && $kategori !== 'Semua') {
            $baseQuery->where('op.id_kategori', $kategori);
        }
        if ($kabupaten && $kabupaten !== 'Semua') {
            $baseQuery->where('wp.id_kabupaten_kota', $kabupaten);
        }

        // ============================================================
        // 4 KPI TIPOGRAFIS MURNI
        // ============================================================

        // 1. Total Objek Pajak
        $totalObjek = (int) (clone $baseQuery)->count();

        // 2. Total Potensi Pajak (nilai_aset = potensi pajak)
        $totalPotensi = (int) (clone $baseQuery)->sum('op.nilai_aset');

        // 3. Rasio Objek Aktif — proxy: objek yang punya tagihan di tahun berjalan.
        // Menghormati filter kategori & kabupaten yang sama dengan $baseQuery.
        $tahunIni = (int) date('Y');
        $objekAktifQuery = $db->table('dwh.dim_dispenda_objek_pajak as op')
            ->join('dwh.dim_dispenda_wajib_pajak as wp', 'op.nik_wp', '=', 'wp.nik_wp')
            ->join('dwh.fact_dispenda_tagihan as ft', 'op.objek_pajak_key', '=', 'ft.objek_pajak_key')
            ->join('dwh.dim_dispenda_waktu as dw', 'ft.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahunIni);

        if ($kategori && $kategori !== 'Semua') {
            $objekAktifQuery->where('op.id_kategori', $kategori);
        }
        if ($kabupaten && $kabupaten !== 'Semua') {
            $objekAktifQuery->where('wp.id_kabupaten_kota', $kabupaten);
        }

        $objekAktif = (int) $db->query()
            ->fromSub($objekAktifQuery->select('op.objek_pajak_key')->distinct(), 'aktif')
            ->count();
        $rasioAktif = $totalObjek > 0 ? round(($objekAktif / $totalObjek) * 100, 1) : 0;

        // 4. Sektor Potensi Utama
        $sektorUtama = (clone $baseQuery)
            ->select('kp.nama_pajak')
            ->selectRaw('SUM(op.nilai_aset) as total_potensi')
            ->groupBy('kp.nama_pajak')
            ->orderByDesc('total_potensi')
            ->first();
        $sektorUtamaText = $sektorUtama
            ? $sektorUtama->nama_pajak.' · Kontribusi '.self::formatRingkas($sektorUtama->total_potensi).' ('.round(($sektorUtama->total_potensi / max(1, $totalPotensi)) * 100, 1).'%)'
            : '-';

        // ============================================================
        // CHART 1: Horizontal Bar — Sebaran Potensi per Kabupaten/Kota
        // ============================================================
        $potensiPerWilayah = (clone $baseQuery)
            ->select('w.nama_kabupaten_kota', 'w.id_kabupaten_kota')
            ->selectRaw('SUM(op.nilai_aset) as total_potensi')
            ->selectRaw('COUNT(*) as jumlah_objek')
            ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota')
            ->orderByDesc('total_potensi')
            ->get()
            ->map(fn ($r) => [
                'daerah' => self::labelWilayah($r->nama_kabupaten_kota),
                'potensi' => (int) $r->total_potensi,
                'jumlah_objek' => (int) $r->jumlah_objek,
                'label' => self::formatRingkas($r->total_potensi),
            ])
            ->values();

        // ============================================================
        // CHART 2: Donut Split — Komposisi Potensi per Kategori Pajak
        // ============================================================
        $komposisiPotensi = (clone $baseQuery)
            ->select('kp.nama_pajak', 'kp.id_kategori')
            ->selectRaw('SUM(op.nilai_aset) as total_potensi')
            ->selectRaw('COUNT(*) as jumlah_objek')
            ->groupBy('kp.id_kategori', 'kp.nama_pajak')
            ->orderByDesc('total_potensi')
            ->get()
            ->map(fn ($r, $k) => [
                'nama_pajak' => $r->nama_pajak,
                'total_potensi' => (int) $r->total_potensi,
                'jumlah_objek' => (int) $r->jumlah_objek,
                'pct' => $totalPotensi > 0 ? round(($r->total_potensi / $totalPotensi) * 100, 1) : 0,
                // Palet beragam per kategori (bukan gradasi hijau) agar mudah dibedakan
                'color' => ['#0E7C6B', '#E8833A', '#2563EB', '#7C3AED', '#DC2626', '#0891B2', '#65A30D', '#DB2777'][$k % 8],
            ])
            ->values();

        // ============================================================
        // TABEL: Rekapitulasi Basis Objek & Celah Realisasi (Tax Gap)
        // Agregasi terpisah per kategori pajak lalu gabungkan di PHP
        // ============================================================
        $rekapKategori = (clone $baseQuery)
            ->select('kp.nama_pajak', 'kp.id_kategori')
            ->selectRaw('COUNT(*) as jumlah_objek')
            ->selectRaw('SUM(op.nilai_aset) as potensi_tahunan')
            ->groupBy('kp.id_kategori', 'kp.nama_pajak')
            ->orderByDesc('potensi_tahunan')
            ->get();

        // Realisasi tagihan per kategori (query terpisah, hindari JOIN fan-out)
        $realisasiPerKategori = [];
        foreach ($rekapKategori as $kat) {
            $realisasiQuery = $db->table('dwh.fact_dispenda_tagihan as ft')
                ->join('dwh.fact_dispenda_pembayaran as fp', 'ft.fact_tagihan_key', '=', 'fp.fact_tagihan_key')
                ->join('dwh.dim_dispenda_wajib_pajak as wp', 'ft.wajib_pajak_key', '=', 'wp.wajib_pajak_key')
                ->joinSub(clone $wilayah, 'w', 'wp.id_kabupaten_kota', '=', 'w.id_kabupaten_kota')
                ->where('ft.kategori_pajak_key', $kat->id_kategori); // FK int di fact_tagihan

            if ($kabupaten && $kabupaten !== 'Semua') {
                $realisasiQuery->where('wp.id_kabupaten_kota', $kabupaten);
            }

            $realisasiPerKategori[$kat->id_kategori] = (int) $realisasiQuery->sum('fp.total_bayar');
        }

        $rows = $rekapKategori->map(function ($kat) use ($realisasiPerKategori) {
            $potensi = (int) $kat->potensi_tahunan;
            $realisasi = $realisasiPerKategori[$kat->id_kategori] ?? 0;
            $pctRealisasi = $potensi > 0 ? round(($realisasi / $potensi) * 100, 1) : 0;

            // Status Optimalisasi
            if ($pctRealisasi >= 90) {
                $status = 'Optimal';
                $statusClass = 'prc-status-berjalan';
            } elseif ($pctRealisasi >= 60) {
                $status = 'Perlu Akselerasi';
                $statusClass = 'prc-status-terkendala';
            } else {
                $status = 'Evaluasi Khusus';
                $statusClass = 'prc-status-belum';
            }

            return [
                'kategori' => $kat->nama_pajak,
                'jumlah_objek' => (int) $kat->jumlah_objek,
                'potensi_tahunan' => $potensi,
                'realisasi_tagihan' => $realisasi,
                'pct_realisasi' => $pctRealisasi,
                'status' => $status,
                'status_class' => $statusClass,
                'is_total' => false,
            ];
        })->values();

        // Baris Total / Rata-rata
        $totalObjekAll = $rows->sum('jumlah_objek');
        $totalPotensiAll = $rows->sum('potensi_tahunan');
        $totalRealisasiAll = $rows->sum('realisasi_tagihan');
        $avgPct = $totalPotensiAll > 0 ? round(($totalRealisasiAll / $totalPotensiAll) * 100, 1) : 0;
        $rows->push([
            'kategori' => 'TOTAL / RATA-RATA',
            'jumlah_objek' => $totalObjekAll,
            'potensi_tahunan' => $totalPotensiAll,
            'realisasi_tagihan' => $totalRealisasiAll,
            'pct_realisasi' => $avgPct,
            'status' => $avgPct >= 90 ? 'Optimal' : ($avgPct >= 60 ? 'Perlu Akselerasi' : 'Evaluasi Khusus'),
            'status_class' => $avgPct >= 90 ? 'prc-status-berjalan' : ($avgPct >= 60 ? 'prc-status-terkendala' : 'prc-status-belum'),
            'is_total' => true,
        ]);

        // Data untuk chart JSON
        $potensiPerWilayahJson = $potensiPerWilayah;
        $komposisiPotensiJson = $komposisiPotensi;
        $rekapRowsJson = $rows;

        return view('Dispenda.potensi_objek_pajak', [
            'kategori' => $kategori,
            'kabupaten' => $kabupaten,
            'wilayahOptions' => $wilayahOptions,
            'kategoriOptions' => $kategoriOptions,
            'kpi' => [
                'total_objek' => $totalObjek,
                'total_potensi' => $totalPotensi,
                'rasio_aktif' => $rasioAktif,
                'objek_aktif' => $objekAktif,
                'sektor_utama' => $sektorUtamaText,
            ],
            'potensiPerWilayah' => $potensiPerWilayahJson,
            'komposisiPotensi' => $komposisiPotensiJson,
            'rekapRows' => $rekapRowsJson,
        ]);
    }

    /**
     * Export Kepatuhan & Tunggakan
     */
    public function exportKepatuhan(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');

        $filename = 'Kepatuhan_Tunggakan_'.$tahun.'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new KepatuhanExport($tahun, $kategori, $kabupaten), $filename);
    }

    /**
     * Export Potensi & Sebaran Objek Pajak
     */
    public function exportPotensiObjek(Request $request)
    {
        $kategori = $request->input('kategori', 'Semua');
        $kabupaten = $request->input('kabupaten', 'Semua');

        $filename = 'Potensi_Objek_Pajak_'.date('Ymd_His').'.xlsx';

        return Excel::download(new PotensiObjekExport($kategori, $kabupaten), $filename);
    }

    /**
     * Map kebijakan dari kategori pajak dominan
     */
    private static function mapKebijakanDariKategori(string $faktor): string
    {
        $f = strtolower($faktor);
        if (str_contains($f, 'pkb roda 4') || str_contains($f, 'pkb roda 2') || str_contains($f, 'pajak kendaraan')) {
            return 'Samsat Keliling & E-Samsat';
        }
        if (str_contains($f, 'alat berat')) {
            return 'Audit & Penagihan Korporasi';
        }
        if (str_contains($f, 'air permukaan')) {
            return 'Audit & Penagihan Korporasi';
        }
        if (str_contains($f, 'rokok') || str_contains($f, 'pajak hotel') || str_contains($f, 'pajak restoran') || str_contains($f, 'pajak hiburan')) {
            return 'Sosialisasi & Kanal Digital';
        }

        return 'Sosialisasi & Kanal Digital';
    }
}

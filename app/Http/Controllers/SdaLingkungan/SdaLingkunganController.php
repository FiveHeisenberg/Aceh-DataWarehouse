<?php

namespace App\Http\Controllers\SdaLingkungan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Modul SDA & Lingkungan.
 *
 * Catatan metodologi: DWH menyimpan parameter mentah (status mutu air, kategori
 * ISPU udara, volume sampah, luas tutupan lahan, izin). "Indeks Kualitas Air (IKA)"
 * dan "Indeks Kualitas Udara (IKU)" di halaman ini adalah SKOR TURUNAN 0â€“100 yang
 * dihitung dari kategori/status pada data, bukan indeks resmi pemerintah. Tujuannya
 * memberi ringkasan cepat; angka mentah tetap ditampilkan di grafik & tabel.
 *
 * Anti fan-out: dim_sda_wilayah berisi satu baris per desa. Fakta selalu di-join ke
 * wilayah lewat `wilayah_key` (unik per baris) lalu diagregasi GROUP BY kabupaten/kota,
 * sehingga tidak terjadi perkalian ganda.
 */
class SdaLingkunganController extends Controller
{
    private function tahunList($db): array
    {
        return $db->table('dwh.dim_sda_waktu')
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->values()
            ->all();
    }

    private function tahunAktif(Request $request, array $tahunList): int
    {
        $tahun = (int) $request->query('tahun', $tahunList[0] ?? date('Y'));

        if (! in_array($tahun, $tahunList, true)) {
            $tahun = (int) ($tahunList[0] ?? date('Y'));
        }

        return $tahun;
    }

    /** Skor turunan kualitas air dari status mutu (0â€“100). */
    private function waterScoreSql(): string
    {
        return "AVG(CASE
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%memenuhi%' THEN 90
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%ringan%' THEN 70
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%sedang%' THEN 50
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%berat%' THEN 30
            ELSE 50 END)";
    }

    /** Skor turunan kualitas udara dari kategori ISPU (0â€“100). */
    private function airScoreSql(): string
    {
        return "AVG(CASE
            WHEN LOWER(COALESCE(f.kategori_ispu, '')) LIKE '%berbahaya%' THEN 20
            WHEN LOWER(COALESCE(f.kategori_ispu, '')) LIKE '%sangat tidak sehat%' THEN 35
            WHEN LOWER(COALESCE(f.kategori_ispu, '')) LIKE '%tidak sehat%' THEN 55
            WHEN LOWER(COALESCE(f.kategori_ispu, '')) LIKE '%sedang%' THEN 75
            WHEN LOWER(COALESCE(f.kategori_ispu, '')) LIKE '%baik%' THEN 90
            ELSE 70 END)";
    }

    /** Skor turunan kualitas air untuk satu baris status mutu (0â€“100). */
    private function waterScoreFromStatus(?string $status): float
    {
        $s = strtolower((string) $status);

        return match (true) {
            str_contains($s, 'memenuhi') => 90.0,
            str_contains($s, 'ringan') => 70.0,
            str_contains($s, 'sedang') => 50.0,
            str_contains($s, 'berat') => 30.0,
            default => 50.0,
        };
    }

    /** Skor turunan kualitas udara untuk satu baris kategori ISPU (0â€“100). */
    private function airScoreFromCategory(?string $kategori): float
    {
        $s = strtolower((string) $kategori);

        return match (true) {
            str_contains($s, 'berbahaya') => 20.0,
            str_contains($s, 'sangat tidak sehat') => 35.0,
            str_contains($s, 'tidak sehat') => 55.0,
            str_contains($s, 'sedang') => 75.0,
            str_contains($s, 'baik') => 90.0,
            default => 70.0,
        };
    }

    /** Kategori + warna badge untuk skor 0â€“100 (dipakai KPI IKA/IKU). */
    private function scoreBadge(float $score): array
    {
        return match (true) {
            $score >= 80 => ['label' => 'Baik', 'bg' => '#d1fae5', 'color' => '#065f46'],
            $score >= 60 => ['label' => 'Sedang', 'bg' => '#fef3c7', 'color' => '#92400e'],
            default => ['label' => 'Perlu Perhatian', 'bg' => '#fdecec', 'color' => '#c0503b'],
        };
    }

    /** Daftar kabupaten/kota untuk dropdown filter (satu nilai per wilayah). */
    private function wilayahList($db): array
    {
        return $db->table('dwh.dim_sda_wilayah')
            ->select('nama_kabupaten_kota')
            ->whereNotNull('nama_kabupaten_kota')
            ->distinct()
            ->orderBy('nama_kabupaten_kota')
            ->pluck('nama_kabupaten_kota')
            ->map(fn ($w) => trim((string) $w))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Kategori aktif dari query string, divalidasi terhadap daftar yang tersedia. */
    private function kategoriAktif(Request $request, array $daftar): string
    {
        $kategori = trim((string) $request->query('kategori', 'Semua'));

        return $kategori !== '' && in_array($kategori, $daftar, true) ? $kategori : 'Semua';
    }

    /** Wilayah aktif dari query string; "Semua" berarti tanpa filter. */
    private function wilayahAktif(Request $request, array $daftar): string
    {
        $wilayah = trim((string) $request->query('wilayah', 'Semua'));

        return $wilayah !== '' && in_array($wilayah, $daftar, true) ? $wilayah : 'Semua';
    }

    // =====================================================================
    // 1. KUALITAS AIR & UDARA
    // =====================================================================
    public function kualitasAirUdara(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);

        $wilayahList = $this->wilayahList($db);
        $wilayahAktif = $this->wilayahAktif($request, $wilayahList);
        $wilayahFilter = $wilayahAktif === 'Semua' ? null : $wilayahAktif;

        // Kategori = gabungan status mutu air dan kategori ISPU udara. Satu nilai hanya
        // bermakna untuk satu jenis pengukuran, jadi filter dipasang per tabel fakta:
        // saat kategori air dipilih, sisi udara dikosongkan (KPI IKU tampil "-") supaya
        // angka dari dimensi lain tidak terbaca sebagai hasil filter.
        $kategoriAirList = $db->table('dwh.fact_sda_kualitas_air')
            ->select('status_mutu')->distinct()->pluck('status_mutu')
            ->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $kategoriUdaraList = $db->table('dwh.fact_sda_kualitas_udara')
            ->select('kategori_ispu')->distinct()->pluck('kategori_ispu')
            ->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $kategoriList = collect($kategoriAirList)->merge($kategoriUdaraList)->unique()->sort()->values()->all();
        $kategori = $this->kategoriAktif($request, $kategoriList);
        $kategoriAir = in_array($kategori, $kategoriAirList, true) ? $kategori : null;
        $kategoriUdara = in_array($kategori, $kategoriUdaraList, true) ? $kategori : null;

        $faktaAir = $db->table('dwh.fact_sda_kualitas_air')
            ->when($kategoriAir !== null, fn ($q) => $q->where('status_mutu', $kategoriAir))
            ->when($kategoriUdara !== null, fn ($q) => $q->whereRaw('1 = 0'));
        $faktaUdara = $db->table('dwh.fact_sda_kualitas_udara')
            ->when($kategoriUdara !== null, fn ($q) => $q->where('kategori_ispu', $kategoriUdara))
            ->when($kategoriAir !== null, fn ($q) => $q->whereRaw('1 = 0'));

        // $wilayahAll dipakai untuk peta choropleth (butuh seluruh kabupaten),
        // $wilayah versi ter-filter dipakai untuk KPI/grafik/tabel.
        $wilayahAll = $db->table('dwh.dim_sda_wilayah')
            ->select('wilayah_key', 'nama_kabupaten_kota')
            ->whereNotNull('nama_kabupaten_kota')
            ->distinct();

        $wilayah = clone $wilayahAll;
        if ($wilayahFilter) {
            $wilayah->where('nama_kabupaten_kota', $wilayahFilter);
        }

        $waterScore = $this->waterScoreSql();
        $airScore = $this->airScoreSql();

        // ---- Skor rata-rata tahun aktif ----
        $ikaNilai = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->selectRaw("$waterScore as nilai")
            ->value('nilai');

        $ikuNilai = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->selectRaw("$airScore as nilai")
            ->value('nilai');

        // null = tidak ada sampel pada irisan filter aktif; view menampilkannya sebagai "-".
        $ika = $ikaNilai === null ? null : (float) $ikaNilai;
        $iku = $ikuNilai === null ? null : (float) $ikuNilai;

        $ikaBadge = $ika === null ? null : $this->scoreBadge($ika);
        $ikuBadge = $iku === null ? null : $this->scoreBadge($iku);

        // ---- Stasiun pantau ----
        $stasiunBase = $db->table('dwh.dim_sda_stasiun_pantau as s');
        if ($wilayahFilter) {
            $stasiunBase->join('dwh.dim_sda_wilayah as ws', 'ws.id_desa', '=', 's.id_desa')
                ->where('ws.nama_kabupaten_kota', $wilayahFilter);
        }
        $totalStasiun = (int) (clone $stasiunBase)->distinct()->count('s.stasiun_key');
        $stasiunAir = (int) (clone $stasiunBase)
            ->whereRaw("LOWER(COALESCE(s.jenis_stasiun, '')) LIKE '%air%'")
            ->distinct()->count('s.stasiun_key');
        $stasiunUdara = (int) (clone $stasiunBase)
            ->whereRaw("LOWER(COALESCE(s.jenis_stasiun, '')) LIKE '%udara%'")
            ->distinct()->count('s.stasiun_key');

        // ---- Per kabupaten/kota ----
        $ikaRows = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$waterScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $ikuRows = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$airScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $perKabupaten = collect($ikaRows->keys())->merge($ikuRows->keys())->unique()->values()
            ->map(fn ($nama) => [
                'nama' => $nama,
                'ika' => isset($ikaRows[$nama]) ? round((float) $ikaRows[$nama]->nilai, 1) : null,
                'iku' => isset($ikuRows[$nama]) ? round((float) $ikuRows[$nama]->nilai, 1) : null,
            ])
            ->sortByDesc('ika')
            ->values()
            ->take(8)
            ->all();

        // ---- Rekap seluruh wilayah (tabel bawah, tanpa limit) ----
        // Jumlah stasiun = stasiun unik yang punya pengukuran air/udara pada tahun aktif.
        // Filter kategori ikut diterapkan ke masing-masing sisi UNION supaya jumlah
        // stasiun konsisten dengan grafik yang sudah ter-filter.
        $unionAir = 'SELECT wilayah_key, stasiun_key, waktu_key FROM dwh.fact_sda_kualitas_air';
        $unionUdara = 'SELECT wilayah_key, stasiun_key, waktu_key FROM dwh.fact_sda_kualitas_udara';
        $rekapBindings = [];
        if ($kategoriAir !== null) {
            $unionAir .= ' WHERE status_mutu = ?';
            $unionUdara .= ' WHERE 1 = 0';
            $rekapBindings[] = $kategoriAir;
        } elseif ($kategoriUdara !== null) {
            $unionUdara .= ' WHERE kategori_ispu = ?';
            $unionAir .= ' WHERE 1 = 0';
            $rekapBindings[] = $kategoriUdara;
        }

        $rekapWhere = 'WHERE dw.tahun = ?';
        $rekapBindings[] = $tahun;
        if ($wilayahFilter) {
            $rekapWhere .= ' AND w.nama_kabupaten_kota = ?';
            $rekapBindings[] = $wilayahFilter;
        }

        $rekapStasiunRows = $db->select(
            'SELECT w.nama_kabupaten_kota AS wilayah, COUNT(DISTINCT u.stasiun_key) AS jumlah
             FROM (
                 '.$unionAir.'
                 UNION
                 '.$unionUdara.'
             ) u
             JOIN dwh.dim_sda_waktu dw ON dw.waktu_key = u.waktu_key
             JOIN dwh.dim_sda_wilayah w ON w.wilayah_key = u.wilayah_key
             '.$rekapWhere.'
             GROUP BY w.nama_kabupaten_kota',
            $rekapBindings
        );
        $rekapStasiun = collect($rekapStasiunRows)->pluck('jumlah', 'wilayah')->all();

        // ---- Config: minimal stasiun per wilayah untuk validitas statistik ----
        $minStasiunPerWilayah = 3;

        $rekapWilayah = collect($ikaRows->keys())
            ->merge($ikuRows->keys())
            ->merge(array_keys($rekapStasiun))
            ->unique()
            ->map(fn ($nama) => [
                'wilayah' => $nama,
                'jumlah_stasiun' => (int) ($rekapStasiun[$nama] ?? 0),
                'min_stasiun' => $minStasiunPerWilayah,
                'stasiun_cukup' => (($rekapStasiun[$nama] ?? 0) >= $minStasiunPerWilayah),
                'ika' => isset($ikaRows[$nama]) ? round((float) $ikaRows[$nama]->nilai, 1) : null,
                'iku' => isset($ikuRows[$nama]) ? round((float) $ikuRows[$nama]->nilai, 1) : null,
            ])
            ->sortByDesc(function ($r) {
                $skor = array_filter([$r['ika'], $r['iku']], fn ($v) => $v !== null);

                return $skor ? array_sum($skor) / count($skor) : -1;
            })
            ->values()
            ->all();

        // ---- Tren tahunan ----
        $ikaTren = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->select('dw.tahun', DB::raw("$waterScore as nilai"))
            ->groupBy('dw.tahun')->get()->keyBy('tahun');

        $ikuTren = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->select('dw.tahun', DB::raw("$airScore as nilai"))
            ->groupBy('dw.tahun')->get()->keyBy('tahun');

        $trenYears = collect($ikaTren->keys())->merge($ikuTren->keys())->unique()->sort()->values();
        $tren = [
            'tahun' => $trenYears->all(),
            'ika' => $trenYears->map(fn ($t) => isset($ikaTren[$t]) ? round((float) $ikaTren[$t]->nilai, 1) : null)->all(),
            'iku' => $trenYears->map(fn ($t) => isset($ikuTren[$t]) ? round((float) $ikuTren[$t]->nilai, 1) : null)->all(),
        ];

        // ---- Tren bulanan (12 bulan per tahun, untuk semua tahun yang tersedia) ----
        $bulanLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $ikaBulananAll = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->whereNotNull('dw.bulan')
            ->select('dw.tahun', 'dw.bulan', DB::raw("$waterScore as nilai"))
            ->groupBy('dw.tahun', 'dw.bulan')
            ->get()
            ->groupBy('tahun');

        $ikuBulananAll = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->whereNotNull('dw.bulan')
            ->select('dw.tahun', 'dw.bulan', DB::raw("$airScore as nilai"))
            ->groupBy('dw.tahun', 'dw.bulan')
            ->get()
            ->groupBy('tahun');

        $trenBulananByYear = [];
        foreach ($tahunList as $t) {
            $ikaByMonth = ($ikaBulananAll[$t] ?? collect())->keyBy('bulan');
            $ikuByMonth = ($ikuBulananAll[$t] ?? collect())->keyBy('bulan');
            $trenBulananByYear[(string) $t] = [
                'bulan' => $bulanLabels,
                'ika' => array_map(fn ($b) => isset($ikaByMonth[$b]) ? round((float) $ikaByMonth[$b]->nilai, 1) : null, range(1, 12)),
                'iku' => array_map(fn ($b) => isset($ikuByMonth[$b]) ? round((float) $ikuByMonth[$b]->nilai, 1) : null, range(1, 12)),
            ];
        }

        $trenBulanan = $trenBulananByYear[(string) $tahun] ?? [
            'bulan' => $bulanLabels,
            'ika' => array_fill(0, 12, null),
            'iku' => array_fill(0, 12, null),
        ];

        // ---- Peta choropleth IKA/IKU per kabupaten (seluruh wilayah, tahun aktif) ----
        $petaIka = $db->query()->fromSub($wilayahAll, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$waterScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->nama => round((float) $r->nilai, 1)])
            ->all();

        $petaIku = $db->query()->fromSub($wilayahAll, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$airScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->nama => round((float) $r->nilai, 1)])
            ->all();

        // ---- Status mutu (donut) ----
        $warnaStatus = [
            'Memenuhi Baku Mutu' => '#0E7C6B',
            'Cemar Ringan' => '#7DBE8D',
            'Tercemar Ringan' => '#7DBE8D',
            'Cemar Sedang' => '#F0A54A',
            'Tercemar Sedang' => '#F0A54A',
            'Cemar Berat' => '#C0503B',
            'Tercemar Berat' => '#C0503B',
        ];
        $statusMutu = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('f.status_mutu as label', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('f.status_mutu')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => (int) $r->jumlah,
                'warna' => $warnaStatus[$r->label] ?? '#94A3B8',
            ])->values()->all();

        // ---- Detail sampel air per status mutu (untuk drill-down modal) ----
        $detailMutuAirRows = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->join('dwh.dim_sda_stasiun_pantau as s', 'f.stasiun_key', '=', 's.stasiun_key')
            ->where('dw.tahun', $tahun)
            ->select(
                'f.status_mutu',
                's.nama_stasiun',
                'w.nama_kabupaten_kota',
                'dw.tanggal as tanggal_pengukuran',
                'f.ph_air',
                'f.bod_mg_l',
                'f.cod_mg_l',
                'f.tss_mg_l'

            )
            ->orderBy('f.status_mutu')
            ->orderBy('s.nama_stasiun')
            ->get();

        $detailMutuAir = $detailMutuAirRows
            ->groupBy('status_mutu')
            ->map(function ($rows, $status) {
                return $rows->map(function ($r) use ($status) {
                    $skor = match (true) {
                        str_contains(strtolower($status), 'memenuhi') => 90.0,
                        str_contains(strtolower($status), 'ringan') => 70.0,
                        str_contains(strtolower($status), 'sedang') => 50.0,
                        str_contains(strtolower($status), 'berat') => 30.0,
                        default => 50.0,
                    };

                    return [
                        'nama_stasiun' => $r->nama_stasiun ?: '-',
                        'kabupaten_kota' => $r->nama_kabupaten_kota ?: '-',
                        'tanggal_pengukuran' => $r->tanggal_pengukuran,
                        'ph' => $r->ph_air !== null ? round((float) $r->ph_air, 2) : null,
                        'bod' => $r->bod_mg_l !== null ? round((float) $r->bod_mg_l, 2) : null,
                        'cod' => $r->cod_mg_l !== null ? round((float) $r->cod_mg_l, 2) : null,
                        'tss' => $r->tss_mg_l !== null ? round((float) $r->tss_mg_l, 2) : null,

                        'status_mutu' => $status ?: 'Tidak Diketahui',
                        'ika' => round($skor, 1),
                    ];
                })->values()->all();
            })->all();

        // ---- Status ISPU udara (donut) ----
        $warnaIsu = [
            'Baik' => '#0e7c6b',
            'Sedang' => '#f0a54a',
            'Tidak Sehat' => '#c0503b',
            'Sangat Tidak Sehat' => '#8b0000',
            'Berbahaya' => '#7e0023',
        ];
        $statusMutuUdara = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('f.kategori_ispu as label', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('f.kategori_ispu')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => (int) $r->jumlah,
                'warna' => $warnaIsu[$r->label] ?? '#94A3B8',
            ])->values()->all();

        // ---- Status Mutu Gabungan Air + Udara (untuk donut gabungan) ----
        $warnaGabungan = array_merge($warnaStatus, $warnaIsu);
        $statusMutuGabungan = collect($statusMutu)
            ->merge($statusMutuUdara)
            ->map(function ($item) {
                return [
                    'label' => $item['label'],
                    'jumlah' => $item['jumlah'],
                    'warna' => $item['warna'],
                    'tipe' => isset($warnaStatus[$item['label']]) ? 'Air' : 'Udara',
                ];
            })
            ->values()
            ->all();

        // ---- Tren per Wilayah (tahunan & bulanan semua tahun dalam 4 grouped queries) ----
        $ikaWilTahunan = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->select('w.nama_kabupaten_kota as wilayah', 'dw.tahun', DB::raw("$waterScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota', 'dw.tahun')
            ->get()
            ->groupBy('wilayah');

        $ikuWilTahunan = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->select('w.nama_kabupaten_kota as wilayah', 'dw.tahun', DB::raw("$airScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota', 'dw.tahun')
            ->get()
            ->groupBy('wilayah');

        $ikaWilBulanan = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaAir, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->whereNotNull('dw.bulan')
            ->select('w.nama_kabupaten_kota as wilayah', 'dw.tahun', 'dw.bulan', DB::raw("$waterScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota', 'dw.tahun', 'dw.bulan')
            ->get()
            ->groupBy('wilayah');

        $ikuWilBulanan = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->whereNotNull('dw.tahun')
            ->whereNotNull('dw.bulan')
            ->select('w.nama_kabupaten_kota as wilayah', 'dw.tahun', 'dw.bulan', DB::raw("$airScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota', 'dw.tahun', 'dw.bulan')
            ->get()
            ->groupBy('wilayah');

        $wilayahListForTrend = collect($ikaWilTahunan->keys())
            ->merge($ikuWilTahunan->keys())
            ->merge(collect($rekapWilayah)->pluck('wilayah'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $trenPerWilayah = [];
        foreach ($wilayahListForTrend as $wil) {
            $ikaYears = ($ikaWilTahunan[$wil] ?? collect())->keyBy('tahun');
            $ikuYears = ($ikuWilTahunan[$wil] ?? collect())->keyBy('tahun');
            $wilYears = collect($ikaYears->keys())->merge($ikuYears->keys())->unique()->sort()->values();

            $ikaByYearMonth = ($ikaWilBulanan[$wil] ?? collect())->groupBy('tahun');
            $ikuByYearMonth = ($ikuWilBulanan[$wil] ?? collect())->groupBy('tahun');

            $bulananByYear = [];
            foreach ($tahunList as $t) {
                $ikaM = ($ikaByYearMonth[$t] ?? collect())->keyBy('bulan');
                $ikuM = ($ikuByYearMonth[$t] ?? collect())->keyBy('bulan');
                $bulananByYear[(string) $t] = [
                    'bulan' => $bulanLabels,
                    'ika' => array_map(fn ($b) => isset($ikaM[$b]) ? round((float) $ikaM[$b]->nilai, 1) : null, range(1, 12)),
                    'iku' => array_map(fn ($b) => isset($ikuM[$b]) ? round((float) $ikuM[$b]->nilai, 1) : null, range(1, 12)),
                ];
            }

            $trenPerWilayah[$wil] = [
                'tahunan' => [
                    'tahun' => $wilYears->all(),
                    'ika' => $wilYears->map(fn ($t) => isset($ikaYears[$t]) ? round((float) $ikaYears[$t]->nilai, 1) : null)->all(),
                    'iku' => $wilYears->map(fn ($t) => isset($ikuYears[$t]) ? round((float) $ikuYears[$t]->nilai, 1) : null)->all(),
                ],
                'bulanan' => $bulananByYear,
            ];
        }

        // ---- Info rumus IKA/IKU untuk tooltip UI ----
        $ikaFormula = 'IKA = rata-rata skor per stasiun: Memenuhi=90, Cemar Ringan=70, Cemar Sedang=50, Cemar Berat=30';
        $ikuFormula = 'IKU = rata-rata skor per stasiun: Baik=90, Sedang=75, Tidak Sehat=55, Sangat Tidak Sehat=35, Berbahaya=20';

        // ---- Detail ISPU udara per kategori (untuk drill-down modal) ----
        $detailMutuUdaraRows = $db->query()->fromSub($wilayah, 'w')
            ->joinSub($faktaUdara, 'f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->join('dwh.dim_sda_stasiun_pantau as s', 'f.stasiun_key', '=', 's.stasiun_key')
            ->where('dw.tahun', $tahun)
            ->select(
                'f.kategori_ispu',
                's.nama_stasiun',
                'w.nama_kabupaten_kota',
                'dw.tanggal as tanggal_pengukuran',
                'f.pm10', 'f.so2', 'f.co', 'f.o3', 'f.no2'

            )
            ->orderBy('f.kategori_ispu')
            ->orderBy('s.nama_stasiun')
            ->get();

        $detailMutuUdara = $detailMutuUdaraRows
            ->groupBy('kategori_ispu')
            ->map(function ($rows, $status) {
                return $rows->map(function ($r) use ($status) {
                    return [
                        'nama_stasiun' => $r->nama_stasiun ?: '-',
                        'kabupaten_kota' => $r->nama_kabupaten_kota ?: '-',
                        'tanggal_pengukuran' => $r->tanggal_pengukuran,
                        'pm10' => $r->pm10 !== null ? round((float) $r->pm10, 2) : null,

                        'so2' => $r->so2 !== null ? round((float) $r->so2, 2) : null,
                        'co' => $r->co !== null ? round((float) $r->co, 2) : null,
                        'o3' => $r->o3 !== null ? round((float) $r->o3, 2) : null,
                        'no2' => $r->no2 !== null ? round((float) $r->no2, 2) : null,

                        'kategori_ispu' => $status ?: 'Tidak Diketahui',
                    ];
                })->values()->all();
            })->all();

        // ---- Peta stasiun ----
        $stasiunQuery = $db->table('dwh.dim_sda_stasiun_pantau as s')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 's.id_desa')
            ->select('s.stasiun_key', 's.id_stasiun', 's.nama_stasiun', 's.jenis_stasiun', 's.koordinat_gps', 's.status_aktif', 'w.nama_kabupaten_kota');

        if ($wilayahFilter) {
            $stasiunQuery->where('w.nama_kabupaten_kota', $wilayahFilter);
        }

        $stasiunRows = $stasiunQuery->get();

        // ---- Wilayah list for map dropdown (all kabupaten from dim_sda_wilayah) ----
        $mapWilayahList = $db->table('dwh.dim_sda_wilayah')
            ->select('nama_kabupaten_kota')
            ->distinct()
            ->orderBy('nama_kabupaten_kota')
            ->pluck('nama_kabupaten_kota')
            ->filter()
            ->values()
            ->all();

        $stasiunKeys = $stasiunRows->pluck('stasiun_key')->filter()->unique()->values()->all();

        // Pengukuran terakhir per stasiun (dipakai di popup peta).
        $latestAir = collect();
        $latestUdara = collect();

        if ($stasiunKeys) {
            $latestAir = $db->query()->fromSub($faktaAir, 'f')
                ->join('dwh.dim_sda_waktu as w', 'f.waktu_key', '=', 'w.waktu_key')
                ->whereIn('f.stasiun_key', $stasiunKeys)
                ->orderByDesc('w.tanggal')
                ->orderByDesc('f.waktu_key')
                ->get(['f.stasiun_key', 'f.status_mutu', 'w.tanggal'])
                ->unique('stasiun_key')
                ->keyBy('stasiun_key');

            $latestUdara = $db->query()->fromSub($faktaUdara, 'f')
                ->join('dwh.dim_sda_waktu as w', 'f.waktu_key', '=', 'w.waktu_key')
                ->whereIn('f.stasiun_key', $stasiunKeys)
                ->orderByDesc('w.tanggal')
                ->orderByDesc('f.waktu_key')
                ->get(['f.stasiun_key', 'f.kategori_ispu', 'w.tanggal'])
                ->unique('stasiun_key')
                ->keyBy('stasiun_key');
        }

        $stasiun = $stasiunRows
            ->map(function ($s) use ($latestAir, $latestUdara) {
                $parts = preg_split('/[\s,;]+/', trim((string) $s->koordinat_gps));
                $a = isset($parts[0]) ? (float) $parts[0] : null;
                $b = isset($parts[1]) ? (float) $parts[1] : null;

                // Normalisasi: Aceh berada di lintang ~2..6 dan bujur ~95..98.
                // Sebagian sumber menyimpan "lng,lat", jadi tukar bila urutannya terbalik.
                $lat = $a;
                $lng = $b;
                if ($a !== null && $b !== null && abs($a) > 90 && abs($b) <= 90) {
                    $lat = $b;
                    $lng = $a;
                }
                $jenis = str_contains(strtolower((string) $s->jenis_stasiun), 'udara') ? 'Udara' : 'Air';
                $aktif = str_contains(strtolower((string) $s->status_aktif), 'non') ? false : true;

                $air = $latestAir[$s->stasiun_key] ?? null;
                $udara = $latestUdara[$s->stasiun_key] ?? null;

                return [
                    'key' => $s->stasiun_key,
                    'id' => $s->id_stasiun,
                    'nama' => $s->nama_stasiun ?: '-',
                    'jenis' => $jenis,
                    'lat' => $lat,
                    'lng' => $lng,
                    'kabupaten' => $s->nama_kabupaten_kota ?: '-',
                    'aktif' => $aktif,
                    'air' => $air ? [
                        'status' => $air->status_mutu ?: '-',
                        'skor' => round($this->waterScoreFromStatus($air->status_mutu), 1),
                        'tanggal' => $air->tanggal,
                    ] : null,
                    'udara' => $udara ? [
                        'status' => $udara->kategori_ispu ?: '-',
                        'skor' => round($this->airScoreFromCategory($udara->kategori_ispu), 1),
                        'tanggal' => $udara->tanggal,
                    ] : null,
                ];
            })
            ->filter(fn ($s) => $s['lat'] !== null && $s['lng'] !== null)
            ->values()->all();

        $kabupatenCount = collect($stasiun)->pluck('kabupaten')
            ->reject(fn ($n) => $n === '-')
            ->unique()
            ->count();

        // Total kabupaten/kota di dimensi (23), untuk menjelaskan cakupan stasiun.
        $kabupatenTotal = (int) $db->table('dwh.dim_sda_wilayah')
            ->distinct()
            ->count('nama_kabupaten_kota');

        return view('Sda-Lingkungan.kualitas-air-udara', compact(
            'tahunList', 'tahun', 'wilayahList', 'wilayahFilter', 'wilayahAktif',
            'kategoriList', 'kategori',
            'ika', 'iku', 'ikaBadge', 'ikuBadge', 'totalStasiun', 'stasiunAir', 'stasiunUdara',
            'perKabupaten', 'tren', 'trenBulanan', 'statusMutu', 'detailMutuAir', 'stasiun',
            'petaIka', 'petaIku', 'kabupatenCount', 'kabupatenTotal', 'rekapWilayah',
            'statusMutuUdara', 'detailMutuUdara',
            'statusMutuGabungan', 'trenPerWilayah', 'trenBulananByYear', 'wilayahListForTrend',
            'ikaFormula', 'ikuFormula', 'minStasiunPerWilayah',
            'mapWilayahList'
        ));
    }

    // =====================================================================
    // 2. TIMBULAN & SAMPAH
    // =====================================================================
    public function timbulanSampah(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);

        $wilayahList = $this->wilayahList($db);
        $wilayahAktif = $this->wilayahAktif($request, $wilayahList);
        $wilayahFilter = $wilayahAktif === 'Semua' ? null : $wilayahAktif;

        // Kategori = jenis sampah dominan yang tercatat pada fakta timbulan.
        $kategoriList = $db->table('dwh.fact_sda_timbulan_sampah')
            ->select('jenis_sampah_dominan')->distinct()->pluck('jenis_sampah_dominan')
            ->map(fn ($v) => trim((string) $v))->filter()->unique()->sort()->values()->all();
        $kategori = $this->kategoriAktif($request, $kategoriList);

        // Wilayah tidak ada di fakta timbulan (fakta -> fasilitas -> desa). Filter wilayah
        // diterjemahkan jadi daftar fasilitas_key supaya tidak perlu join tambahan yang
        // bisa menggandakan SUM(volume_masuk_ton).
        $fasilitasKeys = null;
        if ($wilayahFilter) {
            $fasilitasKeys = $db->table('dwh.dim_sda_fasilitas_sampah as fa')
                ->join('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'fa.id_desa')
                ->where('w.nama_kabupaten_kota', $wilayahFilter)
                ->distinct()->pluck('fa.fasilitas_key')->all();
        }

        // $baseAll = semua tahun (untuk grafik tren), $base = tahun aktif (KPI/grafik/tabel).
        $baseAll = $db->table('dwh.fact_sda_timbulan_sampah as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->when($kategori !== 'Semua', fn ($q) => $q->where('f.jenis_sampah_dominan', $kategori))
            ->when($fasilitasKeys !== null, fn ($q) => $q->whereIn('f.fasilitas_key', $fasilitasKeys));

        $base = (clone $baseAll)->where('dw.tahun', $tahun);

        $totalTimbulan = (float) (clone $base)->sum('f.volume_masuk_ton');

        // Fasilitas & kapasitas
        $aktifQuery = $db->table('dwh.dim_sda_fasilitas_sampah as fa')
            ->whereRaw("LOWER(COALESCE(fa.status_operasional, '')) LIKE '%aktif%'")
            ->whereRaw("LOWER(COALESCE(fa.status_operasional, '')) NOT LIKE '%non%'")
            ->when($fasilitasKeys !== null, fn ($q) => $q->whereIn('fa.fasilitas_key', $fasilitasKeys));
        $fasilitasAktif = (int) (clone $aktifQuery)->count();
        $kapasitasAktif = (float) (clone $aktifQuery)->sum('fa.kapasitas_maksimal_ton');
        $fasilitasTotal = (int) $db->table('dwh.dim_sda_fasilitas_sampah as fa')
            ->when($fasilitasKeys !== null, fn ($q) => $q->whereIn('fa.fasilitas_key', $fasilitasKeys))
            ->count();
        $fasilitasNon = max(0, $fasilitasTotal - $fasilitasAktif);
        $utilisasi = $kapasitasAktif > 0 ? round($totalTimbulan / $kapasitasAktif * 100, 1) : 0.0;

        // Volume per kabupaten (join fakta -> fasilitas -> wilayah 1:1)
        $volumeRows = (clone $base)
            ->join('dwh.dim_sda_fasilitas_sampah as fa', 'f.fasilitas_key', '=', 'fa.fasilitas_key')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'fa.id_desa')
            ->whereNotNull('w.nama_kabupaten_kota')
            ->select('w.nama_kabupaten_kota as nama', DB::raw('SUM(f.volume_masuk_ton) as volume'))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $kapasitasRows = $db->table('dwh.dim_sda_fasilitas_sampah as fa')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'fa.id_desa')
            ->whereNotNull('w.nama_kabupaten_kota')
            ->when($fasilitasKeys !== null, fn ($q) => $q->whereIn('fa.fasilitas_key', $fasilitasKeys))
            ->select('w.nama_kabupaten_kota as nama', DB::raw('SUM(fa.kapasitas_maksimal_ton) as kapasitas'))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $perKabupaten = collect($volumeRows->keys())->merge($kapasitasRows->keys())->unique()->values()
            ->map(fn ($nama) => [
                'nama' => $nama,
                'volume' => round((float) ($volumeRows[$nama]->volume ?? 0), 2),
                'kapasitas' => round((float) ($kapasitasRows[$nama]->kapasitas ?? 0), 2),
            ])
            ->sortByDesc('volume')
            ->values();

        $wilayahPrioritas = $perKabupaten->filter(fn ($r) => $r['volume'] > $r['kapasitas'] && $r['kapasitas'] > 0)->count();
        $perKabupaten = $perKabupaten->take(8)->all();

        $petaVolume = $volumeRows->map(fn ($r) => round((float) $r->volume, 2))->all();

        // Rekap seluruh wilayah (tanpa limit) untuk tabel bawah.
        $rekapWilayah = collect($volumeRows->keys())
            ->merge($kapasitasRows->keys())
            ->unique()
            ->map(function ($nama) use ($volumeRows, $kapasitasRows) {
                $volume = round((float) ($volumeRows[$nama]->volume ?? 0), 2);
                $kapasitas = round((float) ($kapasitasRows[$nama]->kapasitas ?? 0), 2);

                return [
                    'wilayah' => $nama,
                    'timbulan_ton' => $volume,
                    'kapasitas_ton' => $kapasitas,
                    'utilisasi_persen' => $kapasitas > 0 ? round($volume / $kapasitas * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('timbulan_ton')
            ->values()
            ->all();

        // Tren tahunan
        $trenRows = (clone $baseAll)
            ->select('dw.tahun', DB::raw('SUM(f.volume_masuk_ton) as total'))
            ->groupBy('dw.tahun')->orderBy('dw.tahun')->get();
        $tren = [
            'tahun' => $trenRows->pluck('tahun')->map(fn ($t) => (int) $t)->all(),
            'volume' => $trenRows->map(fn ($r) => round((float) $r->total, 2))->all(),
        ];

        // Komposisi jenis sampah dominan
        $palet = ['#1F9E5A', '#2F6FED', '#F0A54A', '#C4CBD6', '#8B5CF6', '#14B8A6'];
        $komposisi = (clone $base)
            ->select('f.jenis_sampah_dominan as label', DB::raw('SUM(f.volume_masuk_ton) as jumlah'))
            ->groupBy('f.jenis_sampah_dominan')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r, $i) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => round((float) $r->jumlah, 2),
                'warna' => $palet[$i % count($palet)],
            ])->values()->all();

        // Detail per jenis sampah dominan (untuk drill-down modal donut).
        // Satu baris = satu catatan laporan (wilayah + volume + kapasitas + tanggal).
        $detailKomposisi = (clone $base)
            ->join('dwh.dim_sda_fasilitas_sampah as fa', 'f.fasilitas_key', '=', 'fa.fasilitas_key')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'fa.id_desa')
            ->whereNotNull('f.jenis_sampah_dominan')
            ->select(
                'f.jenis_sampah_dominan',
                'w.nama_kabupaten_kota as wilayah',
                'f.volume_masuk_ton',
                'fa.kapasitas_maksimal_ton as kapasitas',
                'f.tanggal_lapor'
            )
            ->orderByDesc('f.volume_masuk_ton')
            ->get()
            ->groupBy('jenis_sampah_dominan')
            ->map(fn ($rows) => $rows->map(fn ($r) => [
                'wilayah' => $r->wilayah ?: '-',
                'volume' => $r->volume_masuk_ton !== null ? round((float) $r->volume_masuk_ton, 2) : null,
                'kapasitas' => $r->kapasitas !== null ? round((float) $r->kapasitas, 2) : null,
                'tanggal' => $r->tanggal_lapor ?: '-',
            ])->values()->all())
            ->all();

        $kabupatenCount = (int) $db->table('dwh.dim_sda_wilayah')->distinct()->count('nama_kabupaten_kota');

        return view('Sda-Lingkungan.timbulan-sampah', compact(
            'tahunList', 'tahun', 'wilayahList', 'wilayahAktif', 'kategoriList', 'kategori',
            'totalTimbulan', 'kapasitasAktif', 'fasilitasAktif', 'fasilitasNon',
            'utilisasi', 'wilayahPrioritas', 'perKabupaten', 'petaVolume', 'tren', 'komposisi',
            'kabupatenCount', 'rekapWilayah', 'detailKomposisi'
        ));
    }

    // =====================================================================
    // 3. IZIN LINGKUNGAN & PERUSAHAAN
    // =====================================================================
    public function izinPerusahaan(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);

        $wilayahList = $this->wilayahList($db);
        $wilayahAktif = $this->wilayahAktif($request, $wilayahList);
        $wilayahFilter = $wilayahAktif === 'Semua' ? null : $wilayahAktif;

        // Daftar bidang usaha untuk filter dropdown (semua bidang, all-time)
        $jenisUsahaList = $db->table('dwh.dim_sda_perusahaan')
            ->whereNotNull('bidang_usaha')
            ->distinct()
            ->orderBy('bidang_usaha')
            ->pluck('bidang_usaha')
            ->map(fn ($b) => trim((string) $b))
            ->filter()
            ->unique()
            ->values()
            ->all();
        // Filter bar memakai nama generik; isinya bidang usaha perusahaan.
        $kategoriList = $jenisUsahaList;
        $kategori = $this->kategoriAktif($request, $jenisUsahaList);

        // Kategori = bidang usaha, wilayah = kabupaten/kota. Keduanya ada di dimensi
        // perusahaan, jadi filter diterjemahkan jadi daftar perusahaan_key: fakta izin
        // tidak perlu join tambahan dan COUNT(*) tidak berisiko fan-out.
        $perusahaanScope = $db->table('dwh.dim_sda_perusahaan as p');
        if ($kategori !== 'Semua') {
            $perusahaanScope->where('p.bidang_usaha', $kategori);
        }
        if ($wilayahFilter) {
            $perusahaanScope->join('dwh.dim_sda_wilayah as pw', 'pw.id_desa', '=', 'p.id_desa')
                ->where('pw.nama_kabupaten_kota', $wilayahFilter);
        }

        $totalPerusahaan = (int) (clone $perusahaanScope)->distinct()->count('p.perusahaan_key');
        $sektorCount = (int) (clone $perusahaanScope)->distinct()->count('p.bidang_usaha');

        $filterPerusahaanKeys = null;
        if ($kategori !== 'Semua' || $wilayahFilter) {
            $filterPerusahaanKeys = (clone $perusahaanScope)
                ->distinct()->pluck('p.perusahaan_key')->all();
        }

        // $izinAllBase = semua tahun (tren & audit), $izinBase = tahun aktif (KPI/grafik/tabel).
        $izinAllBase = $db->table('dwh.fact_sda_izin_lingkungan as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_terbit_key', '=', 'dw.waktu_key')
            ->when($filterPerusahaanKeys !== null, fn ($q) => $q->whereIn('f.perusahaan_key', $filterPerusahaanKeys));

        $izinBase = (clone $izinAllBase)->where('dw.tahun', $tahun);

        $totalIzin = (int) (clone $izinBase)->count();

        // Izin dianggap kedaluwarsa bila statusnya menyebut kadaluarsa/expired,
        // atau tanggal terbit + masa berlaku sudah lewat (all-time rule dipakai juga di tabel audit).
        $expiredSql = "LOWER(COALESCE(f.status_izin, '')) LIKE '%kadaluarsa%'
            OR LOWER(COALESCE(f.status_izin, '')) LIKE '%expired%'
            OR (f.tanggal_terbit IS NOT NULL AND f.masa_berlaku_tahun IS NOT NULL AND DATE_ADD(f.tanggal_terbit, INTERVAL f.masa_berlaku_tahun YEAR) < CURDATE())";

        $expiredCount = (int) (clone $izinBase)->whereRaw($expiredSql)->count();
        $izinAktif = (int) (clone $izinBase)
            ->whereRaw("LOWER(COALESCE(f.status_izin, '')) LIKE '%aktif%'")
            ->whereRaw("NOT ($expiredSql)")
            ->count();
        $belumLengkap = (int) (clone $izinBase)->whereRaw("LOWER(COALESCE(f.status_izin, '')) LIKE '%belum%'")->count();
        $kepatuhan = $totalIzin > 0 ? round($izinAktif / $totalIzin * 100, 1) : 0.0;

        $expiredAllTime = (int) (clone $izinAllBase)->whereRaw($expiredSql)->count();

        // Status izin per bidang usaha
        $paletBidang = ['#1E3A5F', '#2E8B8B', '#E8B93B', '#8B5CF6', '#14B8A6', '#c0503b'];
        $statusBidang = (clone $izinBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->select(
                'p.bidang_usaha as bidang',
                DB::raw('COUNT(DISTINCT f.perusahaan_key) as perusahaan'),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(f.status_izin, '')) LIKE '%aktif%' AND NOT ($expiredSql) THEN 1 ELSE 0 END) as aktif"),
                DB::raw("SUM(CASE WHEN ($expiredSql) THEN 1 ELSE 0 END) as expired")
            )
            ->groupBy('p.bidang_usaha')
            ->orderByDesc('perusahaan')
            ->limit(6)
            ->get()
            ->map(fn ($r, $i) => [
                'bidang' => $r->bidang ?: 'Tidak Diketahui',
                'perusahaan' => (int) $r->perusahaan,
                'aktif' => (int) $r->aktif,
                'expired' => (int) $r->expired,
                'warna' => $paletBidang[$i % count($paletBidang)],
            ])->values()->all();

        // Komposisi jenis dokumen
        $palet = ['#1E3A5F', '#2E8B8B', '#E8B93B', '#C4CBD6', '#8B5CF6', '#14B8A6'];
        $dokumen = (clone $izinBase)
            ->select('f.jenis_dokumen as label', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('f.jenis_dokumen')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r, $i) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => (int) $r->jumlah,
                'warna' => $palet[$i % count($palet)],
            ])->values()->all();

        // Detail per jenis dokumen lingkungan (untuk drill-down modal donut).
        $detailDokumen = (clone $izinBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'p.id_desa')
            ->whereNotNull('f.jenis_dokumen')
            ->select(
                'f.jenis_dokumen',
                'p.nama_perusahaan',
                'p.bidang_usaha',
                'f.nomor_izin',
                'f.tanggal_terbit',
                DB::raw("CASE WHEN ($expiredSql) THEN 'Kedaluwarsa' ELSE 'Aktif' END as status_aktif")
            )
            ->orderByDesc('f.tanggal_terbit')
            ->get()
            ->groupBy('jenis_dokumen')
            ->map(fn ($rows) => $rows->map(fn ($r) => [
                'perusahaan' => $r->nama_perusahaan ?: '-',
                'bidang' => $r->bidang_usaha ?: '-',
                'nomor' => $r->nomor_izin ?: '-',
                'tanggal_terbit' => $r->tanggal_terbit ?: '-',
                'status' => $r->status_aktif ?: '-',
            ])->values()->all())
            ->all();

        // Tren penerbitan — tahunan
        $trenRows = (clone $izinAllBase)
            ->select('dw.tahun', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('dw.tahun')->orderBy('dw.tahun')->get();
        $tren = [
            'tahun' => $trenRows->pluck('tahun')->map(fn ($t) => (int) $t)->all(),
            'jumlah' => $trenRows->map(fn ($r) => (int) $r->jumlah)->all(),
        ];

        // Tren bulanan — 12 bulan untuk tahun terpilih (nilai 0 untuk bulan kosong)
        $bulanLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $trenBulananRows = (clone $izinBase)
            ->select('dw.bulan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('dw.bulan')->orderBy('dw.bulan')->get()
            ->keyBy('bulan');
        $trenBulanan = [
            'bulan' => $bulanLabels,
            'jumlah' => array_map(fn ($b) => (int) ($trenBulananRows[$b]->jumlah ?? 0), range(1, 12)),
        ];

        // Daftar izin expired / perlu audit (all-time)
        $expiredList = (clone $izinAllBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->whereRaw($expiredSql)
            ->orderByDesc('f.tanggal_terbit')
            ->limit(8)
            ->get([
                'f.id_izin', 'p.nama_perusahaan', 'p.bidang_usaha', 'f.jenis_dokumen', 'f.status_izin',
            ])
            ->map(fn ($r) => [
                'id_izin' => $r->id_izin ?: '-',
                'perusahaan' => $r->nama_perusahaan ?: '-',
                'bidang' => $r->bidang_usaha ?: '-',
                'dokumen' => $r->jenis_dokumen ?: '-',
                'status' => 'Kadaluarsa',
            ])->all();

        // Komposisi status izin (donut) â€” tahun aktif.
        $statusIzin = [
            ['label' => 'Aktif', 'jumlah' => $izinAktif, 'warna' => '#0e7c6b'],
            ['label' => 'Kadaluarsa', 'jumlah' => $expiredCount, 'warna' => '#c0503b'],
        ];
        $lainnya = max(0, $totalIzin - $izinAktif - $expiredCount - $belumLengkap);
        if ($belumLengkap > 0) {
            $statusIzin[] = ['label' => 'Belum Lengkap', 'jumlah' => $belumLengkap, 'warna' => '#f0a54a'];
        }
        if ($lainnya > 0) {
            $statusIzin[] = ['label' => 'Lainnya', 'jumlah' => $lainnya, 'warna' => '#94a3b8'];
        }

        // Daftar perusahaan + riwayat izin (untuk tabel & modal profil).
        $todayDate = new \DateTimeImmutable(date('Y-m-d'));

        $izinRows = (clone $izinAllBase)
            ->select(
                'f.perusahaan_key', 'f.id_izin', 'f.nomor_izin', 'f.jenis_dokumen',
                'f.tanggal_terbit', 'f.masa_berlaku_tahun', 'f.status_izin', 'dw.tahun'
            )
            ->orderByDesc('f.tanggal_terbit')
            ->get();

        $izinByPerusahaan = $izinRows->groupBy('perusahaan_key');

        $perusahaanRows = (clone $perusahaanScope)
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'p.id_desa')
            ->select(
                'p.perusahaan_key', 'p.id_perusahaan', 'p.nama_perusahaan', 'p.bidang_usaha',
                'p.alamat_lengkap', 'p.kontak_perusahaan', 'w.nama_kabupaten_kota', 'w.nama_kecamatan'
            )
            ->orderBy('p.nama_perusahaan')
            ->get();

        $detailPerusahaan = [];
        $perusahaanList = [];

        foreach ($perusahaanRows as $p) {
            $rows = $izinByPerusahaan->get($p->perusahaan_key, collect());
            $aktif = 0;
            $expired = 0;
            $tahunIni = 0;
            $izinDetail = [];

            foreach ($rows as $r) {
                $s = strtolower((string) $r->status_izin);
                $isExpired = str_contains($s, 'kadaluarsa') || str_contains($s, 'expired');

                if (! $isExpired && $r->tanggal_terbit && $r->masa_berlaku_tahun) {
                    $end = (new \DateTimeImmutable($r->tanggal_terbit))
                        ->modify('+'.(int) $r->masa_berlaku_tahun.' years');
                    $isExpired = $end < $todayDate;
                }

                $isAktif = ! $isExpired && str_contains($s, 'aktif');
                if ($isExpired) {
                    $expired++;
                } elseif ($isAktif) {
                    $aktif++;
                }
                if ((int) $r->tahun === (int) $tahun) {
                    $tahunIni++;
                }

                $izinDetail[] = [
                    'id_izin' => $r->id_izin ?: '-',
                    'nomor_izin' => $r->nomor_izin ?: '-',
                    'jenis_dokumen' => $r->jenis_dokumen ?: '-',
                    'tanggal_terbit' => $r->tanggal_terbit,
                    'masa_berlaku_tahun' => $r->masa_berlaku_tahun !== null ? (int) $r->masa_berlaku_tahun : null,
                    'status_izin' => $r->status_izin ?: '-',
                    'expired' => $isExpired,
                ];
            }

            $key = (string) $p->id_perusahaan;

            $detailPerusahaan[$key] = [
                'id_perusahaan' => $p->id_perusahaan ?: '-',
                'nama' => $p->nama_perusahaan ?: '-',
                'bidang' => $p->bidang_usaha ?: '-',
                'alamat' => $p->alamat_lengkap ?: '-',
                'kontak' => $p->kontak_perusahaan ?: '-',
                'kabupaten' => $p->nama_kabupaten_kota ?: '-',
                'kecamatan' => $p->nama_kecamatan ?: '-',
                'izin' => $izinDetail,
                'total_izin' => count($izinDetail),
                'aktif' => $aktif,
                'expired' => $expired,
                'tahun_ini' => $tahunIni,
            ];

            $perusahaanList[] = [
                'key' => $key,
                'id_perusahaan' => $p->id_perusahaan ?: '-',
                'nama' => $p->nama_perusahaan ?: '-',
                'bidang' => $p->bidang_usaha ?: '-',
                'kabupaten' => $p->nama_kabupaten_kota ?: '-',
                'total_izin' => count($izinDetail),
                'aktif' => $aktif,
                'expired' => $expired,
                'tahun_ini' => $tahunIni,
            ];
        }

        $perusahaanList = collect($perusahaanList)
            ->sortBy('nama')
            ->sortByDesc('expired')
            ->sortByDesc('tahun_ini')
            ->values()
            ->all();

        // Rekap seluruh wilayah (tanpa limit) untuk tabel bawah.
        $rekapRows = (clone $izinBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->join('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'p.id_desa')
            ->select(
                'w.nama_kabupaten_kota as wilayah',
                DB::raw('COUNT(DISTINCT f.perusahaan_key) as jumlah_perusahaan'),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(f.status_izin, '')) LIKE '%aktif%' AND NOT ($expiredSql) THEN 1 ELSE 0 END) as izin_aktif"),
                DB::raw("SUM(CASE WHEN ($expiredSql) THEN 1 ELSE 0 END) as izin_kadaluarsa")
            )
            ->groupBy('w.nama_kabupaten_kota')
            ->get();

        $rekapWilayah = $rekapRows
            ->map(fn ($r) => [
                'wilayah' => $r->wilayah,
                'jumlah_perusahaan' => (int) $r->jumlah_perusahaan,
                'izin_aktif' => (int) $r->izin_aktif,
                'izin_kadaluarsa' => (int) $r->izin_kadaluarsa,
            ])
            ->sortBy('wilayah')
            ->sortByDesc('jumlah_perusahaan')
            ->values()
            ->all();

        // Data choropleth: jumlah perusahaan + status izin per kabupaten.
        $petaPerusahaan = $rekapRows->mapWithKeys(fn ($r) => [
            $r->wilayah => [
                'perusahaan' => (int) $r->jumlah_perusahaan,
                'aktif' => (int) $r->izin_aktif,
                'expired' => (int) $r->izin_kadaluarsa,
            ],
        ])->all();

        // Data point markers: per-company items per kabupaten untuk peta titik.
        // Join izinBase (tahun aktif) -> perusahaan -> wilayah, group by kabupaten.
        $petaPerusahaanItems = (clone $izinBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->join('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 'p.id_desa')
            ->whereNotNull('w.nama_kabupaten_kota')
            ->select(
                'w.nama_kabupaten_kota as wilayah',
                'p.id_perusahaan',
                'p.nama_perusahaan',
                'p.bidang_usaha',
                'f.status_izin',
                'f.tanggal_terbit',
                'f.masa_berlaku_tahun'
            )
            ->orderBy('w.nama_kabupaten_kota')
            ->orderBy('p.nama_perusahaan')
            ->get();

        $todayDate = new \DateTimeImmutable(date('Y-m-d'));

        $petaPerusahaanDetail = $petaPerusahaanItems
            ->groupBy('wilayah')
            ->map(function ($rows) use ($todayDate) {
                return $rows->map(function ($r) use ($todayDate) {
                    $s = strtolower((string) $r->status_izin);
                    $isExpired = str_contains($s, 'kadaluarsa') || str_contains($s, 'expired');

                    if (! $isExpired && $r->tanggal_terbit && $r->masa_berlaku_tahun) {
                        $end = (new \DateTimeImmutable($r->tanggal_terbit))
                            ->modify('+'.(int) $r->masa_berlaku_tahun.' years');
                        $isExpired = $end < $todayDate;
                    }

                    return [
                        'id_perusahaan' => $r->id_perusahaan ?: '-',
                        'nama' => $r->nama_perusahaan ?: '-',
                        'bidang' => $r->bidang_usaha ?: '-',
                        'kabupaten' => '-', // filled by group key
                        'status' => $isExpired ? 'Kadaluarsa' : 'Aktif',
                        'expired' => $isExpired,
                    ];
                })->values()->all();
            })->all();

        // Merge items into petaPerusahaan
        foreach ($petaPerusahaanDetail as $wilayah => $items) {
            if (isset($petaPerusahaan[$wilayah])) {
                $petaPerusahaan[$wilayah]['items'] = $items;
            } else {
                $petaPerusahaan[$wilayah] = [
                    'perusahaan' => count($items),
                    'aktif' => count(array_filter($items, fn ($c) => ! $c['expired'])),
                    'expired' => count(array_filter($items, fn ($c) => $c['expired'])),
                    'items' => $items,
                ];
            }
        }

        return view('Sda-Lingkungan.izin-perusahaan', compact(
            'tahunList', 'tahun', 'wilayahList', 'wilayahAktif', 'kategoriList', 'kategori',
            'totalPerusahaan', 'sektorCount', 'izinAktif', 'expiredCount',
            'expiredAllTime', 'belumLengkap', 'kepatuhan', 'statusBidang', 'dokumen', 'tren',
            'trenBulanan', 'expiredList', 'rekapWilayah', 'statusIzin', 'petaPerusahaan',
            'perusahaanList', 'detailPerusahaan', 'jenisUsahaList', 'detailDokumen'
        ));
    }

    // =====================================================================
    // 4. TUTUPAN LAHAN & RTH
    // =====================================================================
    public function tutupanLahanRth(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);

        $wilayahList = $this->wilayahList($db);
        $wilayahAktif = $this->wilayahAktif($request, $wilayahList);
        $wilayahFilter = $wilayahAktif === 'Semua' ? null : $wilayahAktif;

        // Kategori = jenis tutupan lahan pada fakta tutupan.
        $kategoriList = $db->table('dwh.fact_sda_tutupan_lahan')
            ->select('jenis_tutupan')->distinct()->pluck('jenis_tutupan')
            ->map(fn ($v) => trim((string) $v))->filter()->unique()->sort()->values()->all();
        $kategori = $this->kategoriAktif($request, $kategoriList);

        $base = $db->table('dwh.fact_sda_tutupan_lahan as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->when($kategori !== 'Semua', fn ($q) => $q->where('f.jenis_tutupan', $kategori))
            ->when($wilayahFilter, fn ($q) => $q->whereIn('f.wilayah_key', function ($sub) use ($wilayahFilter) {
                $sub->select('wilayah_key')->from('dwh.dim_sda_wilayah')
                    ->where('nama_kabupaten_kota', $wilayahFilter);
            }));

        $totalLuas = (float) (clone $base)->sum('f.luas_hektar');
        $rthLuas = (float) (clone $base)->whereRaw("LOWER(COALESCE(f.jenis_tutupan, '')) LIKE '%rth%'")->sum('f.luas_hektar');
        $rasioRth = $totalLuas > 0 ? round($rthLuas / $totalLuas * 100, 1) : 0.0;
        $poligonCount = (int) (clone $base)->distinct()->count('f.id_polygon');

        // Per kabupaten: Hutan & Kebun vs RTH Kota
        $perKabRows = (clone $base)
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->whereNotNull('w.nama_kabupaten_kota')
            ->select(
                'w.nama_kabupaten_kota as nama',
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(f.jenis_tutupan, '')) LIKE '%rth%' THEN f.luas_hektar ELSE 0 END) as rth"),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(f.jenis_tutupan, '')) NOT LIKE '%rth%' THEN f.luas_hektar ELSE 0 END) as hutan")
            )
            ->groupBy('w.nama_kabupaten_kota')
            ->get();

        // Rasio RTH per kabupaten untuk status evaluasi
        $rasioPerKab = $perKabRows->mapWithKeys(function ($r) {
            $total = (float) $r->rth + (float) $r->hutan;

            return [$r->nama => $total > 0 ? ((float) $r->rth / $total * 100) : 0];
        });

        $perKabupaten = $perKabRows
            ->map(fn ($r) => [
                'nama' => $r->nama,
                'hutan' => round((float) $r->hutan, 2),
                'rth' => round((float) $r->rth, 2),
            ])
            ->sortByDesc('hutan')
            ->values()
            ->take(8)
            ->all();

        // Rekap seluruh wilayah (tanpa limit) untuk tabel bawah.
        $rekapWilayah = $perKabRows
            ->map(function ($r) {
                $total = (float) $r->rth + (float) $r->hutan;

                return [
                    'wilayah' => $r->nama,
                    'luas_tutupan_ha' => round($total, 2),
                    'luas_rth_ha' => round((float) $r->rth, 2),
                    'rasio_rth_persen' => $total > 0 ? round((float) $r->rth / $total * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('luas_tutupan_ha')
            ->values()
            ->all();

        // ---- Integrasi lintas modul: luas lahan pertanian (Ekonomi Pangan) ----
        // Pangan memakai dim_waktu generik + dim_pangan_wilayah, bukan dim_sda_*.
        // Data pangan hanya dipakai untuk kolom Sawah/Perkebunan di tabel rekapitulasi.
        $panganBase = $db->table('dwh.fact_pangan_luas_lahan as f')
            ->join('dwh.dim_waktu as w', 'w.waktu_key', '=', 'f.waktu_key')
            ->where('w.tahun', $tahun)
            ->when($wilayahFilter, fn ($q) => $q->whereIn('f.wilayah_key', function ($sub) use ($wilayahFilter) {
                $sub->select('wilayah_key')->from('dwh.dim_pangan_wilayah')
                    ->where('nama_kabupaten_kota', $wilayahFilter);
            }));

        // Per kabupaten breakdown: Sawah and Kebun
        $panganPerKabDetail = (clone $panganBase)
            ->join('dwh.dim_pangan_wilayah as wi', 'wi.wilayah_key', '=', 'f.wilayah_key')
            ->join('dwh.dim_pangan_jenis_lahan as j', 'j.jenis_lahan_key', '=', 'f.jenis_lahan_key')
            ->whereNotNull('wi.nama_kabupaten_kota')
            ->select(
                'wi.nama_kabupaten_kota as nama',
                'j.nama_jenis_lahan as jenis',
                DB::raw('SUM(f.luas_ha) as luas')
            )
            ->groupBy('wi.nama_kabupaten_kota', 'j.nama_jenis_lahan')
            ->get()
            ->groupBy('nama')
            ->map(function ($rows) {
                $result = ['sawah' => 0.0, 'kebun' => 0.0];
                foreach ($rows as $r) {
                    $jenis = strtolower($r->jenis ?? '');
                    if ($jenis === 'sawah') {
                        $result['sawah'] = (float) $r->luas;
                    } elseif (str_contains($jenis, 'kebun') || str_contains($jenis, 'perkebunan')) {
                        $result['kebun'] = (float) $r->luas;
                    }
                }

                return $result;
            });

        $panganPerKab = (clone $panganBase)
            ->join('dwh.dim_pangan_wilayah as wi', 'wi.wilayah_key', '=', 'f.wilayah_key')
            ->whereNotNull('wi.nama_kabupaten_kota')
            ->select('wi.nama_kabupaten_kota as nama', DB::raw('SUM(f.luas_ha) as luas'))
            ->groupBy('wi.nama_kabupaten_kota')
            ->get()
            ->keyBy('nama');

        // Gabungan SDA + Pangan per kabupaten/kota.
        $sdaByKab = $perKabRows->mapWithKeys(fn ($r) => [
            $r->nama => [
                'hutan' => (float) $r->hutan,
                'rth' => (float) $r->rth,
                'total' => (float) $r->hutan + (float) $r->rth,
            ],
        ]);

        $allNames = collect($sdaByKab->keys())
            ->merge($panganPerKab->keys())
            ->unique()
            ->values();

        $rekapGabungan = $allNames
            ->map(function ($nama) use ($sdaByKab, $panganPerKab, $panganPerKabDetail) {
                $sda = $sdaByKab[$nama] ?? ['hutan' => 0.0, 'rth' => 0.0, 'total' => 0.0];
                $pangan = (float) ($panganPerKab[$nama]->luas ?? 0);
                $totalSda = (float) $sda['total'];
                $detail = $panganPerKabDetail[$nama] ?? ['sawah' => 0.0, 'kebun' => 0.0];

                return [
                    'wilayah' => $nama,
                    'sda_tutupan_ha' => round($totalSda, 2),
                    'sda_rth_ha' => round((float) $sda['rth'], 2),
                    'rasio_rth_persen' => $totalSda > 0 ? round((float) $sda['rth'] / $totalSda * 100, 1) : 0.0,
                    'pangan_ha' => round($pangan, 2),
                    'pangan_sawah_ha' => round($detail['sawah'], 2),
                    'pangan_kebun_ha' => round($detail['kebun'], 2),
                    'total_ha' => round($totalSda + $pangan, 2),
                ];
            })
            ->sortByDesc('total_ha')
            ->values()
            ->all();

        // Proporsi jenis tutupan
        $palet = ['#0E6B63', '#5F8CA3', '#E8B93B', '#B9C2CC', '#8B5CF6', '#14B8A6'];
        $proporsi = (clone $base)
            ->select('f.jenis_tutupan as label', DB::raw('SUM(f.luas_hektar) as jumlah'))
            ->groupBy('f.jenis_tutupan')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r, $i) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => round((float) $r->jumlah, 2),
                'warna' => $palet[$i % count($palet)],
            ])->values()->all();

        // Detail poligon per jenis tutupan (untuk drill-down modal donut).
        $detailProporsi = (clone $base)
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->whereNotNull('f.jenis_tutupan')
            ->select(
                'f.jenis_tutupan',
                'f.id_polygon',
                'w.nama_kabupaten_kota as wilayah',
                'f.luas_hektar',
                'f.sumber_citra',
                'f.tanggal_citra'
            )
            ->orderByDesc('f.luas_hektar')
            ->get()
            ->groupBy('jenis_tutupan')
            ->map(fn ($rows) => $rows->map(fn ($r) => [
                'id_poligon' => $r->id_polygon ?: '-',
                'wilayah' => $r->wilayah ?: '-',
                'luas' => $r->luas_hektar !== null ? round((float) $r->luas_hektar, 2) : null,
                'sumber' => $r->sumber_citra ?: '-',
                'status_validasi' => $r->sumber_citra ? 'Tervalidasi' : 'Perlu Validasi',
            ])->values()->all())
            ->all();

        // Sumber citra satelit
        $sumber = (clone $base)
            ->select('f.sumber_citra as label', DB::raw('COUNT(DISTINCT f.id_polygon) as jumlah'))
            ->groupBy('f.sumber_citra')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->label ?: 'Tidak Diketahui',
                'jumlah' => (int) $r->jumlah,
            ])->values()->all();

        // Daftar poligon RTH untuk evaluasi target
        $evaluasi = (clone $base)
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->whereRaw("LOWER(COALESCE(f.jenis_tutupan, '')) LIKE '%rth%'")
            ->whereNotNull('w.nama_kabupaten_kota')
            ->select('f.id_polygon', 'w.nama_kabupaten_kota as wilayah', 'f.jenis_tutupan as jenis', 'f.luas_hektar as luas')
            ->orderByDesc('f.luas_hektar')
            ->limit(8)
            ->get()
            ->map(function ($r) use ($rasioPerKab) {
                $rasio = (float) ($rasioPerKab[$r->wilayah] ?? 0);

                return [
                    'id_poligon' => $r->id_polygon ?: '-',
                    'wilayah' => $r->wilayah,
                    'jenis' => $r->jenis ?: '-',
                    'luas' => round((float) $r->luas, 2),
                    'rasio' => round($rasio, 1),
                    'status' => $rasio >= 30 ? 'Optimal' : 'Defisit RTH',
                ];
            })->all();

        $kabupatenCount = (int) (clone $base)
            ->join('dwh.dim_sda_wilayah as wc', 'wc.wilayah_key', '=', 'f.wilayah_key')
            ->distinct()
            ->count('wc.nama_kabupaten_kota');

        return view('Sda-Lingkungan.tutupan-lahan-rth', compact(
            'tahunList', 'tahun', 'wilayahList', 'wilayahAktif', 'kategoriList', 'kategori',
            'totalLuas', 'rthLuas', 'rasioRth', 'poligonCount',
            'perKabupaten', 'proporsi', 'sumber', 'evaluasi', 'kabupatenCount', 'rekapWilayah',
            'rekapGabungan', 'detailProporsi'
        ));
    }
}

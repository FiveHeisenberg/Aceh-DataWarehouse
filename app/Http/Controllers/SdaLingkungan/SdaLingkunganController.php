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
 * dan "Indeks Kualitas Udara (IKU)" di halaman ini adalah SKOR TURUNAN 0–100 yang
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

    /** Skor turunan kualitas air dari status mutu (0–100). */
    private function waterScoreSql(): string
    {
        return "AVG(CASE
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%memenuhi%' THEN 90
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%ringan%' THEN 70
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%sedang%' THEN 50
            WHEN LOWER(COALESCE(f.status_mutu, '')) LIKE '%berat%' THEN 30
            ELSE 50 END)";
    }

    /** Skor turunan kualitas udara dari kategori ISPU (0–100). */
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

    /** Skor turunan kualitas air untuk satu baris status mutu (0–100). */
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

    /** Skor turunan kualitas udara untuk satu baris kategori ISPU (0–100). */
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

    // =====================================================================
    // 1. KUALITAS AIR & UDARA
    // =====================================================================
    public function kualitasAirUdara(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);

        $wilayah = $db->table('dwh.dim_sda_wilayah')
            ->select('wilayah_key', 'nama_kabupaten_kota')
            ->distinct();

        $waterScore = $this->waterScoreSql();
        $airScore = $this->airScoreSql();

        // ---- Skor rata-rata tahun aktif ----
        $ika = (float) $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_air as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->selectRaw("$waterScore as nilai")
            ->value('nilai');

        $iku = (float) $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_udara as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->selectRaw("$airScore as nilai")
            ->value('nilai');

        // ---- Stasiun pantau ----
        $totalStasiun = (int) $db->table('dwh.dim_sda_stasiun_pantau')->count();
        $stasiunAir = (int) $db->table('dwh.dim_sda_stasiun_pantau')
            ->whereRaw("LOWER(COALESCE(jenis_stasiun, '')) LIKE '%air%'")->count();
        $stasiunUdara = (int) $db->table('dwh.dim_sda_stasiun_pantau')
            ->whereRaw("LOWER(COALESCE(jenis_stasiun, '')) LIKE '%udara%'")->count();

        // ---- Per kabupaten/kota ----
        $ikaRows = $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_air as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$waterScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $ikuRows = $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_udara as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun)
            ->select('w.nama_kabupaten_kota as nama', DB::raw("$airScore as nilai"))
            ->groupBy('w.nama_kabupaten_kota')
            ->get()->keyBy('nama');

        $perKabupaten = collect($ikaRows->keys())->merge($ikuRows->keys())->unique()->values()
            ->map(fn ($nama) => [
                'nama' => $nama,
                'ika' => round((float) ($ikaRows[$nama]->nilai ?? 0), 1),
                'iku' => round((float) ($ikuRows[$nama]->nilai ?? 0), 1),
            ])
            ->sortByDesc('ika')
            ->values()
            ->take(8)
            ->all();

        // ---- Tren tahunan ----
        $ikaTren = $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_air as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->select('dw.tahun', DB::raw("$waterScore as nilai"))
            ->groupBy('dw.tahun')->get()->keyBy('tahun');

        $ikuTren = $db->query()->fromSub($wilayah, 'w')
            ->join('dwh.fact_sda_kualitas_udara as f', 'f.wilayah_key', '=', 'w.wilayah_key')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->select('dw.tahun', DB::raw("$airScore as nilai"))
            ->groupBy('dw.tahun')->get()->keyBy('tahun');

        $trenYears = collect($ikaTren->keys())->merge($ikuTren->keys())->unique()->sort()->values();
        $tren = [
            'tahun' => $trenYears->all(),
            'ika' => $trenYears->map(fn ($t) => round((float) ($ikaTren[$t]->nilai ?? 0), 1))->all(),
            'iku' => $trenYears->map(fn ($t) => round((float) ($ikuTren[$t]->nilai ?? 0), 1))->all(),
        ];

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
            ->join('dwh.fact_sda_kualitas_air as f', 'f.wilayah_key', '=', 'w.wilayah_key')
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

        // ---- Peta stasiun ----
        $stasiunRows = $db->table('dwh.dim_sda_stasiun_pantau as s')
            ->leftJoin('dwh.dim_sda_wilayah as w', 'w.id_desa', '=', 's.id_desa')
            ->select('s.stasiun_key', 's.id_stasiun', 's.nama_stasiun', 's.jenis_stasiun', 's.koordinat_gps', 's.status_aktif', 'w.nama_kabupaten_kota')
            ->get();

        $stasiunKeys = $stasiunRows->pluck('stasiun_key')->filter()->unique()->values()->all();

        // Pengukuran terakhir per stasiun (dipakai di popup peta).
        $latestAir = collect();
        $latestUdara = collect();

        if ($stasiunKeys) {
            $latestAir = $db->table('dwh.fact_sda_kualitas_air as f')
                ->join('dwh.dim_sda_waktu as w', 'f.waktu_key', '=', 'w.waktu_key')
                ->whereIn('f.stasiun_key', $stasiunKeys)
                ->orderByDesc('w.tanggal')
                ->orderByDesc('f.waktu_key')
                ->get(['f.stasiun_key', 'f.status_mutu', 'w.tanggal'])
                ->unique('stasiun_key')
                ->keyBy('stasiun_key');

            $latestUdara = $db->table('dwh.fact_sda_kualitas_udara as f')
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
            'tahunList', 'tahun', 'ika', 'iku', 'totalStasiun', 'stasiunAir', 'stasiunUdara',
            'perKabupaten', 'tren', 'statusMutu', 'stasiun', 'kabupatenCount', 'kabupatenTotal'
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

        $base = $db->table('dwh.fact_sda_timbulan_sampah as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun);

        $totalTimbulan = (float) (clone $base)->sum('f.volume_masuk_ton');

        // Fasilitas & kapasitas
        $aktifQuery = $db->table('dwh.dim_sda_fasilitas_sampah')
            ->whereRaw("LOWER(COALESCE(status_operasional, '')) LIKE '%aktif%'")
            ->whereRaw("LOWER(COALESCE(status_operasional, '')) NOT LIKE '%non%'");
        $fasilitasAktif = (int) (clone $aktifQuery)->count();
        $kapasitasAktif = (float) (clone $aktifQuery)->sum('kapasitas_maksimal_ton');
        $fasilitasTotal = (int) $db->table('dwh.dim_sda_fasilitas_sampah')->count();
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

        // Tren tahunan
        $trenRows = $db->table('dwh.fact_sda_timbulan_sampah as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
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

        $kabupatenCount = (int) $db->table('dwh.dim_sda_wilayah')->distinct()->count('nama_kabupaten_kota');

        return view('Sda-Lingkungan.timbulan-sampah', compact(
            'tahunList', 'tahun', 'totalTimbulan', 'kapasitasAktif', 'fasilitasAktif', 'fasilitasNon',
            'utilisasi', 'wilayahPrioritas', 'perKabupaten', 'petaVolume', 'tren', 'komposisi', 'kabupatenCount'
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

        $totalPerusahaan = (int) $db->table('dwh.dim_sda_perusahaan')->count();
        $sektorCount = (int) $db->table('dwh.dim_sda_perusahaan')->distinct()->count('bidang_usaha');

        $izinBase = $db->table('dwh.fact_sda_izin_lingkungan as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_terbit_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun);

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

        $expiredAllTime = (int) $db->table('dwh.fact_sda_izin_lingkungan as f')->whereRaw($expiredSql)->count();

        // Status izin per bidang usaha
        $statusBidang = (clone $izinBase)
            ->join('dwh.dim_sda_perusahaan as p', 'f.perusahaan_key', '=', 'p.perusahaan_key')
            ->select(
                'p.bidang_usaha as bidang',
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(f.status_izin, '')) LIKE '%aktif%' AND NOT ($expiredSql) THEN 1 ELSE 0 END) as aktif"),
                DB::raw("SUM(CASE WHEN ($expiredSql) THEN 1 ELSE 0 END) as expired")
            )
            ->groupBy('p.bidang_usaha')
            ->orderByDesc('aktif')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'bidang' => $r->bidang ?: 'Tidak Diketahui',
                'aktif' => (int) $r->aktif,
                'expired' => (int) $r->expired,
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

        // Tren penerbitan
        $trenRows = $db->table('dwh.fact_sda_izin_lingkungan as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_terbit_key', '=', 'dw.waktu_key')
            ->select('dw.tahun', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('dw.tahun')->orderBy('dw.tahun')->get();
        $tren = [
            'tahun' => $trenRows->pluck('tahun')->map(fn ($t) => (int) $t)->all(),
            'jumlah' => $trenRows->map(fn ($r) => (int) $r->jumlah)->all(),
        ];

        // Daftar izin expired / perlu audit (all-time)
        $expiredList = $db->table('dwh.fact_sda_izin_lingkungan as f')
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

        return view('Sda-Lingkungan.izin-perusahaan', compact(
            'tahunList', 'tahun', 'totalPerusahaan', 'sektorCount', 'izinAktif', 'expiredCount',
            'expiredAllTime', 'belumLengkap', 'kepatuhan', 'statusBidang', 'dokumen', 'tren', 'expiredList'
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

        $base = $db->table('dwh.fact_sda_tutupan_lahan as f')
            ->join('dwh.dim_sda_waktu as dw', 'f.waktu_key', '=', 'dw.waktu_key')
            ->where('dw.tahun', $tahun);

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
            'tahunList', 'tahun', 'totalLuas', 'rthLuas', 'rasioRth', 'poligonCount',
            'perKabupaten', 'proporsi', 'sumber', 'evaluasi', 'kabupatenCount'
        ));
    }
}

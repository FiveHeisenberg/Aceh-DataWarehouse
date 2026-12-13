<?php

namespace App\Http\Controllers\Perencanaan;

use App\Exports\PerencanaanExport;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Modul Perencanaan.
 *
 * Skema DWH: dwh.dim_perencanaan_{skpa,program,kegiatan,wilayah,waktu} dan
 * dwh.fact_perencanaan_{realisasi,evaluasi}. Tidak ada model Eloquent — semua
 * query lewat Query Builder `dwh.*`.
 *
 * Aturan agregasi (hasil gate ETL Fase 1):
 * - Baris `flag_anomali = 'Duplikat Laporan'` SENGAJA disimpan agar muncul di
 *   Log Anomali, tetapi WAJIB dikecualikan dari semua SUM/AVG (total realisasi
 *   all-time 88,27 M vs 85,03 M bila duplikat ikut terhitung).
 * - Anti fan-out: dim_perencanaan_wilayah 1 baris per desa; fakta di-join lewat
 *   `wilayah_key` (1:1) lalu GROUP BY kabupaten/kota.
 * - PDO mengembalikan SUM/AVG/COUNT sebagai string → selalu cast (int)/(float).
 */
class PerencanaanController extends Controller
{
    /** Filter duplikat yang dipakai semua agregasi. */
    private const TANPA_DUPLIKAT = "COALESCE(f.flag_anomali, '') <> 'Duplikat Laporan'";

    private const URUTAN_PREDIKAT = ['Sangat Tinggi', 'Tinggi', 'Sedang', 'Rendah', 'Sangat Rendah'];

    private const WARNA_PREDIKAT = [
        'Sangat Tinggi' => '#0D7A5F',
        'Tinggi' => '#2A9D8F',
        'Sedang' => '#F59E0B',
        'Rendah' => '#E06D53',
        'Sangat Rendah' => '#C53030',
    ];

    // =====================================================================
    // Helper filter & format
    // =====================================================================
    private function tahunList($db): array
    {
        return $db->table('dwh.fact_perencanaan_realisasi')
            ->select('tahun')
            ->whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->values()
            ->all();
    }

    private function skpaList($db): array
    {
        return $db->table('dwh.dim_perencanaan_skpa')
            ->orderBy('skpa_key')
            ->pluck('nama_skpa')
            ->all();
    }

    private function tahunAktif(Request $request, array $tahunList): int
    {
        $tahun = (int) $request->query('tahun', $tahunList[0] ?? date('Y'));

        return in_array($tahun, $tahunList, true) ? $tahun : (int) ($tahunList[0] ?? date('Y'));
    }

    private function skpaAktif(Request $request, array $skpaList): ?string
    {
        $skpa = $request->query('skpa');

        return is_string($skpa) && in_array($skpa, $skpaList, true) ? $skpa : null;
    }

    /** Basis fakta realisasi (filter tahun, SKPA opsional, tanpa duplikat). */
    private function realisasiBase($db, int $tahun, ?string $skpa): Builder
    {
        $query = $db->table('dwh.fact_perencanaan_realisasi as f')
            ->join('dwh.dim_perencanaan_kegiatan as k', 'k.kegiatan_key', '=', 'f.kegiatan_key')
            ->join('dwh.dim_perencanaan_program as p', 'p.program_key', '=', 'k.program_key')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'p.skpa_key')
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->where('f.tahun', $tahun)
            ->whereRaw(self::TANPA_DUPLIKAT);

        if ($skpa) {
            $query->where('s.nama_skpa', $skpa);
        }

        return $query;
    }

    /** Basis fakta evaluasi (filter tahun lewat dimensi waktu, SKPA opsional). */
    private function evaluasiBase($db, int $tahun, ?string $skpa): Builder
    {
        $query = $db->table('dwh.fact_perencanaan_evaluasi as e')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'e.skpa_key')
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'e.wilayah_key')
            ->leftJoin('dwh.dim_perencanaan_waktu as wt', 'wt.waktu_key', '=', 'e.waktu_key')
            ->where('wt.tahun', $tahun);

        if ($skpa) {
            $query->where('s.nama_skpa', $skpa);
        }

        return $query;
    }

    /** Basis pagu program (filter tahun & SKPA). */
    private function programBase($db, int $tahun, ?string $skpa): Builder
    {
        $query = $db->table('dwh.dim_perencanaan_program as p')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'p.skpa_key')
            ->where('p.tahun_anggaran', $tahun);

        if ($skpa) {
            $query->where('s.nama_skpa', $skpa);
        }

        return $query;
    }

    /** Rp ringkas dengan satuan Indonesia: M = Miliar, Jt = Juta. */
    private function rupiahRingkas(float $nilai): string
    {
        if ($nilai >= 1_000_000_000_000) {
            return 'Rp '.number_format($nilai / 1_000_000_000_000, 2, ',', '.').' T';
        }
        if ($nilai >= 1_000_000_000) {
            return 'Rp '.number_format($nilai / 1_000_000_000, 2, ',', '.').' M';
        }
        if ($nilai >= 1_000_000) {
            return 'Rp '.number_format($nilai / 1_000_000, 0, ',', '.').' Jt';
        }

        return 'Rp '.number_format($nilai, 0, ',', '.');
    }

    /** Nama program ringkas untuk panel sempit (buang kata "Program" di depan). */
    private function namaProgramPendek(?string $nama, int $max = 44): string
    {
        $teks = trim((string) $nama);
        $teks = preg_replace('/^Program\s+/i', '', $teks) ?? $teks;

        if (mb_strlen($teks) > $max) {
            $teks = rtrim(mb_substr($teks, 0, $max - 1)).'…';
        }

        return $teks;
    }

    /** Label predikat + warna badge dari skor 0–100 (skala peta). */
    private function predikatDariSkor(float $skor): array
    {
        return match (true) {
            $skor > 85 => ['label' => 'Sangat Tinggi', 'bg' => '#e6f4ef', 'color' => '#0d7a5f'],
            $skor >= 70 => ['label' => 'Tinggi', 'bg' => '#e6f4ef', 'color' => '#2f7d66'],
            $skor >= 60 => ['label' => 'Sedang', 'bg' => '#fef3c7', 'color' => '#92400e'],
            default => ['label' => 'Rendah', 'bg' => '#fdecec', 'color' => '#c0503b'],
        };
    }

    // =====================================================================
    // 1. EVALUASI PEMBANGUNAN
    // =====================================================================
    public function evaluasiPembangunan(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);
        $skpaList = $this->skpaList($db);
        $skpaFilter = $this->skpaAktif($request, $skpaList);

        $evalBase = $this->evaluasiBase($db, $tahun, $skpaFilter);
        $programBase = $this->programBase($db, $tahun, $skpaFilter);
        $realBase = $this->realisasiBase($db, $tahun, $skpaFilter);

        // ---- KPI ----
        $totalPagu = (float) (clone $programBase)->sum('p.pagu_anggaran_program');
        $avgSkor = (float) (clone $evalBase)->avg('e.skor_capaian_kinerja');
        $badge = $this->predikatDariSkor($avgSkor);

        $tindakLanjutCount = (clone $evalBase)
            ->select('e.status_tindak_lanjut', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('e.status_tindak_lanjut')
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->status_tindak_lanjut => (int) $r->jumlah]);

        $jmlEvalUlang = (int) ($tindakLanjutCount['Evaluasi Ulang'] ?? 0);
        $jmlPercepatan = (int) ($tindakLanjutCount['Perlu Percepatan'] ?? 0);
        $jmlDipertahankan = (int) ($tindakLanjutCount['Dipertahankan'] ?? 0);
        $totalEvaluasi = (int) (clone $evalBase)->count();

        $avgFisik = (float) (clone $realBase)->avg('f.realisasi_fisik_persen');
        $avgSerapan = (float) (clone $realBase)->avg('f.serapan_anggaran_persen');

        $kpi = [
            'total_pagu' => $totalPagu,
            'total_pagu_label' => $this->rupiahRingkas($totalPagu),
            'avg_skor' => round($avgSkor, 2),
            'predikat' => $badge['label'],
            'predikat_bg' => $badge['bg'],
            'predikat_color' => $badge['color'],
            'perlu_tindak' => $jmlEvalUlang + $jmlPercepatan,
            'detail_tindak' => sprintf('%d evaluasi ulang · %d perlu percepatan', $jmlEvalUlang, $jmlPercepatan),
            'avg_fisik' => round($avgFisik, 2),
            'avg_serapan' => round($avgSerapan, 2),
            'tahun' => $tahun,
        ];

        // ---- Distribusi predikat & tindak lanjut (chart) ----
        $predikatRows = (clone $evalBase)
            ->select('e.predikat_kinerja', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('e.predikat_kinerja')
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->predikat_kinerja => (int) $r->jumlah]);

        $distribusiPredikat = collect(self::URUTAN_PREDIKAT)
            ->map(fn ($label) => [
                'label' => $label,
                'jumlah' => (int) ($predikatRows[$label] ?? 0),
                'warna' => self::WARNA_PREDIKAT[$label] ?? '#64748b',
            ])
            ->filter(fn ($r) => $r['jumlah'] > 0)
            ->values()
            ->all();

        $distribusiTindakLanjut = $tindakLanjutCount
            ->map(fn ($jumlah, $label) => ['label' => (string) $label, 'jumlah' => (int) $jumlah])
            ->values()
            ->all();

        // ---- Ranking SKPA ----
        $rankingSkpa = (clone $evalBase)
            ->select('s.nama_skpa', DB::raw('ROUND(AVG(e.skor_capaian_kinerja), 2) as skor'))
            ->groupBy('s.nama_skpa')
            ->orderByDesc('skor')
            ->get()
            ->map(fn ($r) => ['nama' => (string) $r->nama_skpa, 'skor' => (float) $r->skor])
            ->values()
            ->all();

        // ---- Tabel prioritas tindak lanjut ----
        $prioritas = (clone $evalBase)
            ->whereIn('e.status_tindak_lanjut', ['Evaluasi Ulang', 'Perlu Percepatan'])
            ->select(
                'e.id_evaluasi',
                'e.periode_evaluasi',
                'e.skor_capaian_kinerja',
                'e.predikat_kinerja',
                'e.status_tindak_lanjut',
                'e.rekomendasi_kebijakan',
                's.nama_skpa',
                'w.nama_kabupaten_kota'
            )
            ->orderBy('e.skor_capaian_kinerja')
            ->get()
            ->map(fn ($r) => [
                'kode' => (string) $r->id_evaluasi,
                'periode' => (string) $r->periode_evaluasi,
                'skpa' => (string) $r->nama_skpa,
                'kabupaten' => (string) ($r->nama_kabupaten_kota ?? '-'),
                'skor' => round((float) $r->skor_capaian_kinerja, 2),
                'predikat' => (string) $r->predikat_kinerja,
                'tindak_lanjut' => (string) $r->status_tindak_lanjut,
                'rekomendasi' => trim((string) $r->rekomendasi_kebijakan),
            ])
            ->values()
            ->all();

        // ---- allEvaluasi untuk drill-down (semua evaluasi tanpa filter status) ----
        $allEvaluasi = (clone $evalBase)
            ->select(
                'e.id_evaluasi',
                'e.periode_evaluasi',
                'e.skor_capaian_kinerja',
                'e.predikat_kinerja',
                'e.status_tindak_lanjut',
                'e.rekomendasi_kebijakan',
                's.nama_skpa',
                'w.nama_kabupaten_kota'
            )
            ->orderBy('e.skor_capaian_kinerja')
            ->get()
            ->map(fn ($r) => [
                'kode' => (string) $r->id_evaluasi,
                'periode' => (string) $r->periode_evaluasi,
                'skpa' => (string) $r->nama_skpa,
                'kabupaten' => (string) ($r->nama_kabupaten_kota ?? '-'),
                'skor' => round((float) $r->skor_capaian_kinerja, 2),
                'predikat' => (string) $r->predikat_kinerja,
                'tindak_lanjut' => (string) $r->status_tindak_lanjut,
                'rekomendasi' => trim((string) $r->rekomendasi_kebijakan),
            ])
            ->values()
            ->all();

        // ---- Rekapitulasi per SKPA (tabel penutup) ----
        $evalAggSkpa = (clone $evalBase)
            ->select(
                's.nama_skpa',
                's.bidang_urusan',
                DB::raw('COUNT(*) as jumlah_evaluasi'),
                DB::raw('ROUND(AVG(e.skor_capaian_kinerja), 2) as avg_skor')
            )
            ->groupBy('s.nama_skpa', 's.bidang_urusan')
            ->get();

        $tlRows = (clone $evalBase)
            ->select('s.nama_skpa', 'e.status_tindak_lanjut', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('s.nama_skpa', 'e.status_tindak_lanjut')
            ->get();

        $tlDominan = [];
        $perhatianSkpa = [];
        foreach ($tlRows as $row) {
            $nama = (string) $row->nama_skpa;
            $status = (string) $row->status_tindak_lanjut;
            $jumlah = (int) $row->jumlah;

            if (! isset($tlDominan[$nama]) || $jumlah > $tlDominan[$nama]['jumlah']) {
                $tlDominan[$nama] = ['status' => $status, 'jumlah' => $jumlah];
            }
            if (in_array($status, ['Evaluasi Ulang', 'Perlu Percepatan'], true)) {
                $perhatianSkpa[$nama] = true;
            }
        }

        $paguSkpa = (clone $programBase)
            ->select('s.nama_skpa', DB::raw('SUM(p.pagu_anggaran_program) as total_pagu'))
            ->groupBy('s.nama_skpa')
            ->get()
            ->keyBy('nama_skpa');

        $rekapSkpa = $evalAggSkpa
            ->map(function ($r) use ($tlDominan, $perhatianSkpa, $paguSkpa) {
                $nama = (string) $r->nama_skpa;
                $avg = round((float) $r->avg_skor, 2);
                $badge = $this->predikatDariSkor($avg);

                return [
                    'nama' => $nama,
                    'bidang' => (string) ($r->bidang_urusan ?: '-'),
                    'jumlah_evaluasi' => (int) $r->jumlah_evaluasi,
                    'total_pagu' => (float) ($paguSkpa->get($nama)->total_pagu ?? 0),
                    'total_pagu_label' => $this->rupiahRingkas((float) ($paguSkpa->get($nama)->total_pagu ?? 0)),
                    'avg_skor' => $avg,
                    'predikat' => $badge['label'],
                    'predikat_bg' => $badge['bg'],
                    'predikat_color' => $badge['color'],
                    'tindak' => $tlDominan[$nama]['status'] ?? '-',
                    'perlu_perhatian' => (bool) ($perhatianSkpa[$nama] ?? false),
                ];
            })
            ->sortByDesc('avg_skor')
            ->values()
            ->all();

        // ---- Peta: skor rata-rata per kabupaten/kota (all-time agar 23 warna) ----
        $skorPerKabupaten = $db->table('dwh.fact_perencanaan_evaluasi as e')
            ->join('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'e.wilayah_key')
            ->whereNotNull('w.nama_kabupaten_kota')
            ->select('w.nama_kabupaten_kota as nama', DB::raw('ROUND(AVG(e.skor_capaian_kinerja), 1) as skor'))
            ->groupBy('w.nama_kabupaten_kota')
            ->orderBy('w.nama_kabupaten_kota')
            ->get()
            ->map(fn ($r) => [
                'nama_kabupaten_kota' => (string) $r->nama,
                'skor' => (float) $r->skor,
            ])
            ->values()
            ->all();

        // ---- Banner rekomendasi ----
        $terendah = collect($rankingSkpa)->last();
        $rekomendasiKebijakan = sprintf(
            'Skor capaian terendah ada pada %s (%.2f poin). %d evaluasi berstatus "Evaluasi Ulang" dan %d "Perlu Percepatan" perlu ditindaklanjuti sebelum pencairan triwulan berikutnya.',
            $terendah['nama'] ?? '-',
            (float) ($terendah['skor'] ?? 0),
            $jmlEvalUlang,
            $jmlPercepatan
        );
        if ($totalEvaluasi > 0) {
            $rekomendasiKebijakan .= sprintf(
                ' Dari %d evaluasi, %d berstatus "Dipertahankan".',
                $totalEvaluasi,
                $jmlDipertahankan
            );
        }

        return view('Perencanaan.evaluasi-pembangunan', compact(
            'tahunList', 'tahun', 'skpaList', 'skpaFilter',
            'kpi', 'distribusiPredikat', 'distribusiTindakLanjut',
            'rankingSkpa', 'prioritas', 'skorPerKabupaten', 'rekomendasiKebijakan',
            'allEvaluasi', 'rekapSkpa'
        ));
    }

    // =====================================================================
    // 2. PROGRAM & KEGIATAN
    // =====================================================================
    public function programKegiatan(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);
        $skpaList = $this->skpaList($db);
        $skpaFilter = $this->skpaAktif($request, $skpaList);

        $programBase = $this->programBase($db, $tahun, $skpaFilter);

        $kegiatanBase = $db->table('dwh.dim_perencanaan_kegiatan as k')
            ->join('dwh.dim_perencanaan_program as p', 'p.program_key', '=', 'k.program_key')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'p.skpa_key')
            ->where('p.tahun_anggaran', $tahun);

        if ($skpaFilter) {
            $kegiatanBase->where('s.nama_skpa', $skpaFilter);
        }

        // Catatan: dim_perencanaan_program & dim_perencanaan_kegiatan tidak punya
        // kolom flag_anomali (kolom itu hanya ada di fact_perencanaan_realisasi),
        // jadi filter TANPA_DUPLIKAT tidak bisa dipasang di sini. Kedua dim sudah
        // unik per id_program/id_kegiatan: 14 program, 26 kegiatan, Rp 64,15 M.
        $totalProgram = (int) (clone $programBase)->count();
        $totalKegiatan = (int) (clone $kegiatanBase)->count();
        $totalPagu = (float) (clone $programBase)->sum('p.pagu_anggaran_program');
        $totalPaguKegiatan = (float) (clone $kegiatanBase)->sum('k.pagu_anggaran_kegiatan');
        $skpaPelaksana = (int) (clone $programBase)->distinct()->count('s.nama_skpa');

        // Anggaran dalam risiko: pagu kegiatan berstatus Terkendala.
        $kegiatanRisiko = (clone $kegiatanBase)
            ->where('k.status_kegiatan', 'Terkendala')
            ->select('k.nama_kegiatan', 'k.pagu_anggaran_kegiatan', 's.nama_skpa')
            ->get();

        $paguRisiko = (float) $kegiatanRisiko->sum('pagu_anggaran_kegiatan');
        $jmlRisiko = (int) $kegiatanRisiko->count();
        $skpaRisiko = $kegiatanRisiko->pluck('nama_skpa')->unique()->values()->all();
        $avgPaguKegiatan = $totalKegiatan > 0 ? $totalPaguKegiatan / $totalKegiatan : 0.0;

        $kpi = [
            'total_program' => $totalProgram,
            'total_kegiatan' => $totalKegiatan,
            'total_pagu' => $totalPagu,
            'total_pagu_label' => $this->rupiahRingkas($totalPagu),
            'skpa_pelaksana' => $skpaPelaksana,
            'avg_pagu_kegiatan' => $avgPaguKegiatan,
            'avg_pagu_kegiatan_label' => $this->rupiahRingkas($avgPaguKegiatan),
            'pagu_risiko' => $paguRisiko,
            'pagu_risiko_label' => $this->rupiahRingkas($paguRisiko),
            'kegiatan_risiko' => $jmlRisiko,
            'skpa_risiko' => $skpaRisiko,
            'tahun' => $tahun,
        ];

        // ---- Alokasi pagu per bidang urusan, dipecah per sumber dana ----
        $sumberOrder = ['APBA', 'APBN', 'Non-APBA / Hibah'];
        $bidangRaw = (clone $programBase)
            ->select(
                'p.bidang_urusan',
                'p.sumber_dana',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('SUM(p.pagu_anggaran_program) as pagu')
            )
            ->groupBy('p.bidang_urusan', 'p.sumber_dana')
            ->get();

        $bidangMap = [];
        foreach ($bidangRaw as $r) {
            $label = (string) ($r->bidang_urusan ?: 'Lainnya');
            if (! isset($bidangMap[$label])) {
                $bidangMap[$label] = [
                    'label' => $label,
                    'jumlah' => 0,
                    'total' => 0.0,
                ] + array_fill_keys($sumberOrder, 0.0);
            }

            $sumber = (string) ($r->sumber_dana ?: 'Lainnya');
            $pagu = (float) $r->pagu;
            $bidangMap[$label]['jumlah'] += (int) $r->jumlah;
            $bidangMap[$label]['total'] += $pagu;
            if (in_array($sumber, $sumberOrder, true)) {
                $bidangMap[$label][$sumber] += $pagu;
            }
        }

        $alokasiBidang = collect($bidangMap)
            ->sortByDesc('total')
            ->values()
            ->map(function ($row) {
                $row['total'] = (float) $row['total'];
                $row['total_label'] = $this->rupiahRingkas($row['total']);

                return $row;
            })
            ->all();

        // ---- Komposisi sumber dana ----
        $warnaSumberDana = [
            'APBA' => '#0E7C6B',
            'APBN' => '#2563EB',
            'Non-APBA / Hibah' => '#D97706',
        ];

        $sumberDana = (clone $programBase)
            ->select('p.sumber_dana', DB::raw('COUNT(*) as jumlah'), DB::raw('SUM(p.pagu_anggaran_program) as pagu'))
            ->groupBy('p.sumber_dana')
            ->orderByDesc('pagu')
            ->get()
            ->map(function ($r) use ($warnaSumberDana, $totalPagu) {
                $pagu = (float) $r->pagu;
                $pct = $totalPagu > 0 ? round($pagu / $totalPagu * 100, 1) : 0.0;

                return [
                    'label' => (string) ($r->sumber_dana ?: 'Lainnya'),
                    'jumlah' => (int) $r->jumlah,
                    'pagu' => $pagu,
                    'pagu_label' => $this->rupiahRingkas($pagu),
                    'pct' => $pct,
                    'pct_label' => number_format($pct, 1, ',', '.').'%',
                    'warna' => $warnaSumberDana[$r->sumber_dana] ?? '#64748b',
                ];
            })
            ->values()
            ->all();

        // ---- Program dengan pagu terbesar & terkecil (panel ukuran kegiatan) ----
        $programRows = (clone $programBase)
            ->select('p.nama_program', 'p.pagu_anggaran_program')
            ->get()
            ->map(fn ($r) => [
                'nama' => (string) $r->nama_program,
                'pagu' => (float) $r->pagu_anggaran_program,
            ]);

        $programTerbesar = $programRows->sortByDesc('pagu')->first();
        $programTerkecil = $programRows->sortBy('pagu')->first();

        if ($programTerbesar) {
            $programTerbesar['nama_pendek'] = $this->namaProgramPendek($programTerbesar['nama']);
            $programTerbesar['pagu_label'] = $this->rupiahRingkas($programTerbesar['pagu']);
        }
        if ($programTerkecil) {
            $programTerkecil['nama_pendek'] = $this->namaProgramPendek($programTerkecil['nama']);
            $programTerkecil['pagu_label'] = $this->rupiahRingkas($programTerkecil['pagu']);
        }

        // ---- Status pelaksanaan per SKPA (Stacked Bar data) ----
        $statusPerSkpa = (clone $kegiatanBase)
            ->select('s.nama_skpa', 'k.status_kegiatan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('s.nama_skpa', 'k.status_kegiatan')
            ->get()
            ->groupBy('nama_skpa')
            ->map(function ($rows) {
                $result = ['skpa' => (string) $rows[0]->nama_skpa];
                $total = 0;
                foreach (['Berjalan', 'Terkendala', 'Belum Mulai'] as $st) {
                    $row = $rows->where('status_kegiatan', $st)->first();
                    $jumlah = $row ? (int) $row->jumlah : 0;
                    $result[$st] = $jumlah;
                    $total += $jumlah;
                }
                $result['total'] = $total;

                return $result;
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $statusTotals = [];
        foreach (['Berjalan', 'Terkendala', 'Belum Mulai'] as $st) {
            $statusTotals[$st] = (int) collect($statusPerSkpa)->sum($st);
        }

        // ---- Sebaran lokasi: Top 8 kabupaten/kota dengan kegiatan terbanyak ----
        $topWilayah = (clone $kegiatanBase)
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'k.wilayah_key')
            ->select(
                'w.nama_kabupaten_kota',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('SUM(k.pagu_anggaran_kegiatan) as pagu')
            )
            ->groupBy('w.nama_kabupaten_kota')
            ->orderByDesc('jumlah')
            ->orderByDesc('pagu')
            ->limit(8)
            ->get()
            ->map(function ($r) {
                $nama = (string) ($r->nama_kabupaten_kota ?: 'Tidak diketahui');
                $pagu = (float) $r->pagu;

                return [
                    'nama' => $nama,
                    'label' => str_replace(['Kabupaten ', 'Kota '], ['Kab. ', ''], $nama),
                    'kegiatan' => (int) $r->jumlah,
                    'pagu' => $pagu,
                    'pagu_label' => $this->rupiahRingkas($pagu),
                ];
            })
            ->values()
            ->all();

        $topWilayahPagu = (float) collect($topWilayah)->sum('pagu');
        $totalWilayah = (int) (clone $kegiatanBase)
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'k.wilayah_key')
            ->distinct()
            ->count('w.nama_kabupaten_kota');

        // ---- Matriks monitoring program & kegiatan (still available for export/modal) ----
        $monitoringRows = (clone $kegiatanBase)
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'k.wilayah_key')
            ->select(
                'k.id_kegiatan',
                'k.kode_kegiatan',
                'k.nama_kegiatan',
                'k.pagu_anggaran_kegiatan',
                'k.tanggal_mulai',
                'k.tanggal_selesai',
                'k.status_kegiatan',
                'p.id_program',
                'p.nama_program',
                'p.sumber_dana',
                's.nama_skpa',
                'w.nama_kabupaten_kota'
            )
            ->orderBy('s.nama_skpa')
            ->orderBy('k.id_kegiatan')
            ->get()
            ->map(fn ($r) => [
                'id_kegiatan' => (string) $r->id_kegiatan,
                'kode_kegiatan' => (string) ($r->kode_kegiatan ?? '-'),
                'nama_kegiatan' => (string) $r->nama_kegiatan,
                'id_program' => (string) $r->id_program,
                'nama_program' => (string) $r->nama_program,
                'skpa' => (string) $r->nama_skpa,
                'kabupaten' => (string) ($r->nama_kabupaten_kota ?? '-'),
                'pagu' => (float) $r->pagu_anggaran_kegiatan,
                'pagu_label' => $this->rupiahRingkas((float) $r->pagu_anggaran_kegiatan),
                'sumber_dana' => (string) ($r->sumber_dana ?? '-'),
                'status' => (string) $r->status_kegiatan,
                'tanggal_mulai' => $r->tanggal_mulai ? (string) $r->tanggal_mulai : null,
                'tanggal_selesai' => $r->tanggal_selesai ? (string) $r->tanggal_selesai : null,
            ])
            ->values()
            ->all();

        // ---- Portofolio per SKPA (tabel penutup) ----
        $aggProgram = (clone $programBase)
            ->select(
                's.nama_skpa',
                DB::raw('MAX(s.bidang_urusan) as bidang'),
                DB::raw('COUNT(*) as jumlah_program'),
                DB::raw('SUM(p.pagu_anggaran_program) as total_pagu')
            )
            ->groupBy('s.nama_skpa')
            ->get()
            ->keyBy('nama_skpa');

        $aggKegiatan = (clone $kegiatanBase)
            ->select('s.nama_skpa', DB::raw('COUNT(*) as jumlah_kegiatan'))
            ->groupBy('s.nama_skpa')
            ->get()
            ->keyBy('nama_skpa');

        $sumberPerSkpa = (clone $programBase)
            ->select(
                's.nama_skpa',
                'p.sumber_dana',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('SUM(p.pagu_anggaran_program) as pagu')
            )
            ->groupBy('s.nama_skpa', 'p.sumber_dana')
            ->get()
            ->groupBy('nama_skpa');

        $statusMap = collect($statusPerSkpa)->keyBy('skpa');

        $portfolioSkpa = $aggProgram
            ->map(function ($agg, $nama) use ($aggKegiatan, $sumberPerSkpa, $statusMap) {
                $total = (float) $agg->total_pagu;

                $dominan = $sumberPerSkpa->get($nama, collect())->sortByDesc('pagu')->first();
                $dominanLabel = $dominan ? (string) ($dominan->sumber_dana ?: 'Lainnya') : '-';
                $dominanPct = $dominan && $total > 0 ? round((float) $dominan->pagu / $total * 100, 1) : 0.0;

                $jmlKegiatan = (int) ($aggKegiatan->get($nama)->jumlah_kegiatan ?? 0);
                $status = $statusMap->get($nama, []);
                $berjalan = (int) ($status['Berjalan'] ?? 0);
                $terkendala = (int) ($status['Terkendala'] ?? 0);
                $belum = (int) ($status['Belum Mulai'] ?? 0);

                if ($jmlKegiatan > 0 && $berjalan === $jmlKegiatan) {
                    $statusLabel = '100% Berjalan';
                    $statusTone = 'green';
                } elseif ($terkendala > 0) {
                    $statusLabel = (int) round($terkendala / max(1, $jmlKegiatan) * 100).'% Terkendala';
                    $statusTone = 'coral';
                } elseif ($belum > 0) {
                    $statusLabel = (int) round($belum / max(1, $jmlKegiatan) * 100).'% Belum Mulai';
                    $statusTone = 'amber';
                } else {
                    $statusLabel = 'Belum ada kegiatan';
                    $statusTone = 'slate';
                }

                return [
                    'nama' => (string) $nama,
                    'bidang' => (string) ($agg->bidang ?: '-'),
                    'jumlah_program' => (int) $agg->jumlah_program,
                    'jumlah_kegiatan' => $jmlKegiatan,
                    'total_pagu' => $total,
                    'total_pagu_label' => $this->rupiahRingkas($total),
                    'sumber_dana' => $dominanLabel,
                    'sumber_pct' => $dominanPct,
                    'sumber_label' => $dominanLabel === '-'
                        ? '-'
                        : $dominanLabel.' ('.number_format($dominanPct, 1, ',', '.').'%)',
                    'status_label' => $statusLabel,
                    'status_tone' => $statusTone,
                    'ada_kendala' => $terkendala > 0,
                ];
            })
            ->sortByDesc('total_pagu')
            ->values()
            ->all();

        return view('Perencanaan.program-kegiatan', compact(
            'tahunList', 'tahun', 'skpaList', 'skpaFilter',
            'kpi', 'alokasiBidang', 'sumberDana', 'monitoringRows',
            'statusPerSkpa', 'statusTotals', 'topWilayah', 'topWilayahPagu', 'totalWilayah',
            'portfolioSkpa', 'programTerbesar', 'programTerkecil'
        ));
    }

    // =====================================================================
    // 3. TARGET & REALISASI
    // =====================================================================
    public function targetRealisasi(Request $request)
    {
        $db = DB::connection('mysql');
        $tahunList = $this->tahunList($db);
        $tahun = $this->tahunAktif($request, $tahunList);
        $skpaList = $this->skpaList($db);
        $skpaFilter = $this->skpaAktif($request, $skpaList);

        $realBase = $this->realisasiBase($db, $tahun, $skpaFilter);
        $programBase = $this->programBase($db, $tahun, $skpaFilter);

        // ---- KPI ----
        $totalRealisasi = (float) (clone $realBase)->sum('f.realisasi_anggaran');
        $totalPagu = (float) (clone $programBase)->sum('p.pagu_anggaran_program');
        $serapanPagu = $totalPagu > 0 ? round($totalRealisasi / $totalPagu * 100, 2) : 0.0;

        $avgFisik = (float) (clone $realBase)->avg('f.realisasi_fisik_persen');
        $avgSerapan = (float) (clone $realBase)->avg('f.serapan_anggaran_persen');
        $deltaFisik = round($avgFisik - $avgSerapan, 2);

        // Log anomali sengaja TIDAK difilter duplikat & tidak difilter tahun,
        // agar seluruh anomali hasil gate ETL tetap terlihat. Join program->skpa
        // dipasang sejak awal supaya filter SKPA bisa dipakai tanpa join ganda.
        $anomaliQuery = $db->table('dwh.fact_perencanaan_realisasi as f')
            ->join('dwh.dim_perencanaan_program as p', 'p.program_key', '=', 'f.program_key')
            ->join('dwh.dim_perencanaan_skpa as s', 's.skpa_key', '=', 'p.skpa_key')
            ->where('f.is_anomali', 1);

        if ($skpaFilter) {
            $anomaliQuery->where('s.nama_skpa', $skpaFilter);
        }

        $jmlAnomali = (int) (clone $anomaliQuery)->count();

        $jmlKendala = (int) (clone $realBase)
            ->whereNotNull('f.kendala_lapangan')
            ->where('f.kendala_lapangan', '<>', '')
            ->where('f.is_anomali', 0)
            ->count();

        $kpi = [
            'total_realisasi' => $totalRealisasi,
            'total_realisasi_label' => $this->rupiahRingkas($totalRealisasi),
            'serapan_pagu' => $serapanPagu,
            'avg_fisik' => round($avgFisik, 2),
            'avg_serapan' => round($avgSerapan, 2),
            'delta_fisik' => $deltaFisik,
            'jml_anomali' => $jmlAnomali,
            'jml_kendala' => $jmlKendala,
            'tahun' => $tahun,
        ];

        // ---- Kurva S: kumulatif fisik & anggaran per triwulan ----
        $twRows = (clone $realBase)
            ->whereIn('f.triwulan', ['TW1', 'TW2', 'TW3', 'TW4'])
            ->select(
                'f.triwulan',
                DB::raw('SUM(f.realisasi_fisik_nilai) as real_fisik'),
                DB::raw('SUM(f.target_fisik_nilai) as target_fisik'),
                DB::raw('SUM(f.realisasi_anggaran) as real_anggaran'),
                DB::raw('SUM(f.target_anggaran) as target_anggaran')
            )
            ->groupBy('f.triwulan')
            ->get()
            ->keyBy('triwulan');

        $kumulatifFisik = 0.0;
        $kumulatifTargetFisik = 0.0;
        $kumulatifAnggaran = 0.0;
        $kumulatifTargetAnggaran = 0.0;
        $kurvaS = ['label' => [], 'fisik' => [], 'anggaran' => []];

        foreach (['TW1', 'TW2', 'TW3', 'TW4'] as $tw) {
            $row = $twRows[$tw] ?? null;
            $kurvaS['label'][] = $tw;

            if (! $row) {
                $kurvaS['fisik'][] = null;
                $kurvaS['anggaran'][] = null;

                continue;
            }

            $kumulatifFisik += (float) $row->real_fisik;
            $kumulatifTargetFisik += (float) $row->target_fisik;
            $kumulatifAnggaran += (float) $row->real_anggaran;
            $kumulatifTargetAnggaran += (float) $row->target_anggaran;

            $kurvaS['fisik'][] = $kumulatifTargetFisik > 0
                ? round($kumulatifFisik / $kumulatifTargetFisik * 100, 2)
                : null;
            $kurvaS['anggaran'][] = $kumulatifTargetAnggaran > 0
                ? round($kumulatifAnggaran / $kumulatifTargetAnggaran * 100, 2)
                : null;
        }

        // ---- Capaian fisik vs serapan per SKPA ----
        $perSkpa = (clone $realBase)
            ->select(
                's.nama_skpa',
                DB::raw('ROUND(AVG(f.realisasi_fisik_persen), 2) as fisik'),
                DB::raw('ROUND(AVG(f.serapan_anggaran_persen), 2) as serapan')
            )
            ->groupBy('s.nama_skpa')
            ->orderByDesc('fisik')
            ->get()
            ->map(fn ($r) => [
                'nama' => (string) $r->nama_skpa,
                'fisik' => (float) $r->fisik,
                'serapan' => (float) $r->serapan,
            ])
            ->values()
            ->all();

        // ---- Log kendala lapangan + anomali pelaporan ----
        $logColumns = [
            'f.id_realisasi',
            'k.id_kegiatan',
            'f.triwulan',
            'f.target_fisik_nilai',
            'f.satuan_fisik',
            'f.realisasi_fisik_nilai',
            'f.realisasi_fisik_persen',
            'f.target_anggaran',
            'f.realisasi_anggaran',
            'f.serapan_anggaran_persen',
            'f.kendala_lapangan',
            'f.flag_anomali',
            'k.nama_kegiatan',
            'w.nama_kabupaten_kota',
            's.nama_skpa',
        ];

        $anomaliRows = (clone $anomaliQuery)
            ->leftJoin('dwh.dim_perencanaan_kegiatan as k', 'k.kegiatan_key', '=', 'f.kegiatan_key')
            ->leftJoin('dwh.dim_perencanaan_wilayah as w', 'w.wilayah_key', '=', 'f.wilayah_key')
            ->select($logColumns)
            ->orderBy('f.id_realisasi')
            ->get();

        $kendalaRows = (clone $realBase)
            ->whereNotNull('f.kendala_lapangan')
            ->where('f.kendala_lapangan', '<>', '')
            ->where('f.is_anomali', 0)
            ->select($logColumns)
            ->orderBy('f.id_realisasi')
            ->get();

        $logKendala = $anomaliRows
            ->map(fn ($r) => $this->logRow($r, 'anomali'))
            ->concat($kendalaRows->map(fn ($r) => $this->logRow($r, 'kendala')))
            ->sortBy('id_realisasi')
            ->values()
            ->all();

        // ---- Komposisi Anomali & Kendala (Donut data) ----
        $anomaliKendala = [];
        if ($jmlAnomali > 0 || $jmlKendala > 0) {
            $anomaliColors = [
                'Duplikat Laporan' => '#E06D53',
                'Jurnal Koreksi' => '#E06D53',
                'Over-Target' => '#2563EB',
                'Pagu Nol' => '#94a3b8',
                'Tanggal Tidak Valid' => '#7E22CE',
                'Kendala Lapangan' => '#F59E0B',
            ];
            // Anomali types
            $flagCounts = $anomaliRows->groupBy(fn ($r) => (string) $r->flag_anomali)->map->count();
            foreach ($flagCounts as $flag => $count) {
                $anomaliKendala[] = [
                    'label' => $flag,
                    'jumlah' => (int) $count,
                    'warna' => $anomaliColors[$flag] ?? '#94a3b8',
                ];
            }
            // Kendala
            if ($jmlKendala > 0) {
                $anomaliKendala[] = [
                    'label' => 'Kendala Lapangan',
                    'jumlah' => $jmlKendala,
                    'warna' => $anomaliColors['Kendala Lapangan'],
                ];
            }
        }

        // ---- Realisasi per Triwulan: Pagu vs Realisasi (Bar data) ----
        $realisasiPerTw = (clone $realBase)
            ->whereIn('f.triwulan', ['TW1', 'TW2', 'TW3', 'TW4'])
            ->select(
                'f.triwulan',
                DB::raw('SUM(f.target_anggaran) as pagu'),
                DB::raw('SUM(f.realisasi_anggaran) as realisasi')
            )
            ->groupBy('f.triwulan')
            ->orderByRaw("FIELD(f.triwulan, 'TW1', 'TW2', 'TW3', 'TW4')")
            ->get()
            ->map(function ($r) {
                return [
                    'triwulan' => (string) $r->triwulan,
                    'pagu' => (float) $r->pagu,
                    'pagu_miliar' => round((float) $r->pagu / 1_000_000_000, 2),
                    'realisasi' => (float) $r->realisasi,
                    'realisasi_miliar' => round((float) $r->realisasi / 1_000_000_000, 2),
                ];
            })
            ->values()
            ->all();

        // ---- Banner rekomendasi ----
        $flagCounts = $anomaliRows->groupBy(fn ($r) => (string) $r->flag_anomali)->map->count();
        $detailFlag = $flagCounts->map(fn ($n, $flag) => "{$n} {$flag}")->implode(', ');

        if ($jmlAnomali > 0) {
            $rekomendasiKebijakan = sprintf(
                'Terdapat %d anomali pelaporan (%s) dan %d kendala lapangan. Rekonsiliasi laporan duplikat serta verifikasi jurnal koreksi sebelum menetapkan serapan anggaran final %s.',
                $jmlAnomali,
                $detailFlag !== '' ? $detailFlag : '-',
                $jmlKendala,
                $this->rupiahRingkas($totalRealisasi)
            );
        } elseif ($jmlKendala > 0) {
            $rekomendasiKebijakan = sprintf(
                'Tidak ada anomali pelaporan pada filter ini. Terdapat %d kendala lapangan yang perlu ditindaklanjuti agar serapan anggaran %s dapat terealisasi penuh.',
                $jmlKendala,
                $this->rupiahRingkas($totalRealisasi)
            );
        } else {
            $rekomendasiKebijakan = sprintf(
                'Tidak ada anomali pelaporan maupun kendala lapangan pada filter ini. Serapan anggaran tercatat %s.',
                $this->rupiahRingkas($totalRealisasi)
            );
        }

        return view('Perencanaan.target-realisasi', compact(
            'tahunList', 'tahun', 'skpaList', 'skpaFilter',
            'kpi', 'kurvaS', 'perSkpa', 'logKendala', 'rekomendasiKebijakan',
            'anomaliKendala', 'realisasiPerTw'
        ));
    }

    /** Satu baris log kendala/anomali → array siap JSON. */
    private function logRow($row, string $jenis): array
    {
        $flag = trim((string) ($row->flag_anomali ?? ''));

        return [
            'id_realisasi' => (string) $row->id_realisasi,
            'id_kegiatan' => (string) $row->id_kegiatan,
            'kegiatan' => (string) $row->nama_kegiatan,
            'skpa' => (string) ($row->nama_skpa ?? '-'),
            'kabupaten' => (string) ($row->nama_kabupaten_kota ?? '-'),
            'triwulan' => (string) $row->triwulan,
            'target_fisik' => (float) $row->target_fisik_nilai,
            'realisasi_fisik' => (float) $row->realisasi_fisik_nilai,
            'satuan' => (string) ($row->satuan_fisik ?? ''),
            'fisik_persen' => (float) $row->realisasi_fisik_persen,
            'target_anggaran' => (float) $row->target_anggaran,
            'realisasi_anggaran' => (float) $row->realisasi_anggaran,
            'serapan_persen' => (float) $row->serapan_anggaran_persen,
            'kendala' => trim((string) ($row->kendala_lapangan ?? '')),
            'jenis' => $jenis,
            'status' => $jenis === 'anomali' ? ($flag !== '' ? $flag : 'Anomali Data') : 'Kendala Lapangan',
        ];
    }

    // =====================================================================
    // 4. EXPORT
    // =====================================================================
    public function export(Request $request)
    {
        $type = (string) $request->query('type', 'evaluasi');
        if (! in_array($type, ['evaluasi', 'program', 'target'], true)) {
            $type = 'evaluasi';
        }

        $tahunList = $this->tahunList(DB::connection('mysql'));
        $tahun = $this->tahunAktif($request, $tahunList);

        $params = [
            'tahun' => $tahun,
            'skpa' => $this->skpaAktif($request, $this->skpaList(DB::connection('mysql'))),
        ];

        return Excel::download(
            new PerencanaanExport($type, $params),
            "perencanaan-{$type}-".date('Ymd').'.xlsx'
        );
    }
}

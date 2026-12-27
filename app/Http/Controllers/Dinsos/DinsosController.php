<?php

namespace App\Http\Controllers\Dinsos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard Dinas Sosial.
 * Semua angka dibaca dari view dwh.v_dinsos_* yang dibuat oleh DAG dinsos.py
 * (task load_to_dwh_dinsos). Jalankan DAG dulu sebelum membuka halaman ini.
 */
class DinsosController extends Controller
{
    private function db()
    {
        return DB::connection('mysql');
    }

    /** Tahun yang tersedia di data penyaluran/anggaran, terbaru dulu. */
    private function daftarTahun(): Collection
    {
        return $this->db()->table('dwh.v_dinsos_anggaran_realisasi')->select('tahun')
            ->union($this->db()->table('dwh.v_dinsos_penyaluran_tahap')->select('tahun'))
            ->get()->pluck('tahun')->filter()->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
    }

    private function tahunTerpilih(Request $request, Collection $daftar): ?int
    {
        $tahun = (int) $request->query('tahun', 0);

        if ($daftar->contains($tahun)) {
            return $tahun;
        }

        // default: tahun dengan transaksi penyaluran terbanyak, supaya dashboard langsung terisi
        $terbanyak = $this->db()->table('dwh.v_dinsos_penyaluran_tahap')
            ->select('tahun', DB::raw('SUM(jumlah_transaksi) AS n'))
            ->groupBy('tahun')->orderByDesc('n')->orderByDesc('tahun')->first();

        return ($terbanyak && $terbanyak->n > 0) ? (int) $terbanyak->tahun : $daftar->first();
    }

    // ---------------------------------------------------------------
    // Query bersama
    // ---------------------------------------------------------------
    private function anggaran(?int $tahun): Collection
    {
        return $this->db()->table('dwh.v_dinsos_anggaran_realisasi')
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))->orderByDesc('pagu')->get();
    }

    /** Jumlah transaksi per status pada tahun terpilih (semua program). */
    private function statusPenyaluran(?int $tahun): array
    {
        $perStatus = $this->db()->table('dwh.fact_dinsos_penyaluran_bansos')
            ->when($tahun, fn ($q) => $q->where('periode_tahun', $tahun))
            ->select('status_penyaluran', DB::raw('COUNT(*) AS jumlah'))
            ->groupBy('status_penyaluran')->pluck('jumlah', 'status_penyaluran');

        return collect(['Disalurkan', 'Valid', 'Pending', 'Gagal'])
            ->mapWithKeys(fn ($s) => [$s => (int) ($perStatus[$s] ?? 0)])->all();
    }

    private function alasan(?int $tahun): Collection
    {
        return $this->db()->table('dwh.v_dinsos_alasan_penyaluran')
            ->select('jenis_alasan', 'nama_alasan', 'jenis_data_alasan', 'sumber_alasan',
                DB::raw('SUM(jumlah_transaksi) AS jumlah_transaksi'),
                DB::raw('SUM(nominal_tertahan) AS nominal_tertahan'))
            ->where(fn ($q) => $q->whereNull('periode_tahun')->when($tahun, fn ($q2) => $q2->orWhere('periode_tahun', $tahun)))
            ->groupBy('jenis_alasan', 'nama_alasan', 'jenis_data_alasan', 'sumber_alasan')
            ->orderByDesc('jumlah_transaksi')->get();
    }

    private function keparahan(): Collection
    {
        return $this->db()->table('dwh.v_dinsos_keparahan_rumah_kabkota')
            ->where('jumlah_rumah_tangga', '>', 0)
            ->orderByDesc('persen_berat')->orderByDesc('jumlah_berat')->get();
    }

    private function fakirMiskin(): Collection
    {
        return $this->db()->table('dwh.v_dinsos_fakir_miskin_kabkota')
            ->orderByDesc('jumlah_fakir_miskin')->get();
    }

    private function perKategoriPpks(): Collection
    {
        return $this->db()->table('dwh.v_dinsos_ppks_kabkota')
            ->select('kategori_ppks', DB::raw('SUM(jumlah_orang) AS jumlah'))
            ->groupBy('kategori_ppks')->orderByDesc('jumlah')->pluck('jumlah', 'kategori_ppks')
            ->map(fn ($v) => (int) $v);
    }

    private function psks(): Collection
    {
        return $this->db()->table('dwh.v_dinsos_psks_kabkota')
            ->select('jenis_psks', DB::raw('SUM(jumlah_psks) AS jumlah'))
            ->groupBy('jenis_psks')->orderByDesc('jumlah')->get();
    }

    private static function angka($v, int $d = 0): string
    {
        return number_format((float) $v, $d, ',', '.');
    }

    private static function rupiah($v): string
    {
        return 'Rp ' . self::angka($v);
    }

    /** Kalimat temuan tentang penyaluran (dipakai di dashboard utama & halaman bansos). */
    private function insightPenyaluran(?int $tahun, Collection $anggaran, array $status, Collection $alasan): array
    {
        $hasil = [];
        $pagu = (float) $anggaran->sum('pagu');
        $tersalur = (float) $anggaran->sum('nominal_tersalur');
        if ($pagu > 0) {
            $persen = 100 * $tersalur / $pagu;
            $hasil[] = ['bi-cash-stack', '#0a4b78', $tersalur > 0
                ? "Serapan anggaran bansos {$tahun} baru <b>" . self::angka($persen, 2) . '%</b>: tersalur ' . self::rupiah($tersalur) . ' dari pagu ' . self::rupiah($pagu) . '.'
                : "Pagu bansos {$tahun} sebesar <b>" . self::rupiah($pagu) . '</b>, tetapi belum ada dana berstatus Disalurkan.'];
        }

        $total = array_sum($status);
        if ($total > 0) {
            $hasil[] = ['bi-check2-circle', '#16a34a', 'Dari <b>' . self::angka($total) . ' transaksi</b>, ' . self::angka($status['Disalurkan'])
                . ' (<b>' . self::angka(100 * $status['Disalurkan'] / $total, 1) . '%</b>) sudah disalurkan; '
                . self::angka($status['Pending']) . ' pending dan ' . self::angka($status['Gagal']) . ' gagal.'];
        }

        foreach (['Gagal' => ['bi-x-octagon-fill', '#dc2626'], 'Pending' => ['bi-hourglass-split', '#f59e0b']] as $jenis => [$ikon, $warna]) {
            $top = $alasan->where('jenis_alasan', $jenis)->where('jumlah_transaksi', '>', 0)->sortByDesc('jumlah_transaksi')->first();
            if ($top) {
                $hasil[] = [$ikon, $warna, 'Penyebab ' . strtolower($jenis) . ' terbanyak: <b>' . e($top->nama_alasan) . '</b> ('
                    . self::angka($top->jumlah_transaksi) . ' transaksi' . ').'];
            }
        }

        return $hasil;
    }

    // ---------------------------------------------------------------
    // 1. RINGKASAN SOSIAL
    // ---------------------------------------------------------------
    public function ringkasan(Request $request)
    {
        $daftarTahun = $this->daftarTahun();
        $tahun = $this->tahunTerpilih($request, $daftarTahun);

        $anggaran = $this->anggaran($tahun);
        $status = $this->statusPenyaluran($tahun);
        $alasan = $this->alasan($tahun);
        $fakirMiskin = $this->fakirMiskin();
        $perKategori = $this->perKategoriPpks();
        $keparahan = $this->keparahan();
        $psks = $this->psks();

        $rtBerat = (int) $keparahan->sum(fn ($r) => (int) $r->jumlah_berat + (int) $r->jumlah_sangat_berat);
        $rtTotal = (int) $keparahan->sum('jumlah_rumah_tangga');
        $kpi = [
            'pagu' => (float) $anggaran->sum('pagu'),
            'tersalur' => (float) $anggaran->sum('nominal_tersalur'),
            'transaksi' => array_sum($status),
            'disalurkan' => $status['Disalurkan'],
            'total_ppks' => (int) $perKategori->sum(),
            'fakir_miskin' => (int) $fakirMiskin->sum('jumlah_fakir_miskin'),
            'rumah_tangga' => $rtTotal,
            'rumah_berat' => $rtBerat,
            'psks' => (int) $psks->sum('jumlah'),
        ];

        $insight = $this->insightPenyaluran($tahun, $anggaran, $status, $alasan);
        if ($top = $fakirMiskin->first()) {
            $insight[] = ['bi-geo-alt-fill', '#7c3aed', 'Fakir miskin terbanyak di <b>' . e($top->kabkota_nama) . '</b> ('
                . self::angka($top->jumlah_fakir_miskin) . ' orang, ' . self::angka($kpi['fakir_miskin'] ? 100 * $top->jumlah_fakir_miskin / $kpi['fakir_miskin'] : 0, 1) . '% dari total Aceh).'];
        }
        if ($r = $keparahan->first()) {
            $insight[] = ['bi-house-exclamation-fill', '#b91c1c', 'Kondisi rumah paling parah di <b>' . e($r->kabkota_nama) . '</b>: '
                . self::angka($r->persen_berat, 1) . '% rumah tangga berkategori berat (rata-rata Aceh ' . self::angka($rtTotal ? 100 * $rtBerat / $rtTotal : 0, 1) . '%).'];
        }
        if ($perKategori->isNotEmpty()) {
            $insight[] = ['bi-people-fill', '#0f766e', 'Kategori PPKS terbesar adalah <b>' . e($perKategori->keys()->first()) . '</b> ('
                . self::angka($perKategori->first()) . ' dari ' . self::angka($kpi['total_ppks']) . ' orang).'];
        }

        return view('Dinsos.ringkasan', compact(
            'daftarTahun', 'tahun', 'anggaran', 'status', 'alasan', 'kpi', 'fakirMiskin', 'perKategori', 'keparahan', 'psks', 'insight'
        ));
    }

    // ---------------------------------------------------------------
    // 2. DATA PPKS: peta kategori per wilayah + fakir miskin
    // ---------------------------------------------------------------
    public function ppks(Request $request)
    {
        $baris = $this->db()->table('dwh.v_dinsos_ppks_kabkota')->get();
        $kategoriList = $baris->pluck('kategori_ppks')->filter()->unique()->sort()->values();
        $kategori = $kategoriList->contains($request->query('kategori'))
            ? $request->query('kategori')
            : ($kategoriList->contains('Fakir Miskin') ? 'Fakir Miskin' : $kategoriList->first());

        $semuaKab = $this->db()->table('dwh.v_dinsos_fakir_miskin_kabkota')
            ->select('kabkota_id', 'kabkota_nama', 'kabkota_kode_resmi')->get();

        // satu baris per kab/kota untuk kategori terpilih (0 bila belum ada data)
        $peta = $semuaKab->map(function ($k) use ($baris, $kategori) {
            $milikKab = $baris->where('kabkota_id', $k->kabkota_id);

            return [
                'kode' => $k->kabkota_kode_resmi,
                'nama' => $k->kabkota_nama,
                'jumlah' => (int) $milikKab->where('kategori_ppks', $kategori)->sum('jumlah_orang'),
                'total' => (int) $milikKab->sum('jumlah_orang'),
                'rincian' => $milikKab->pluck('jumlah_orang', 'kategori_ppks')->map(fn ($v) => (int) $v),
            ];
        })->sortByDesc('jumlah')->values();

        $perKategori = $baris->groupBy('kategori_ppks')
            ->map(fn ($g) => (int) $g->sum('jumlah_orang'))->sortDesc();

        $total = (int) $perKategori->sum();
        $nKategori = (int) ($perKategori[$kategori] ?? 0);
        $adaData = $peta->where('jumlah', '>', 0);
        $insight = [];
        if ($top = $peta->first()) {
            $insight[] = ['bi-geo-alt-fill', '#dc2626', e($kategori) . ' terbanyak di <b>' . e($top['nama']) . '</b> (' . self::angka($top['jumlah']) . ' orang).'];
        }
        if ($adaData->count() > 1) {
            $bawah = $adaData->sortBy('jumlah')->first();
            $insight[] = ['bi-arrow-down-circle-fill', '#16a34a', 'Paling sedikit di <b>' . e($bawah['nama']) . '</b> (' . self::angka($bawah['jumlah'])
                . ' orang). Rata-rata ' . self::angka($nKategori / max(1, $adaData->count()), 1) . ' orang per kab/kota.'];
        }
        if ($total > 0) {
            $insight[] = ['bi-pie-chart-fill', '#0a4b78', '<b>' . e($kategori) . '</b> mencakup ' . self::angka(100 * $nKategori / $total, 1) . '% dari seluruh '
                . self::angka($total) . ' PPKS di Aceh.'];
            $insight[] = ['bi-people-fill', '#0f766e', 'Kategori terbesar secara umum: <b>' . e($perKategori->keys()->first()) . '</b> (' . self::angka($perKategori->first()) . ' orang).'];
        }
        $teratasKab = $adaData->take(5)->sum('jumlah');
        if ($nKategori > 0 && $adaData->count() > 5) {
            $insight[] = ['bi-bar-chart-fill', '#d4a017', '5 kab/kota teratas menampung ' . self::angka(100 * $teratasKab / $nKategori, 1) . '% ' . e(strtolower($kategori)) . '.'];
        }

        return view('Dinsos.ppks', compact('peta', 'kategori', 'kategoriList', 'perKategori', 'insight'));
    }

    // ---------------------------------------------------------------
    // 3. PROGRAM BANSOS: anggaran vs penyaluran, tahap, alasan gagal/pending
    // ---------------------------------------------------------------
    public function bansos(Request $request)
    {
        $daftarTahun = $this->daftarTahun();
        $tahun = $this->tahunTerpilih($request, $daftarTahun);

        $anggaran = $this->anggaran($tahun);

        $tahap = $this->db()->table('dwh.v_dinsos_penyaluran_tahap')
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->orderBy('nama_program')->orderBy('nomor_tahap')->get();

        $ketentuan = $this->db()->table('dwh.v_dinsos_ketentuan_bansos')
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->orderBy('nama_program')->orderByDesc('nominal')->get();

        $alasan = $this->alasan($tahun);

        $petaSalur = $this->db()->table('dwh.v_dinsos_penyaluran_kabkota')
            ->select('kabkota_nama', 'kabkota_kode_resmi',
                DB::raw('SUM(jumlah_transaksi) AS jumlah'),
                DB::raw('SUM(jumlah_disalurkan) AS disalurkan'),
                DB::raw('SUM(jumlah_pending) AS pending'),
                DB::raw('SUM(jumlah_gagal) AS gagal'),
                DB::raw('SUM(nominal_tersalur) AS nominal'))
            ->where(fn ($q) => $q->whereNull('periode_tahun')->when($tahun, fn ($q2) => $q2->orWhere('periode_tahun', $tahun)))
            ->groupBy('kabkota_nama', 'kabkota_kode_resmi')->orderByDesc('jumlah')->get()
            ->map(fn ($r) => [
                'kode' => $r->kabkota_kode_resmi, 'nama' => $r->kabkota_nama,
                'jumlah' => (int) $r->jumlah, 'disalurkan' => (int) $r->disalurkan,
                'pending' => (int) $r->pending, 'gagal' => (int) $r->gagal, 'nominal' => (float) $r->nominal,
            ]);

        $status = $this->statusPenyaluran($tahun);
        $insight = $this->insightPenyaluran($tahun, $anggaran, $status, $alasan);
        if ($top = $petaSalur->first()) {
            $insight[] = ['bi-geo-alt-fill', '#7c3aed', 'Transaksi terbanyak di <b>' . e($top['nama']) . '</b> (' . self::angka($top['jumlah']) . ' transaksi, '
                . self::rupiah($top['nominal']) . ' tersalur).'];
        }

        return view('Dinsos.bansos', compact(
            'daftarTahun', 'tahun', 'anggaran', 'tahap', 'ketentuan', 'alasan', 'petaSalur', 'status', 'insight'
        ));
    }

    // ---------------------------------------------------------------
    // 4. RUMAH TANGGA & PSKS: keparahan rumah per wilayah
    // ---------------------------------------------------------------
    public function rumahTangga()
    {
        $keparahan = $this->keparahan();

        $peta = $keparahan->map(fn ($r) => [
            'kode' => $r->kabkota_kode_resmi, 'nama' => $r->kabkota_nama,
            'jumlah' => (float) ($r->persen_berat ?? 0),
            'rumah_tangga' => (int) $r->jumlah_rumah_tangga,
            'berat' => (int) $r->jumlah_berat + (int) $r->jumlah_sangat_berat,
        ])->values();

        $psks = $this->psks();

        $rtTotal = (int) $keparahan->sum('jumlah_rumah_tangga');
        $rtBerat = (int) $peta->sum('berat');
        $rtLayak = (int) $keparahan->sum('jumlah_layak');
        $insight = [];
        if ($r = $keparahan->first()) {
            $insight[] = ['bi-house-exclamation-fill', '#b91c1c', 'Wilayah dengan kondisi rumah paling parah: <b>' . e($r->kabkota_nama) . '</b> ('
                . self::angka($r->persen_berat, 1) . '% rumah tangga berkategori berat).'];
        }
        if ($rtTotal > 0) {
            $insight[] = ['bi-exclamation-triangle-fill', '#f59e0b', '<b>' . self::angka($rtBerat) . ' rumah tangga</b> (' . self::angka(100 * $rtBerat / $rtTotal, 1)
                . '%) tinggal di rumah kondisi berat; hanya ' . self::angka(100 * $rtLayak / $rtTotal, 1) . '% yang layak.'];
            $diAtas = $keparahan->filter(fn ($k) => (float) $k->persen_berat > 100 * $rtBerat / $rtTotal)->count();
            $insight[] = ['bi-bar-chart-fill', '#0a4b78', '<b>' . $diAtas . ' dari ' . $keparahan->count() . '</b> kab/kota berada di atas rata-rata Aceh untuk persentase rumah berat.'];
        }
        if ($p = $psks->first()) {
            $insight[] = ['bi-hand-thumbs-up-fill', '#0f766e', 'PSKS terbanyak adalah <b>' . e($p->jenis_psks) . '</b> (' . self::angka($p->jumlah) . ' dari '
                . self::angka($psks->sum('jumlah')) . ' potensi sumber kesejahteraan sosial).'];
        }

        return view('Dinsos.rumah-tangga', compact('keparahan', 'peta', 'psks', 'insight'));
    }
}

<?php

namespace App\Http\Controllers\Fiskal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard Fiskal Aceh (APBA).
 * Semua angka dibaca dari view dwh.v_fiskal_* yang dibuat oleh DAG fiskal.py
 * (task load_to_dwh_fiskal). Jalankan DAG dulu sebelum membuka halaman ini.
 * Halaman hanya menampilkan agregat, tanpa data perorangan/penyedia.
 */
class FiskalController extends Controller
{
    private const BATAS_PEGAWAI = 30; // UU 1/2022 Pasal 146: belanja pegawai maks. 30% dari total belanja

    private function db()
    {
        return DB::connection('mysql');
    }

    // ---------------------------------------------------------------
    // Pemilihan tahun
    // ---------------------------------------------------------------
    /** Tahun yang punya struktur APBA, terbaru dulu. */
    private function tahunApba(): Collection
    {
        return $this->db()->table('dwh.v_fiskal_ringkasan_apba')->pluck('tahun')
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
    }

    /** Tahun yang tersedia di sebuah view, terbaru dulu. */
    private function tahunDari(string $view): Collection
    {
        return $this->db()->table($view)->distinct()->pluck('tahun')->filter()
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
    }

    /** Tahun dari query string; bila tidak valid pakai tahun dengan catatan terbanyak (supaya grafik langsung terisi). */
    private function pilihTahun(Request $request, Collection $daftar, ?string $viewHitung = null, string $kolomHitung = 'jumlah_catatan'): ?int
    {
        $tahun = (int) $request->query('tahun', 0);
        if ($daftar->contains($tahun)) {
            return $tahun;
        }
        if ($viewHitung) {
            $terbanyak = $this->db()->table($viewHitung)->select('tahun', DB::raw("SUM({$kolomHitung}) AS n"))
                ->groupBy('tahun')->orderByDesc('n')->orderByDesc('tahun')->first();
            if ($terbanyak && $terbanyak->n > 0) {
                return (int) $terbanyak->tahun;
            }
        }

        return $daftar->first();
    }

    // ---------------------------------------------------------------
    // Format angka
    // ---------------------------------------------------------------
    private static function angka($v, int $d = 0): string
    {
        return number_format((float) $v, $d, ',', '.');
    }

    private static function ringkas($v): string
    {
        $v = (float) $v;
        $a = abs($v);
        if ($a >= 1e12) {
            return 'Rp ' . self::angka($v / 1e12, 2) . ' T';
        }
        if ($a >= 1e9) {
            return 'Rp ' . self::angka($v / 1e9, 2) . ' M';
        }
        if ($a >= 1e6) {
            return 'Rp ' . self::angka($v / 1e6, 1) . ' jt';
        }

        return 'Rp ' . self::angka($v);
    }

    private static function persen($a, $b): float
    {
        return (float) $b != 0.0 ? 100 * (float) $a / (float) $b : 0.0;
    }

    /** Realisasi kumulatif per bulan (1-12) sebagai persen dari total target/anggaran. */
    private static function kumulatif(Collection $rows, string $kolomTarget): array
    {
        $total = (float) $rows->sum($kolomTarget);
        $perBulan = $rows->groupBy('bulan')->map(fn ($g) => (float) $g->sum('realisasi'));
        $bulanAkhir = (int) $rows->max('bulan');
        $hasil = [];
        $jalan = 0.0;
        for ($b = 1; $b <= max(1, $bulanAkhir); $b++) {
            $jalan += $perBulan[$b] ?? 0;
            $hasil[] = ['bulan' => $b, 'realisasi' => $jalan, 'persen' => round(self::persen($jalan, $total), 2)];
        }

        return $hasil;
    }

    // ---------------------------------------------------------------
    // 1. RINGKASAN APBA
    // ---------------------------------------------------------------
    public function ringkasan(Request $request)
    {
        $daftarTahun = $this->tahunApba();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $r = $this->db()->table('dwh.v_fiskal_ringkasan_apba')->where('tahun', $tahun)->first();
        $struktur = $this->db()->table('dwh.v_fiskal_apba_struktur')->where('tahun', $tahun)->orderBy('kode_akun')->get();
        $tren = $this->db()->table('dwh.v_fiskal_ringkasan_apba')->orderBy('tahun')->get();

        $insight = [];
        if ($r) {
            $insight[] = ['bi-bank2', '#0a4b78', "Pendapatan Aceh {$tahun} direncanakan <b>" . self::ringkas($r->pendapatan) . '</b>. Sebanyak <b>'
                . self::angka($r->rasio_kemandirian, 1) . '%</b> berasal dari PAD, sisanya <b>' . self::angka($r->rasio_ketergantungan, 1) . '%</b> dari transfer pemerintah pusat.'];
            if ((float) $r->otsus > 0) {
                $insight[] = ['bi-shield-check', '#0f766e', 'Dana Otonomi Khusus sebesar <b>' . self::ringkas($r->otsus) . '</b> setara <b>'
                    . self::angka($r->porsi_otsus_pendapatan, 1) . '%</b> dari seluruh pendapatan Aceh. Ini sumber terbesar di dalam pendapatan transfer.'];
            }
            $insight[] = ['bi-pie-chart-fill', '#d4a017', 'Belanja operasi menyerap <b>' . self::angka($r->porsi_belanja_operasi, 1) . '%</b> belanja, sedangkan belanja modal (pembangunan aset) hanya <b>'
                . self::angka($r->porsi_belanja_modal, 1) . '%</b>.'];
            $surplus = (float) $r->surplus_defisit;
            $insight[] = [$surplus >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow', $surplus >= 0 ? '#16a34a' : '#dc2626',
                ($surplus >= 0 ? 'APBA dirancang <b>surplus ' : 'APBA dirancang <b>defisit ') . self::ringkas(abs($surplus)) . '</b>. '
                . 'Ditambah SiLPA ' . self::ringkas($r->silpa) . ', dana ini dipakai untuk pengeluaran pembiayaan sebesar <b>' . self::ringkas($r->pengeluaran_pembiayaan) . '</b>.'];
            if ((float) $r->belanja_transfer > 0) {
                $insight[] = ['bi-signpost-split-fill', '#7c3aed', 'Belanja transfer ke kabupaten/kota sebesar <b>' . self::ringkas($r->belanja_transfer) . '</b> ('
                    . self::angka(self::persen($r->belanja_transfer, $r->belanja), 1) . '% dari belanja).'];
            }
        }

        return view('Fiskal.ringkasan', compact('daftarTahun', 'tahun', 'r', 'struktur', 'tren', 'insight'));
    }

    // ---------------------------------------------------------------
    // 2. PENDAPATAN & PAJAK
    // ---------------------------------------------------------------
    public function pendapatan(Request $request)
    {
        $daftarTahun = $this->tahunDari('dwh.v_fiskal_pendapatan')->merge($this->tahunDari('dwh.v_fiskal_pajak'))->unique()->sortDesc()->values();
        $tahun = $this->pilihTahun($request, $daftarTahun, 'dwh.v_fiskal_pendapatan');

        $rows = $this->db()->table('dwh.v_fiskal_pendapatan')->where('tahun', $tahun)->get();
        $perJenis = $rows->groupBy(fn ($x) => $x->nama_akun ?? $x->nama_sumber ?? 'Lainnya')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'kode' => $g->first()->kode_akun, 'kelompok' => $g->first()->nama_kelompok,
            'target' => (float) $g->sum('target'), 'realisasi' => (float) $g->sum('realisasi'),
        ])->sortBy('kode')->values();
        $perKelompok = $perJenis->groupBy(fn ($x) => $x->kelompok ?? 'Lainnya')->map(fn ($g) => (float) $g->sum('realisasi'));

        $pajakRows = $this->db()->table('dwh.v_fiskal_pajak')->where('tahun', $tahun)->get();
        $pajak = $pajakRows->groupBy('nama_pajak')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'target' => (float) $g->sum('target'), 'realisasi' => (float) $g->sum('realisasi'),
            'wajib_pajak' => (int) $g->max('jumlah_wajib_pajak'),
            'persen' => round(self::persen($g->sum('realisasi'), $g->sum('target')), 2),
        ])->sortByDesc('realisasi')->values();

        $kpi = [
            'target' => (float) $rows->sum('target'),
            'realisasi' => (float) $rows->sum('realisasi'),
            'pad' => (float) $perJenis->filter(fn ($x) => str_starts_with((string) $x->kode, '4.1'))->sum('realisasi'),
            'pajak_target' => (float) $pajak->sum('target'),
            'pajak_realisasi' => (float) $pajak->sum('realisasi'),
        ];
        $kpi['persen'] = self::persen($kpi['realisasi'], $kpi['target']);
        $kpi['persen_pajak'] = self::persen($kpi['pajak_realisasi'], $kpi['pajak_target']);
        $kurva = self::kumulatif($rows, 'target');

        $insight = [];
        if ($kpi['target'] > 0) {
            $insight[] = ['bi-cash-stack', '#0a4b78', "Realisasi pendapatan {$tahun} mencapai <b>" . self::angka($kpi['persen'], 1) . '%</b> dari target ('
                . self::ringkas($kpi['realisasi']) . ' dari ' . self::ringkas($kpi['target']) . ').'];
            $insight[] = ['bi-house-check-fill', '#0f766e', 'PAD menyumbang <b>' . self::angka(self::persen($kpi['pad'], $kpi['realisasi']), 1) . '%</b> dari pendapatan yang sudah diterima.'];
        }
        $denganTarget = $perJenis->where('target', '>', 0);
        if ($denganTarget->count() > 1) {
            $rendah = $denganTarget->sortBy(fn ($x) => $x->realisasi / $x->target)->first();
            $insight[] = ['bi-exclamation-triangle-fill', '#f59e0b', 'Capaian terendah ada pada <b>' . e($rendah->nama) . '</b>: '
                . self::angka(self::persen($rendah->realisasi, $rendah->target), 1) . '% dari target.'];
        }
        if ($pajak->isNotEmpty()) {
            $top = $pajak->first();
            $insight[] = ['bi-receipt', '#7c3aed', 'Pajak terbesar adalah <b>' . e($top->nama) . '</b> (' . self::ringkas($top->realisasi) . ', '
                . self::angka(self::persen($top->realisasi, $kpi['pajak_realisasi']), 1) . '% dari penerimaan pajak).'];
            $belum = $this->db()->table('dwh.dim_fiskal_jenis_pajak')->whereNotIn('nama_pajak', $pajak->pluck('nama'))->count();
            if ($belum > 0) {
                $insight[] = ['bi-hourglass-split', '#64748b', "{$belum} dari 7 jenis pajak provinsi belum memiliki catatan penerimaan pada tahun {$tahun}."];
            }
        }

        return view('Fiskal.pendapatan', compact('daftarTahun', 'tahun', 'perJenis', 'perKelompok', 'pajak', 'kpi', 'kurva', 'insight'));
    }

    // ---------------------------------------------------------------
    // 3. BELANJA & SERAPAN
    // ---------------------------------------------------------------
    public function belanja(Request $request)
    {
        $daftarTahun = $this->tahunDari('dwh.v_fiskal_belanja');
        $tahun = $this->pilihTahun($request, $daftarTahun, 'dwh.v_fiskal_belanja');
        $rows = $this->db()->table('dwh.v_fiskal_belanja')->where('tahun', $tahun)->get();

        $kelompok = fn ($g, $k) => (object) ['nama' => $k, 'anggaran' => (float) $g->sum('anggaran'), 'realisasi' => (float) $g->sum('realisasi'),
            'persen' => round(self::persen($g->sum('realisasi'), $g->sum('anggaran')), 2)];
        $perSkpa = $rows->groupBy(fn ($x) => $x->nama_instansi ?? 'Tidak diketahui')->map($kelompok)->sortByDesc('anggaran')->values();
        $perJenis = $rows->groupBy('jenis_belanja')->map($kelompok)->sortByDesc('anggaran')->values();
        $perBidang = $rows->groupBy(fn ($x) => $x->bidang ?? 'Lainnya')->map($kelompok)->sortByDesc('anggaran')->values();
        $pagu = $this->db()->table('dwh.v_fiskal_pagu_skpa')->where('tahun', $tahun)->orderByDesc('pagu')->get();

        $kpi = ['anggaran' => (float) $rows->sum('anggaran'), 'realisasi' => (float) $rows->sum('realisasi')];
        $kpi['persen'] = self::persen($kpi['realisasi'], $kpi['anggaran']);
        $kpi['pegawai'] = self::persen($rows->where('kode_akun', '5.1.01')->sum('anggaran'), $kpi['anggaran']);
        $kpi['modal'] = self::persen($rows->filter(fn ($x) => str_starts_with((string) $x->kode_akun, '5.2'))->sum('anggaran'), $kpi['anggaran']);
        $kurva = self::kumulatif($rows, 'anggaran');
        $batasPegawai = self::BATAS_PEGAWAI;

        $insight = [];
        if ($kpi['anggaran'] > 0) {
            $akhir = end($kurva);
            $insight[] = ['bi-speedometer2', '#0a4b78', "Serapan belanja {$tahun} sampai bulan ke-{$akhir['bulan']} sebesar <b>" . self::angka($kpi['persen'], 1) . '%</b> ('
                . self::ringkas($kpi['realisasi']) . ' dari ' . self::ringkas($kpi['anggaran']) . ').'];
            $insight[] = $kpi['pegawai'] <= $batasPegawai
                ? ['bi-person-check-fill', '#16a34a', 'Porsi belanja pegawai <b>' . self::angka($kpi['pegawai'], 1) . "%</b>, masih di bawah batas {$batasPegawai}% menurut UU 1/2022."]
                : ['bi-person-exclamation', '#dc2626', 'Porsi belanja pegawai <b>' . self::angka($kpi['pegawai'], 1) . "%</b>, melewati batas {$batasPegawai}% menurut UU 1/2022."];
        }
        if ($perSkpa->count() > 1) {
            $rendah = $perSkpa->where('anggaran', '>', 0)->sortBy('persen')->first();
            $tinggi = $perSkpa->where('anggaran', '>', 0)->sortByDesc('persen')->first();
            $insight[] = ['bi-arrow-down-circle-fill', '#f59e0b', 'Serapan terendah: <b>' . e($rendah->nama) . '</b> (' . self::angka($rendah->persen, 1) . '%). Tertinggi: <b>'
                . e($tinggi->nama) . '</b> (' . self::angka($tinggi->persen, 1) . '%).'];
        }
        if ($perBidang->isNotEmpty()) {
            $b = $perBidang->first();
            $insight[] = ['bi-diagram-3-fill', '#7c3aed', 'Anggaran terbesar ada di bidang <b>' . e($b->nama) . '</b> (' . self::angka(self::persen($b->anggaran, $kpi['anggaran']), 1) . '% dari anggaran).'];
        }

        return view('Fiskal.belanja', compact('daftarTahun', 'tahun', 'perSkpa', 'perJenis', 'perBidang', 'pagu', 'kpi', 'kurva', 'batasPegawai', 'insight'));
    }

    // ---------------------------------------------------------------
    // 4. TRANSFER & DANA OTSUS
    // ---------------------------------------------------------------
    public function transfer(Request $request)
    {
        $daftarTahun = $this->tahunApba();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $r = $this->db()->table('dwh.v_fiskal_ringkasan_apba')->where('tahun', $tahun)->first();
        $rincian = $this->db()->table('dwh.v_fiskal_dana_transfer')->where('tahun', $tahun)->orderByDesc('alokasi')->get();
        $tren = $this->db()->table('dwh.v_fiskal_ringkasan_apba')->orderBy('tahun')->get();

        // Komposisi transfer: yang sudah dirinci + sisa yang belum dirinci (DAU, DBH, DAK, dll.)
        $komposisi = $rincian->mapWithKeys(fn ($x) => [$x->jenis_transfer => (float) $x->alokasi]);
        if ($r) {
            $sisa = (float) $r->transfer - (float) $komposisi->sum();
            if ($sisa > 0) {
                $komposisi['Transfer lainnya (DAU, DBH, DAK, dll.)'] = $sisa;
            }
        }

        $insight = [];
        if ($r) {
            $insight[] = ['bi-arrow-left-right', '#0a4b78', "Pendapatan transfer {$tahun} sebesar <b>" . self::ringkas($r->transfer) . '</b>, atau <b>'
                . self::angka($r->rasio_ketergantungan, 1) . '%</b> dari pendapatan Aceh.'];
            if ((float) $r->otsus > 0) {
                $insight[] = ['bi-shield-check', '#0f766e', 'Dana Otsus <b>' . self::ringkas($r->otsus) . '</b> mengisi <b>' . self::angka(self::persen($r->otsus, $r->transfer), 1)
                    . '%</b> pendapatan transfer dan <b>' . self::angka($r->porsi_otsus_pendapatan, 1) . '%</b> seluruh pendapatan.'];
                $insight[] = ['bi-calculator', '#d4a017', 'Dana Otsus lebih besar daripada seluruh pajak Aceh (' . self::ringkas($r->pajak_daerah) . '), sekitar <b>'
                    . self::angka((float) $r->pajak_daerah > 0 ? $r->otsus / $r->pajak_daerah : 0, 1) . ' kali</b> lipat.'];
            }
            $insight[] = ['bi-calendar-event', '#dc2626', 'Menurut UU 11/2006, Dana Otsus Aceh berlaku 20 tahun (2008 sampai 2027). Tanpa perpanjangan, pendapatan transfer akan turun tajam mulai 2028.'];
        }

        return view('Fiskal.transfer', compact('daftarTahun', 'tahun', 'r', 'rincian', 'komposisi', 'tren', 'insight'));
    }

    // ---------------------------------------------------------------
    // 5. PENGADAAN & ASET
    // ---------------------------------------------------------------
    public function pengadaan(Request $request)
    {
        $daftarTahun = $this->tahunDari('dwh.v_fiskal_pengadaan');
        $tahun = $this->pilihTahun($request, $daftarTahun, 'dwh.v_fiskal_pengadaan', 'jumlah_paket');
        $rows = $this->db()->table('dwh.v_fiskal_pengadaan')->where('tahun', $tahun)->get();

        $metode = $rows->groupBy('metode_pengadaan')->map(fn ($g) => (int) $g->sum('jumlah_paket'))->sortDesc();
        $urutanStatus = ['Persiapan', 'Proses Pemilihan', 'Kontrak', 'Berjalan', 'Selesai', 'Dibatalkan', 'Belum Ada Kontrak'];
        $status = collect($urutanStatus)->mapWithKeys(fn ($s) => [$s => (int) $rows->where('status', $s)->sum('jumlah_paket')])->filter();
        $perSkpa = $rows->groupBy(fn ($x) => $x->nama_instansi ?? 'Tidak diketahui')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'paket' => (int) $g->sum('jumlah_paket'), 'pagu' => (float) $g->sum('nilai_pagu'), 'kontrak' => (float) $g->sum('nilai_kontrak'),
        ])->sortByDesc('pagu')->values();

        $kpi = [
            'paket' => (int) $rows->sum('jumlah_paket'),
            'pagu' => (float) $rows->sum('nilai_pagu'),
            'kontrak' => (float) $rows->sum('nilai_kontrak'),
            'pagu_terkontrak' => (float) $rows->sum('pagu_terkontrak'),
        ];
        $kpi['efisiensi'] = self::persen($kpi['pagu_terkontrak'] - $kpi['kontrak'], $kpi['pagu_terkontrak']);
        $kpi['batal'] = (int) ($status['Dibatalkan'] ?? 0);

        // Aset adalah posisi (stok), tidak difilter tahun. Aset berstatus Dihapus tidak dihitung.
        $aset = $this->db()->table('dwh.v_fiskal_aset')->where('status_aset', '<>', 'Dihapus')->get();
        $asetJenis = $aset->groupBy('jenis_aset')->map(fn ($g, $k) => (object) ['nama' => $k, 'jumlah' => (int) $g->sum('jumlah_aset'), 'nilai' => (float) $g->sum('nilai_perolehan')])
            ->sortByDesc('nilai')->values();
        $asetKondisi = collect(['Baik', 'Rusak Ringan', 'Rusak Berat'])->mapWithKeys(fn ($k) => [$k => (int) $aset->where('kondisi', $k)->sum('jumlah_aset')]);
        $kpi['aset_jumlah'] = (int) $aset->sum('jumlah_aset');
        $kpi['aset_nilai'] = (float) $aset->sum('nilai_perolehan');
        $kpi['aset_rusak_berat'] = self::persen($asetKondisi['Rusak Berat'], $kpi['aset_jumlah']);

        $insight = [];
        if ($kpi['paket'] > 0) {
            $insight[] = ['bi-box-seam', '#0a4b78', "Tahun {$tahun} tercatat <b>" . self::angka($kpi['paket']) . ' paket</b> pengadaan dengan pagu ' . self::ringkas($kpi['pagu']) . '.'];
            if ($kpi['pagu_terkontrak'] > 0) {
                $insight[] = ['bi-piggy-bank-fill', '#16a34a', 'Nilai kontrak lebih rendah <b>' . self::angka($kpi['efisiensi'], 1) . '%</b> dari pagu paket yang sudah berkontrak (selisih '
                    . self::ringkas($kpi['pagu_terkontrak'] - $kpi['kontrak']) . ').'];
            }
            $m = $metode->keys()->first();
            $insight[] = ['bi-diagram-2-fill', '#7c3aed', 'Metode terbanyak: <b>' . e($m) . '</b> (' . self::angka(self::persen($metode->first(), $kpi['paket']), 1) . '% paket).'];
            if ($kpi['batal'] > 0) {
                $insight[] = ['bi-x-octagon-fill', '#dc2626', '<b>' . self::angka($kpi['batal']) . ' paket</b> (' . self::angka(self::persen($kpi['batal'], $kpi['paket']), 1) . '%) dibatalkan.'];
            }
        }
        if ($kpi['aset_jumlah'] > 0) {
            $insight[] = ['bi-buildings-fill', '#b91c1c', '<b>' . self::angka($kpi['aset_rusak_berat'], 1) . '%</b> aset tetap dalam kondisi rusak berat dan perlu dipertimbangkan untuk pemeliharaan atau penghapusan.'];
        }

        return view('Fiskal.pengadaan', compact('daftarTahun', 'tahun', 'metode', 'status', 'perSkpa', 'kpi', 'asetJenis', 'asetKondisi', 'insight'));
    }
}

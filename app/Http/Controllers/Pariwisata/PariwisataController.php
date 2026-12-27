<?php

namespace App\Http\Controllers\Pariwisata;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard Dinas Kebudayaan dan Pariwisata (Disbudpar) Aceh, 5 halaman:
 * ringkasan, kunjungan, destinasi, kebudayaan, ekraf.
 * Semua angka dibaca dari view dwh.v_pariwisata_* yang dibuat oleh DAG pariwisata.py
 * (task load_to_dwh_pariwisata). Jalankan DAG dulu sebelum membuka halaman ini.
 * Halaman hanya menampilkan agregat.
 */
class PariwisataController extends Controller
{
    private const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private function db()
    {
        return DB::connection('mysql');
    }

    // ---------------------------------------------------------------
    // Format angka
    // ---------------------------------------------------------------
    private static function angka($v, int $d = 0): string
    {
        return number_format((float) $v, $d, ',', '.');
    }

    /** 12.924.997 -> "12,92 juta"; 46.325 -> "46.325" */
    private static function ringkas($v): string
    {
        $v = (float) $v;

        return abs($v) >= 1e6 ? self::angka($v / 1e6, 2) . ' juta' : self::angka($v);
    }

    private static function persen($a, $b): float
    {
        return (float) $b != 0.0 ? 100 * (float) $a / (float) $b : 0.0;
    }

    /** Teks periode: "2024" atau "Januari-November 2025". */
    private static function periode(int $tahun, int $bulanAkhir): string
    {
        return $bulanAkhir >= 12 ? (string) $tahun : "Januari-" . self::BULAN[$bulanAkhir] . " {$tahun}";
    }

    // ---------------------------------------------------------------
    // Data kunjungan
    // ---------------------------------------------------------------
    /** Ringkasan kunjungan per tahun: [tahun => {wisnus, wisman, akhir_nus, akhir_man}] */
    private function kunjunganTahunan(): Collection
    {
        return $this->db()->table('dwh.v_pariwisata_kunjungan_tahunan')->orderBy('tahun')->get()
            ->groupBy('tahun')->map(function ($g, $t) {
                $nus = $g->firstWhere('jenis_wisatawan', 'Nusantara');
                $man = $g->firstWhere('jenis_wisatawan', 'Mancanegara');

                return (object) [
                    'tahun' => (int) $t,
                    'wisnus' => (int) ($nus->jumlah ?? 0), 'akhir_nus' => (int) ($nus->bulan_akhir ?? 12),
                    'wisman' => (int) ($man->jumlah ?? 0), 'akhir_man' => (int) ($man->bulan_akhir ?? 12),
                ];
            });
    }

    /**
     * Jumlah kunjungan satu jenis pada tahun tertentu untuk bulan 1 s.d. $bulanAkhir,
     * supaya pertumbuhan dibandingkan pada periode yang sama. Null bila tidak bisa dibandingkan.
     */
    private function jumlahPeriode(Collection $tahunan, int $tahun, string $jenis, int $bulanAkhir): ?int
    {
        $bulanan = $this->db()->table('dwh.v_pariwisata_kunjungan_bulanan')
            ->where('tahun', $tahun)->where('jenis_wisatawan', $jenis)->where('bulan', '<=', $bulanAkhir)->get();
        if ($bulanan->count() >= $bulanAkhir) {
            return (int) $bulanan->sum('jumlah');
        }
        $r = $tahunan->get($tahun);
        $akhir = $jenis === 'Nusantara' ? ($r->akhir_nus ?? 0) : ($r->akhir_man ?? 0);
        if ($r && $akhir === $bulanAkhir) {
            return $jenis === 'Nusantara' ? $r->wisnus : $r->wisman;
        }

        return null;
    }

    /** Pertumbuhan (%) dibanding tahun sebelumnya pada periode yang sama. */
    private function pertumbuhan(Collection $tahunan, int $tahun, string $jenis): ?float
    {
        $r = $tahunan->get($tahun);
        if (! $r) {
            return null;
        }
        $akhir = $jenis === 'Nusantara' ? $r->akhir_nus : $r->akhir_man;
        $kini = $jenis === 'Nusantara' ? $r->wisnus : $r->wisman;
        $lalu = $this->jumlahPeriode($tahunan, $tahun - 1, $jenis, $akhir);

        return $lalu ? self::persen($kini - $lalu, $lalu) : null;
    }

    private function pilihTahun(Request $request, Collection $daftar): ?int
    {
        $t = (int) $request->query('tahun', 0);

        return $daftar->contains($t) ? $t : $daftar->first();
    }

    // ---------------------------------------------------------------
    // Data budaya & ekraf
    // ---------------------------------------------------------------
    private function cagarBudaya(): Collection
    {
        return $this->db()->table('dwh.v_pariwisata_cagar_budaya')->get();
    }

    private function tahunEkraf(): Collection
    {
        return $this->db()->table('dwh.v_pariwisata_ekraf')->distinct()->pluck('tahun')
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
    }

    /** Indikator kinerja Disbudpar: semua baris view v_pariwisata_capaian_kinerja. */
    private function capaian(): Collection
    {
        return $this->db()->table('dwh.v_pariwisata_capaian_kinerja')->orderBy('tahun')->orderBy('kode_indikator')->get();
    }

    /** Realisasi terbaru satu indikator: {tahun, target, realisasi, capaian_persen} atau null. */
    private static function indikatorTerbaru(Collection $capaian, string $kode): ?object
    {
        return $capaian->where('kode_indikator', $kode)->whereNotNull('realisasi')->sortByDesc('tahun')->first();
    }

    private static function teksPertumbuhan(?float $g): string
    {
        if ($g === null) {
            return 'belum bisa dibandingkan';
        }

        return ($g >= 0 ? 'naik <b>' : 'turun <b>') . self::angka(abs($g), 1) . '%</b>';
    }

    // ---------------------------------------------------------------
    // 1. RINGKASAN
    // ---------------------------------------------------------------
    public function ringkasan(Request $request)
    {
        $tahunan = $this->kunjunganTahunan();
        $daftarTahun = $tahunan->keys()->sortDesc()->values();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $r = $tahunan->get($tahun);

        $gNus = $tahun ? $this->pertumbuhan($tahunan, $tahun, 'Nusantara') : null;
        $gMan = $tahun ? $this->pertumbuhan($tahunan, $tahun, 'Mancanegara') : null;

        $cb = $this->cagarBudaya();
        $cagar = [
            'total' => (int) $cb->sum('jumlah'),
            'nasional' => (int) $cb->where('peringkat', 'Nasional')->sum('jumlah'),
            'kategori' => $cb->groupBy('kategori')->map(fn ($g) => (int) $g->sum('jumlah'))->sortDesc(),
        ];

        $daftarEkraf = $this->tahunEkraf();
        $tahunEkraf = $daftarEkraf->contains($tahun) ? $tahun : $daftarEkraf->first();
        $ek = $this->db()->table('dwh.v_pariwisata_ekraf')->where('tahun', $tahunEkraf)->get();
        $ekraf = [
            'tahun' => $tahunEkraf,
            'usaha' => (int) $ek->sum('jumlah_usaha'),
            'tenaga_kerja' => (int) $ek->sum('jumlah_tenaga_kerja'),
            'subsektor' => $ek->groupBy('nama_subsektor')->map(fn ($g) => (int) $g->sum('jumlah_usaha'))->sortDesc(),
        ];

        // Indikator kinerja Disbudpar (LKj): angka terbaru dan grafik capaian tahun terbaru
        $capaian = $this->capaian();
        $pdrb = self::indikatorTerbaru($capaian, 'IK01');
        $lama = self::indikatorTerbaru($capaian, 'IK04');
        $tk = self::indikatorTerbaru($capaian, 'IK05');
        $tahunKinerja = (int) $capaian->whereNotNull('target')->max('tahun');
        // Indikator persen pertumbuhan (IK03) tidak masuk grafik capaian karena realisasinya bisa negatif.
        $grafikKinerja = $capaian->where('tahun', $tahunKinerja)->whereNotNull('capaian_persen')->where('kode_indikator', '!=', 'IK03')->values();

        $wbtb = (int) $this->db()->table('dwh.v_pariwisata_wbtb')->sum('jumlah');
        $dest = $this->db()->table('dwh.v_pariwisata_destinasi')->get();
        $bidang = [
            'destinasi' => (int) $dest->where('kelompok', 'Destinasi')->sum('jumlah'),
            'desa' => (int) $dest->where('kelompok', 'Desa Wisata')->sum('jumlah'),
            'wbtb' => $wbtb,
        ];

        $tren = $tahunan->values();

        $insight = [];
        if ($r) {
            $per = self::periode($tahun, $r->akhir_nus);
            $insight[] = ['bi-people-fill', '#0a4b78', "Wisatawan nusantara {$per} tercatat <b>" . self::ringkas($r->wisnus) . ' perjalanan</b>, '
                . self::teksPertumbuhan($gNus) . ' dibanding periode yang sama tahun sebelumnya.'];
            $insight[] = ['bi-airplane-fill', '#0f766e', 'Wisatawan mancanegara ' . self::periode($tahun, $r->akhir_man) . ' sebanyak <b>' . self::angka($r->wisman)
                . ' kunjungan</b>, ' . self::teksPertumbuhan($gMan) . '.'];
            $pra = $tahunan->get(2019);
            if ($pra && $tahun > 2019 && $r->akhir_man >= 12 && $pra->wisman > 0) {
                $insight[] = $r->wisman >= $pra->wisman
                    ? ['bi-graph-up-arrow', '#16a34a', 'Jumlah wisman sudah <b>melampaui masa sebelum pandemi</b> (2019: ' . self::angka($pra->wisman) . ' kunjungan).']
                    : ['bi-hourglass-split', '#f59e0b', 'Jumlah wisman baru <b>' . self::angka(self::persen($r->wisman, $pra->wisman), 1) . '%</b> dari masa sebelum pandemi (2019: ' . self::angka($pra->wisman) . ').'];
            }
        }
        if ($pdrb) {
            $insight[] = ['bi-cash-coin', '#16a34a', "Kontribusi sektor pariwisata terhadap PDRB Aceh tahun {$pdrb->tahun} sebesar <b>" . self::angka($pdrb->realisasi, 2) . '%</b>'
                . ($pdrb->target !== null ? ', ' . ($pdrb->realisasi >= $pdrb->target ? 'di atas' : 'di bawah') . ' target ' . self::angka($pdrb->target, 2) . '%.' : '.')];
        }
        if ($lama && $lama->target !== null) {
            $insight[] = ['bi-hourglass-split', '#f59e0b', "Lama kunjungan wisatawan tahun {$lama->tahun} rata-rata <b>" . self::angka($lama->realisasi, 2) . ' hari</b>, '
                . ($lama->realisasi >= $lama->target ? 'sudah' : 'belum') . ' mencapai target ' . self::angka($lama->target, 0) . ' hari.'];
        }
        if ($grafikKinerja->isNotEmpty()) {
            $tercapai = $grafikKinerja->where('capaian_persen', '>=', 100)->count();
            $insight[] = ['bi-clipboard-check-fill', '#0a4b78', "Dari {$grafikKinerja->count()} indikator kinerja Disbudpar tahun {$tahunKinerja}, <b>{$tercapai} indikator</b> mencapai atau melampaui target."];
        }
        if ($cagar['total'] > 0 || $wbtb > 0) {
            $insight[] = ['bi-bank', '#d4a017', 'Aceh memiliki <b>' . self::angka($wbtb) . ' warisan budaya takbenda</b> yang sudah ditetapkan dan <b>'
                . self::angka($cagar['total']) . ' cagar budaya</b> yang tercatat.'];
        }

        return view('Pariwisata.ringkasan', compact('daftarTahun', 'tahun', 'r', 'gNus', 'gMan', 'cagar', 'ekraf', 'tren', 'insight',
            'pdrb', 'lama', 'tk', 'tahunKinerja', 'grafikKinerja', 'bidang'));
    }

    // ---------------------------------------------------------------
    // 2. KUNJUNGAN WISATAWAN
    // ---------------------------------------------------------------
    public function kunjungan(Request $request)
    {
        $tahunan = $this->kunjunganTahunan();
        $daftarTahun = $tahunan->keys()->sortDesc()->values();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $r = $tahunan->get($tahun);

        $bulanan = $this->db()->table('dwh.v_pariwisata_kunjungan_bulanan')->whereIn('tahun', [$tahun, $tahun - 1])->orderBy('bulan')->get();
        $seri = function ($t, $jenis) use ($bulanan) {
            $x = $bulanan->where('tahun', $t)->where('jenis_wisatawan', $jenis)->keyBy('bulan');

            return collect(range(1, 12))->map(fn ($b) => isset($x[$b]) ? (int) $x[$b]->jumlah : null)->all();
        };
        $adaBulanan = $bulanan->where('tahun', $tahun)->isNotEmpty();
        $grafikBulanan = [
            'nus' => [$tahun => $seri($tahun, 'Nusantara'), $tahun - 1 => $seri($tahun - 1, 'Nusantara')],
            'man' => [$tahun => $seri($tahun, 'Mancanegara'), $tahun - 1 => $seri($tahun - 1, 'Mancanegara')],
        ];

        $gNus = $tahun ? $this->pertumbuhan($tahunan, $tahun, 'Nusantara') : null;
        $gMan = $tahun ? $this->pertumbuhan($tahunan, $tahun, 'Mancanegara') : null;

        // Per kabupaten/kota: tahun terpilih bila ada, selain itu tahun terbaru yang punya data.
        $tahunWilayahAda = $this->db()->table('dwh.v_pariwisata_kunjungan_wilayah')->distinct()->pluck('tahun')->map(fn ($t) => (int) $t);
        $tahunWilayah = $tahunWilayahAda->contains($tahun) ? $tahun : $tahunWilayahAda->sortDesc()->first();
        $wilayah = $this->db()->table('dwh.v_pariwisata_kunjungan_wilayah')->where('tahun', $tahunWilayah)->orderByDesc('total')->get();

        $insight = [];
        $puncak = null;
        if ($r) {
            $insight[] = ['bi-people-fill', '#0a4b78', 'Wisatawan nusantara ' . self::periode($tahun, $r->akhir_nus) . ': <b>' . self::ringkas($r->wisnus) . '</b> perjalanan, '
                . self::teksPertumbuhan($gNus) . ' dibanding periode yang sama tahun sebelumnya.'];
            $insight[] = ['bi-airplane-fill', '#0f766e', 'Wisatawan mancanegara ' . self::periode($tahun, $r->akhir_man) . ': <b>' . self::angka($r->wisman) . '</b> kunjungan, '
                . self::teksPertumbuhan($gMan) . '.'];
            if ($adaBulanan) {
                $nus = collect($grafikBulanan['nus'][$tahun])->filter(fn ($v) => $v !== null);
                $bPuncak = $nus->search($nus->max()) + 1;
                $puncak = ['bulan' => self::BULAN[$bPuncak], 'jumlah' => $nus->max(), 'rata' => $nus->avg()];
                $insight[] = ['bi-calendar-heart', '#d4a017', "Puncak kunjungan wisnus terjadi pada <b>{$puncak['bulan']}</b> (" . self::ringkas($puncak['jumlah'])
                    . '), sekitar <b>' . self::angka($puncak['jumlah'] / max(1, $puncak['rata']), 1) . ' kali</b> rata-rata bulanan.'];
            }
        }
        if ($wilayah->isNotEmpty()) {
            $tot = (float) $wilayah->sum('total');
            $top3 = $wilayah->take(3);
            $insight[] = ['bi-geo-alt-fill', '#7c3aed', 'Tiga daerah tujuan teratas (' . $tahunWilayah . '): <b>' . e($top3->pluck('nama_wilayah')->implode(', ')) . '</b>, menampung '
                . self::angka(self::persen($top3->sum('total'), $tot), 1) . '% kunjungan.'];
            $topMan = $wilayah->sortByDesc('wisman')->first();
            $insight[] = ['bi-globe-asia-australia', '#0891b2', 'Wisman paling banyak berkunjung ke <b>' . e($topMan->nama_wilayah) . '</b> ('
                . self::angka(self::persen($topMan->wisman, $wilayah->sum('wisman')), 1) . '% dari wisman).'];
        }

        // Wisman per negara asal: periode terbaru yang tersedia (setahun bila ada, selain itu bulan terakhir).
        $negaraSemua = $this->db()->table('dwh.v_pariwisata_wisman_negara')->get();
        $periodeNegara = $negaraSemua->map(fn ($x) => [(int) $x->tahun, (int) $x->bulan])->unique()
            ->sortByDesc(fn ($p) => $p[0] * 100 + ($p[1] === 0 ? 13 : $p[1]))->values();
        $pilihNegara = $periodeNegara->first(fn ($p) => $p[0] == $tahun) ?? $periodeNegara->first();
        $negara = collect();
        $labelNegara = null;
        if ($pilihNegara) {
            $negara = $negaraSemua->where('tahun', $pilihNegara[0])->where('bulan', $pilihNegara[1])->sortByDesc(fn ($x) => $x->negara === 'Lainnya' ? -1 : $x->jumlah)->values();
            $labelNegara = $pilihNegara[1] === 0 ? "Tahun {$pilihNegara[0]}" : self::BULAN[$pilihNegara[1]] . " {$pilihNegara[0]}";
            $utama = $negara->first();
            if ($utama && $utama->negara !== 'Lainnya') {
                $insight[] = ['bi-flag-fill', '#dc2626', "Negara asal wisman terbanyak ({$labelNegara}) adalah <b>" . e($utama->negara) . '</b>, yaitu '
                    . self::angka($utama->porsi_persen, 1) . '% dari seluruh wisman.'];
            }
        }

        $event = $this->db()->table('dwh.v_pariwisata_event')->orderByDesc('tahun')->orderByDesc('jumlah_pengunjung')->get();
        $tahunEvent = $event->pluck('tahun')->map(fn ($t) => (int) $t)->contains($tahun) ? $tahun : (int) $event->max('tahun');
        $event = $event->where('tahun', $tahunEvent)->values();
        if ($event->isNotEmpty()) {
            $e1 = $event->first();
            $insight[] = ['bi-stars', '#7c3aed', "Event dengan pengunjung terbanyak tahun {$tahunEvent}: <b>" . e($e1->nama_event) . '</b> (sekitar '
                . self::angka($e1->jumlah_pengunjung) . ' pengunjung' . ($e1->lama_hari ? " selama {$e1->lama_hari} hari" : '') . ').'];
        }

        $tren = $tahunan->values();

        return view('Pariwisata.kunjungan', compact('daftarTahun', 'tahun', 'r', 'gNus', 'gMan', 'adaBulanan', 'grafikBulanan',
            'tahunWilayah', 'wilayah', 'puncak', 'tren', 'insight', 'negara', 'labelNegara', 'event', 'tahunEvent'));
    }


    // ---------------------------------------------------------------
    // 3. DESTINASI & AKOMODASI
    // ---------------------------------------------------------------
    public function destinasi(Request $request)
    {
        $ak = $this->db()->table('dwh.v_pariwisata_akomodasi')->get();
        $bulanan = $ak->where('bulan', '>', 0)->where('kode_wilayah', '11');
        // Tahun pilihan = tahun yang punya angka TPK atau lama menginap
        $daftarTahun = $bulanan->pluck('tahun')->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
        $tahun = $this->pilihTahun($request, $daftarTahun);

        $seri = function ($kelas, $kolom) use ($bulanan, $tahun) {
            $x = $bulanan->where('tahun', $tahun)->where('kelas_hotel', $kelas)->keyBy('bulan');

            return collect(range(1, 12))->map(fn ($b) => isset($x[$b]) && $x[$b]->$kolom !== null ? (float) $x[$b]->$kolom : null)->all();
        };
        $grafikTpk = ['Bintang' => $seri('Bintang', 'tpk_persen'), 'Non Bintang' => $seri('Non Bintang', 'tpk_persen')];
        $grafikLama = ['Tamu asing' => $seri('Bintang', 'lama_menginap_asing'), 'Tamu domestik' => $seri('Bintang', 'lama_menginap_domestik')];
        $rata = fn (array $v) => ($f = array_filter($v, fn ($x) => $x !== null)) ? array_sum($f) / count($f) : null;
        $tpkBintang = $rata($grafikTpk['Bintang']);
        $tpkNon = $rata($grafikTpk['Non Bintang']);
        $lamaDom = $rata($grafikLama['Tamu domestik']);
        $lamaAsing = $rata($grafikLama['Tamu asing']);

        // TPK hotel bintang rata-rata per tahun (untuk tren)
        $trenTpk = $bulanan->where('kelas_hotel', 'Bintang')->whereNotNull('tpk_persen')->groupBy('tahun')
            ->map(fn ($g, $t) => (object) ['tahun' => (int) $t, 'tpk' => round($g->avg('tpk_persen'), 2)])->sortBy('tahun')->values();

        // Hotel bintang per kab/kota: tahun terbaru yang ada
        $setahun = $ak->where('bulan', 0)->where('kelas_hotel', 'Bintang');
        $tahunHotel = $setahun->pluck('tahun')->map(fn ($t) => (int) $t)->contains($tahun) ? $tahun : (int) $setahun->max('tahun');
        $hotel = $setahun->where('tahun', $tahunHotel)->sortByDesc(fn ($x) => (int) $x->jumlah_kamar)->values();

        $dest = $this->db()->table('dwh.v_pariwisata_destinasi')->get();
        $urutJenis = ['Alam', 'Bahari', 'Budaya', 'Religi', 'Buatan'];
        $destinasi = $dest->where('kelompok', 'Destinasi');
        $desa = $dest->where('kelompok', 'Desa Wisata');
        $perJenis = collect($urutJenis)->mapWithKeys(fn ($j) => [$j => (int) $destinasi->where('rincian', $j)->sum('jumlah')])->filter();
        $perKlasifikasi = collect(['Rintisan', 'Berkembang', 'Maju', 'Mandiri'])->mapWithKeys(fn ($k) => [$k => (int) $desa->where('rincian', $k)->sum('jumlah')]);
        $destWilayah = $destinasi->groupBy('nama_wilayah')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'jenis' => collect($urutJenis)->mapWithKeys(fn ($j) => [$j => (int) $g->where('rincian', $j)->sum('jumlah')]), 'total' => (int) $g->sum('jumlah'),
        ])->sortByDesc('total')->values();
        $kpi = [
            'destinasi' => (int) $destinasi->sum('jumlah'),
            'desa' => (int) $desa->sum('jumlah'),
            'desa_maju' => (int) $desa->whereIn('rincian', ['Maju', 'Mandiri'])->sum('jumlah'),
            'kamar' => (int) $hotel->sum('jumlah_kamar'),
            'hotel' => (int) $hotel->sum('jumlah_usaha'),
        ];

        $insight = [];
        if ($tpkBintang !== null) {
            $tpkMaks = collect($grafikTpk['Bintang'])->filter(fn ($v) => $v !== null);
            $insight[] = ['bi-building-fill', '#0a4b78', "Rata-rata tingkat penghunian kamar (TPK) hotel bintang tahun {$tahun} sebesar <b>" . self::angka($tpkBintang, 2) . '%</b>'
                . ($tpkNon !== null ? ', hotel nonbintang ' . self::angka($tpkNon, 2) . '%.' : '.')
                . ' Hunian tertinggi pada <b>' . self::BULAN[$tpkMaks->search($tpkMaks->max()) + 1] . '</b> (' . self::angka($tpkMaks->max(), 2) . '%).'];
        }
        if ($lamaDom !== null) {
            $insight[] = ['bi-moon-stars-fill', '#7c3aed', "Tamu domestik hotel bintang rata-rata menginap <b>" . self::angka($lamaDom, 2) . ' malam</b>'
                . ($lamaAsing !== null ? ', tamu asing ' . self::angka($lamaAsing, 2) . ' malam.' : '.')];
        }
        if ($hotel->isNotEmpty() && $kpi['kamar'] > 0) {
            $h1 = $hotel->first();
            $insight[] = ['bi-geo-alt-fill', '#0f766e', "Kamar hotel bintang ({$tahunHotel}) paling banyak ada di <b>" . e($h1->nama_wilayah) . '</b>, yaitu '
                . self::angka(self::persen($h1->jumlah_kamar, $kpi['kamar']), 1) . '% dari ' . self::angka($kpi['kamar']) . ' kamar se-Aceh.'];
        }
        if ($kpi['destinasi'] > 0) {
            $insight[] = ['bi-tree-fill', '#16a34a', 'Jenis destinasi terbanyak adalah <b>wisata ' . e(strtolower($perJenis->sortDesc()->keys()->first())) . '</b> ('
                . self::angka(self::persen($perJenis->max(), $kpi['destinasi']), 1) . '%). ' . self::angka($kpi['desa_maju']) . ' dari ' . self::angka($kpi['desa'])
                . ' desa wisata sudah berklasifikasi maju atau mandiri.'];
        }

        return view('Pariwisata.destinasi', compact('daftarTahun', 'tahun', 'grafikTpk', 'grafikLama', 'tpkBintang', 'tpkNon', 'lamaDom', 'lamaAsing',
            'trenTpk', 'tahunHotel', 'hotel', 'perJenis', 'perKlasifikasi', 'destWilayah', 'kpi', 'insight'));
    }

    // ---------------------------------------------------------------
    // 4. KEBUDAYAAN
    // ---------------------------------------------------------------
    public function kebudayaan(Request $request)
    {
        // Cagar budaya, WBTb, dan sanggar adalah daftar (stok), tidak difilter tahun.
        $cb = $this->cagarBudaya();
        $urutKategori = ['Benda', 'Bangunan', 'Struktur', 'Situs', 'Kawasan'];
        $cagar = [
            'total' => (int) $cb->sum('jumlah'),
            'nasional' => (int) $cb->where('peringkat', 'Nasional')->sum('jumlah'),
            'ditetapkan' => (int) $cb->where('status_penetapan', 'Ditetapkan')->sum('jumlah'),
            'kategori' => collect($urutKategori)->mapWithKeys(fn ($k) => [$k => (int) $cb->where('kategori', $k)->sum('jumlah')])->filter(),
            'wilayah' => $cb->groupBy(fn ($x) => $x->nama_wilayah ?? 'Tidak diketahui')->map(fn ($g) => (int) $g->sum('jumlah'))->sortDesc(),
        ];

        $wb = $this->db()->table('dwh.v_pariwisata_wbtb')->orderBy('tahun_penetapan')->get();
        $urutDomain = ['Seni Pertunjukan', 'Tradisi dan Ekspresi Lisan', 'Adat Istiadat, Ritus, dan Perayaan',
            'Keterampilan dan Kemahiran Kerajinan Tradisional', 'Pengetahuan dan Kebiasaan mengenai Alam Semesta', 'Belum Diketahui'];
        $wbtb = [
            'total' => (int) $wb->sum('jumlah'),
            'domain' => collect($urutDomain)->mapWithKeys(fn ($d) => [$d => (int) $wb->where('domain', $d)->sum('jumlah')])->filter(),
            'tahun' => $wb->groupBy('tahun_penetapan')->map(fn ($g) => (int) $g->sum('jumlah')),
            'tahun_akhir' => (int) $wb->max('tahun_penetapan'),
        ];
        $wbtb['akhir'] = (int) ($wbtb['tahun'][$wbtb['tahun_akhir']] ?? 0);

        $sg = $this->db()->table('dwh.v_pariwisata_sanggar')->get();
        $sanggar = [
            'total' => (int) $sg->sum('jumlah'),
            'bidang' => $sg->groupBy('bidang_seni')->map(fn ($g) => (int) $g->sum('jumlah'))->sortDesc(),
            'wilayah' => $sg->groupBy('nama_wilayah')->map(fn ($g) => (int) $g->sum('jumlah'))->sortDesc(),
        ];

        $ms = $this->db()->table('dwh.v_pariwisata_museum')->get();
        $daftarTahun = $ms->pluck('tahun')->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $grafikMuseum = $ms->where('tahun', $tahun)->groupBy('nama_museum')->map(function ($g) {
            $x = $g->keyBy('bulan');

            return collect(range(1, 12))->map(fn ($b) => isset($x[$b]) ? (int) $x[$b]->jumlah_pengunjung : null)->all();
        });
        $museum = [
            'total' => (int) $ms->where('tahun', $tahun)->sum('jumlah_pengunjung'),
            'lalu' => (int) $ms->where('tahun', $tahun - 1)->sum('jumlah_pengunjung'),
            'per' => $ms->where('tahun', $tahun)->groupBy('nama_museum')->map(fn ($g) => (int) $g->sum('jumlah_pengunjung'))->sortDesc(),
        ];
        $museum['pertumbuhan'] = $museum['lalu'] > 0 ? self::persen($museum['total'] - $museum['lalu'], $museum['lalu']) : null;
        $rasio = self::indikatorTerbaru($this->capaian(), 'IK10');

        $insight = [];
        if ($wbtb['total'] > 0) {
            $insight[] = ['bi-music-note-beamed', '#7c3aed', 'Sejak 2013, <b>' . self::angka($wbtb['total']) . ' karya budaya Aceh</b> ditetapkan sebagai Warisan Budaya Takbenda Indonesia. '
                . "Tahun {$wbtb['tahun_akhir']} saja bertambah <b>{$wbtb['akhir']} karya</b>."];
            $insight[] = ['bi-mask', '#db2777', 'Domain terbanyak adalah <b>' . e(strtolower($wbtb['domain']->sortDesc()->keys()->first())) . '</b> ('
                . self::angka($wbtb['domain']->max()) . ' karya).'];
        }
        if ($cagar['total'] > 0) {
            $insight[] = ['bi-bank', '#d4a017', '<b>' . self::angka($cagar['total']) . ' cagar budaya</b> tercatat, ' . self::angka($cagar['nasional'])
                . ' berperingkat nasional. Terbanyak berada di <b>' . e($cagar['wilayah']->keys()->first()) . '</b>.'];
        }
        if ($museum['total'] > 0) {
            $insight[] = ['bi-building', '#0a4b78', "Museum UPTD Disbudpar dikunjungi <b>" . self::angka($museum['total']) . " orang</b> pada {$tahun}"
                . ($museum['pertumbuhan'] !== null ? ', ' . self::teksPertumbuhan($museum['pertumbuhan']) . ' dari tahun sebelumnya' : '') . '. '
                . e($museum['per']->keys()->first()) . ' menjadi yang paling ramai.'];
        }
        if ($rasio) {
            $insight[] = ['bi-clipboard-data', '#0f766e', "Rasio jumlah pengunjung museum (indikator kinerja Disbudpar) tahun {$rasio->tahun}: <b>" . self::angka($rasio->realisasi, 2) . '</b>'
                . ($rasio->target !== null ? ' dari target ' . self::angka($rasio->target, 1) . '.' : '.')];
        }
        if ($sanggar['total'] > 0) {
            $insight[] = ['bi-people-fill', '#0891b2', '<b>' . self::angka($sanggar['total']) . ' sanggar seni</b> tercatat, terbanyak di bidang <b>'
                . e(strtolower($sanggar['bidang']->keys()->first())) . '</b>.'];
        }

        return view('Pariwisata.kebudayaan', compact('cagar', 'wbtb', 'sanggar', 'daftarTahun', 'tahun', 'grafikMuseum', 'museum', 'rasio', 'insight'));
    }

    // ---------------------------------------------------------------
    // 5. EKONOMI KREATIF
    // ---------------------------------------------------------------
    public function ekraf(Request $request)
    {
        $daftarTahun = $this->tahunEkraf();
        $tahun = $this->pilihTahun($request, $daftarTahun);
        $ek = $this->db()->table('dwh.v_pariwisata_ekraf')->where('tahun', $tahun)->get();
        $ekLalu = $this->db()->table('dwh.v_pariwisata_ekraf')->where('tahun', $tahun - 1)->sum('jumlah_usaha');
        $perSubsektor = $ek->groupBy('nama_subsektor')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'usaha' => (int) $g->sum('jumlah_usaha'), 'tenaga_kerja' => (int) $g->sum('jumlah_tenaga_kerja'),
        ])->sortByDesc('usaha')->values();
        $perWilayah = $ek->groupBy('nama_wilayah')->map(fn ($g, $k) => (object) [
            'nama' => $k, 'usaha' => (int) $g->sum('jumlah_usaha'), 'tenaga_kerja' => (int) $g->sum('jumlah_tenaga_kerja'),
        ])->sortByDesc('usaha')->values();
        $trenEkraf = $this->db()->table('dwh.v_pariwisata_ekraf')->select('tahun', DB::raw('SUM(jumlah_usaha) AS usaha'), DB::raw('SUM(jumlah_tenaga_kerja) AS tenaga_kerja'))
            ->groupBy('tahun')->orderBy('tahun')->get();

        $kpi = ['usaha' => (int) $ek->sum('jumlah_usaha'), 'tenaga_kerja' => (int) $ek->sum('jumlah_tenaga_kerja')];
        $kpi['tk_per_usaha'] = $kpi['usaha'] > 0 ? $kpi['tenaga_kerja'] / $kpi['usaha'] : 0;
        $kpi['pertumbuhan'] = $ekLalu > 0 ? self::persen($kpi['usaha'] - $ekLalu, $ekLalu) : null;
        $kpi['top'] = $perSubsektor->first();
        $kpi['porsi_top'] = $kpi['top'] ? self::persen($kpi['top']->usaha, $kpi['usaha']) : 0;

        $insight = [];
        if ($kpi['usaha'] > 0) {
            $insight[] = ['bi-palette-fill', '#7c3aed', "Tahun {$tahun} ada <b>" . self::angka($kpi['usaha']) . ' usaha ekonomi kreatif</b> yang menyerap '
                . self::angka($kpi['tenaga_kerja']) . ' tenaga kerja' . ($kpi['pertumbuhan'] !== null ? ', ' . self::teksPertumbuhan($kpi['pertumbuhan']) . ' dibanding tahun sebelumnya.' : '.')];
            $tiga = $perSubsektor->take(3);
            $insight[] = ['bi-basket2-fill', '#dc2626', 'Tiga subsektor terbesar (<b>' . e($tiga->pluck('nama')->implode(', ')) . '</b>) mencakup '
                . self::angka(self::persen($tiga->sum('usaha'), $kpi['usaha']), 1) . '% usaha ekraf.'];
            $padat = $perSubsektor->sortByDesc(fn ($x) => $x->usaha > 0 ? $x->tenaga_kerja / $x->usaha : 0)->first();
            $insight[] = ['bi-person-workspace', '#0891b2', 'Subsektor paling padat karya: <b>' . e($padat->nama) . '</b>, rata-rata '
                . self::angka($padat->tenaga_kerja / max(1, $padat->usaha), 1) . ' tenaga kerja per usaha.'];
            $w1 = $perWilayah->first();
            $insight[] = ['bi-geo-alt-fill', '#0f766e', 'Daerah dengan usaha ekraf terbanyak: <b>' . e($w1->nama) . '</b> ('
                . self::angka(self::persen($w1->usaha, $kpi['usaha']), 1) . '% dari seluruh usaha).'];
        }

        return view('Pariwisata.ekraf', compact('daftarTahun', 'tahun', 'perSubsektor', 'perWilayah', 'trenEkraf', 'kpi', 'insight'));
    }
}

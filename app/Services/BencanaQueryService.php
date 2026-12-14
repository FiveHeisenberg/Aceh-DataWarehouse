<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BencanaQueryService
{
    private $db;

    public function __construct()
    {
        $this->db = DB::connection('mysql');
    }

    private ?array $selection = null;
    private array $facts = [];
    private ?string $selectedRegion = null;

    public function selectEvents(array $input): array
    {
        $this->selection = null;
        $this->facts = [];
        $events = collect($this->daftarKejadian())->map(function ($event) {
            $event['tahun'] = substr($event['tanggal'], 0, 4);

            return $event;
        });
        $options = [];
        $active = [];
        foreach (['tahun', 'wilayah', 'jenis', 'keparahan', 'status'] as $field) {
            $options[$field] = match ($field) {
                'tahun' => $events->pluck($field)->unique()->sortDesc()->values()->all(),
                'wilayah' => $this->getAllWilayah(),
                default => $events->pluck($field)->filter()->unique()->sort()->values()->all(),
            };
            if (isset($input[$field]) && in_array($input[$field], $options[$field], true)) {
                $active[$field] = $input[$field];
            }
        }
        $selected = $events;
        foreach ($active as $field => $value) {
            $selected = $selected->whereStrict($field, $value);
        }
        $this->selection = $selected->values()->all();
        $this->selectedRegion = $active['wilayah'] ?? null;
        $years = isset($active['tahun']) ? [(int) $active['tahun']] : array_reverse(array_map('intval', $options['tahun']));

        return compact('options', 'active', 'years') + ['count' => $selected->count()];
    }

    /**
     * Parse lokasi text ke nama kabupaten/kota untuk peta GeoJSON
     */
    private function parseWilayah(string $lokasi): string
    {
        $kab = trim(explode(',', $lokasi)[0]);

        // Normalisasi nama yang berbeda dengan GeoJSON
        $map = [
            'Banda Aceh' => 'Kota Banda Aceh',
        ];

        return $map[$kab] ?? $kab;
    }

    /**
     * Daftar 23 kabupaten/kota Aceh dari GeoJSON
     */
    public function getAllWilayah(): array
    {
        return [
            'Aceh Barat', 'Aceh Barat Daya', 'Aceh Besar', 'Aceh Jaya',
            'Aceh Selatan', 'Aceh Singkil', 'Aceh Tamiang', 'Aceh Tengah',
            'Aceh Tenggara', 'Aceh Timur', 'Aceh Utara', 'Bener Meriah',
            'Bireuen', 'Gayo Lues', 'Kota Banda Aceh', 'Kota Langsa',
            'Kota Lhokseumawe', 'Kota Sabang', 'Kota Subulussalam',
            'Nagan Raya', 'Pidie', 'Pidie Jaya', 'Simeulue',
        ];
    }

    /**
     * Kejadian per tahun
     */
    public function kejadianPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.dim_bencana as b')
            ->join('dwh.dim_waktu as w', function ($j) {
                $j->whereRaw('DATE(b.tanggal_kejadian) = w.tanggal');
            })
            ->whereIn('w.tahun', $tahunList)
            ->select('w.tahun', $this->db->raw('COUNT(DISTINCT b.bencana_key) as jumlah'))
            ->groupBy('w.tahun')
            ->pluck('jumlah', 'tahun')
            ->all();

        return array_map('intval', $rows);
    }

    /**
     * Kejadian per wilayah (agregat choropleth peta)
     */
    public function kejadianPerWilayah(?int $tahun = null): array
    {
        $query = $this->db->table('dwh.dim_bencana as b');

        if ($tahun) {
            $query->join('dwh.dim_waktu as w', function ($j) {
                $j->whereRaw('DATE(b.tanggal_kejadian) = w.tanggal');
            })->where('w.tahun', $tahun);
        }

        $rows = $query->select('b.lokasi', $this->db->raw('COUNT(*) as jumlah'))
            ->groupBy('b.lokasi')
            ->get();

        $result = [];
        foreach ($rows as $r) {
            $wilayah = $this->parseWilayah($r->lokasi);
            $result[$wilayah] = ($result[$wilayah] ?? 0) + (int) $r->jumlah;
        }

        // Tambahkan wilayah tanpa kejadian (nilai 0, bukan NULL)
        foreach ($this->getAllWilayah() as $w) {
            if (! isset($result[$w])) {
                $result[$w] = 0;
            }
        }

        return $result;
    }

    /**
     * Total korban meninggal per tahun
     */
    public function korbanMeninggalPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_korban as k')
            ->join('dwh.dim_waktu as w', 'k.waktu_key', '=', 'w.waktu_key')
            ->whereIn('w.tahun', $tahunList)
            ->where('k.jenis_korban', 'meninggal')
            ->select('w.tahun', $this->db->raw('SUM(k.jumlah_korban) as total'))
            ->groupBy('w.tahun')
            ->pluck('total', 'tahun')
            ->all();

        return array_map('intval', $rows);
    }

    /**
     * Total korban mengungsi per tahun
     */
    public function korbanMengungsiPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_korban as k')
            ->join('dwh.dim_waktu as w', 'k.waktu_key', '=', 'w.waktu_key')
            ->whereIn('w.tahun', $tahunList)
            ->where('k.jenis_korban', 'mengungsi')
            ->select('w.tahun', $this->db->raw('SUM(k.jumlah_korban) as total'))
            ->groupBy('w.tahun')
            ->pluck('total', 'tahun')
            ->all();

        return array_map('intval', $rows);
    }

    /**
     * Total unit kerusakan per tahun
     */
    public function unitKerusakanPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_kerusakan as k')
            ->join('dwh.dim_waktu as w', 'k.waktu_key', '=', 'w.waktu_key')
            ->whereIn('w.tahun', $tahunList)
            ->select('w.tahun', $this->db->raw('SUM(k.jumlah_unit) as total'))
            ->groupBy('w.tahun')
            ->pluck('total', 'tahun')
            ->all();

        return array_map('intval', $rows);
    }

    /**
     * Total estimasi kerugian per tahun (dalam rupiah)
     */
    public function estimasiKerugianPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_kerusakan as k')
            ->join('dwh.dim_waktu as w', 'k.waktu_key', '=', 'w.waktu_key')
            ->whereIn('w.tahun', $tahunList)
            ->select('w.tahun', $this->db->raw('SUM(k.estimasi_kerugian_rupiah) as total'))
            ->groupBy('w.tahun')
            ->pluck('total', 'tahun')
            ->all();

        return array_map('floatval', $rows);
    }

    /**
     * Status tanggap kejadian (per posisi data terakhir)
     */
    public function statusTanggap(?int $tahun = null): array
    {
        $query = $this->db->table('dwh.dim_bencana as b');

        if ($tahun) {
            $query->join('dwh.dim_waktu as w', function ($j) {
                $j->whereRaw('DATE(b.tanggal_kejadian) = w.tanggal');
            })->where('w.tahun', $tahun);
        }

        $rows = $query->select('b.status_tanggap', $this->db->raw('COUNT(*) as jumlah'))
            ->groupBy('b.status_tanggap')
            ->get();

        $result = [];
        foreach ($rows as $r) {
            $result[$r->status_tanggap] = (int) $r->jumlah;
        }

        return $result;
    }

    /**
     * Kejadian per jenis per tahun
     */
    public function kejadianPerJenisTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.dim_bencana as b')
            ->join('dwh.dim_waktu as w', function ($j) {
                $j->whereRaw('DATE(b.tanggal_kejadian) = w.tanggal');
            })
            ->whereIn('w.tahun', $tahunList)
            ->select('b.jenis_bencana', 'w.tahun', $this->db->raw('COUNT(*) as jumlah'))
            ->groupBy('b.jenis_bencana', 'w.tahun')
            ->get();

        $result = [];
        foreach ($rows as $r) {
            if (! isset($result[$r->jenis_bencana])) {
                $result[$r->jenis_bencana] = [];
            }
            $result[$r->jenis_bencana][$r->tahun] = (int) $r->jumlah;
        }

        return $result;
    }

    /**
     * Daftar kejadian dengan ringkasan korban, kerusakan, bantuan
     */
    public function daftarKejadian(?int $tahun = null): array
    {
        if ($this->selection !== null) {
            return $tahun === null ? $this->selection : array_values(array_filter(
                $this->selection, fn ($event) => (int) $event['tahun'] === $tahun
            ));
        }

        $query = $this->db->table('dwh.dim_bencana as b');

        if ($tahun) {
            $query->whereYear('b.tanggal_kejadian', $tahun);
        }

        $kejadian = $query->select(
            'b.bencana_key',
            'b.id_bencana',
            'b.jenis_bencana',
            'b.lokasi',
            'b.tanggal_kejadian',
            'b.tingkat_keparahan',
            'b.status_tanggap',
            'b.deskripsi_kejadian'
        )
            ->orderBy('b.tanggal_kejadian', 'desc')
            ->get();

        $result = [];
        foreach ($kejadian as $k) {
            $result[] = [
                'id' => (int) $k->id_bencana,
                'bencana_key' => (int) $k->bencana_key,
                'jenis' => $k->jenis_bencana,
                'lokasi' => $k->lokasi,
                'wilayah' => $this->parseWilayah($k->lokasi),
                'tanggal' => $k->tanggal_kejadian,
                'keparahan' => $k->tingkat_keparahan,
                'status' => $k->status_tanggap,
                'deskripsi' => $k->deskripsi_kejadian,
            ];
        }

        return $result;
    }

    /**
     * Agregat korban per kejadian
     */
    public function korbanPerKejadian(array $bencanaKeys): array
    {
        $rows = $this->db->table('dwh.fact_korban')
            ->whereIn('bencana_key', $bencanaKeys)
            ->select(
                'bencana_key',
                'jenis_korban',
                $this->db->raw('SUM(jumlah_korban) as total')
            )
            ->groupBy('bencana_key', 'jenis_korban')
            ->get();

        $result = [];
        foreach ($rows as $r) {
            $key = (int) $r->bencana_key;
            if (! isset($result[$key])) {
                $result[$key] = [];
            }
            $result[$key][$r->jenis_korban] = (int) $r->total;
        }

        return $result;
    }

    /**
     * Agregat kerusakan per kejadian
     */
    public function kerusakanPerKejadian(array $bencanaKeys): array
    {
        $rows = $this->db->table('dwh.fact_kerusakan')
            ->whereIn('bencana_key', $bencanaKeys)
            ->select(
                'bencana_key',
                $this->db->raw('SUM(jumlah_unit) as total_unit'),
                $this->db->raw('SUM(estimasi_kerugian_rupiah) as total_kerugian')
            )
            ->groupBy('bencana_key')
            ->get();

        $result = [];
        foreach ($rows as $r) {
            $result[(int) $r->bencana_key] = [
                'unit' => (int) $r->total_unit,
                'kerugian' => (float) $r->total_kerugian,
            ];
        }

        return $result;
    }

    /**
     * Jumlah catatan bantuan per kejadian
     */
    public function bantuanPerKejadian(array $bencanaKeys): array
    {
        $rows = $this->db->table('dwh.fact_bantuan')
            ->whereIn('bencana_key', $bencanaKeys)
            ->select('bencana_key', $this->db->raw('COUNT(*) as jumlah'))
            ->groupBy('bencana_key')
            ->pluck('jumlah', 'bencana_key')
            ->all();

        return array_map('intval', $rows);
    }

    /**
     * Anggaran total rehabilitasi per tahun
     */
    public function anggaranRehabilitasiPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_rehabilitasi as r')
            ->join('dwh.dim_bencana as b', 'r.bencana_key', '=', 'b.bencana_key')
            ->whereIn($this->db->raw('YEAR(b.tanggal_kejadian)'), $tahunList)
            ->selectRaw('YEAR(b.tanggal_kejadian) as tahun, SUM(r.anggaran_rupiah) as total')
            ->groupByRaw('YEAR(b.tanggal_kejadian)')

            ->pluck('total', 'tahun')
            ->all();

        return array_map('floatval', $rows);
    }

    /**
     * Anggaran total rekonstruksi per tahun
     */
    public function anggaranRekonstruksiPerTahun(array $tahunList): array
    {
        $rows = $this->db->table('dwh.fact_rekonstruksi as r')
            ->join('dwh.dim_bencana as b', 'r.bencana_key', '=', 'b.bencana_key')
            ->whereIn($this->db->raw('YEAR(b.tanggal_kejadian)'), $tahunList)
            ->selectRaw('YEAR(b.tanggal_kejadian) as tahun, SUM(r.anggaran_rupiah) as total')
            ->groupByRaw('YEAR(b.tanggal_kejadian)')

            ->pluck('total', 'tahun')
            ->all();

        return array_map('floatval', $rows);
    }

    public function tableRows(string $table): array
    {
        $query = $this->db->table('dwh.'.$table);
        if ($this->selection !== null && str_starts_with($table, 'fact_')) {
            $query->whereIn('bencana_key', array_column($this->selection, 'bencana_key'));
        }

        return $this->facts[$table] ??= $query->get()->map(fn ($row) => (array) $row)->all();
    }

    public function queryBuilder()
    {
        return $this->db;
    }

    public function wilayahSummary(): array
    {
        $events = $this->daftarKejadian();
        $keys = array_column($events, 'bencana_key');
        $victims = $this->korbanPerKejadian($keys);
        $damages = $this->kerusakanPerKejadian($keys);
        $result = [];
        foreach ($this->selectedRegion ? [$this->selectedRegion] : $this->getAllWilayah() as $wilayah) {
            $result[$wilayah] = ['nama' => $wilayah, 'kejadian' => 0, 'meninggal' => 0, 'mengungsi' => 0, 'unit' => 0, 'kerugian' => 0, 'terakhir' => null];
        }
        foreach ($events as $event) {
            $wilayah = $event['wilayah'];
            if (! isset($result[$wilayah])) {
                continue;
            }
            $key = $event['bencana_key'];
            $result[$wilayah]['kejadian']++;
            $result[$wilayah]['meninggal'] += $victims[$key]['meninggal'] ?? 0;
            $result[$wilayah]['mengungsi'] += $victims[$key]['mengungsi'] ?? 0;
            $result[$wilayah]['unit'] += $damages[$key]['unit'] ?? 0;
            $result[$wilayah]['kerugian'] += $damages[$key]['kerugian'] ?? 0;
            if (! $result[$wilayah]['terakhir'] || $event['tanggal'] > $result[$wilayah]['terakhir']) {
                $result[$wilayah]['terakhir'] = $event['tanggal'];
            }
        }

        return array_values($result);
    }

    public function eventRows(): array
    {
        $events = $this->daftarKejadian();
        $keys = array_column($events, 'bencana_key');
        $victims = $this->korbanPerKejadian($keys);
        $damages = $this->kerusakanPerKejadian($keys);
        $aid = $this->bantuanPerKejadian($keys);

        return array_map(function ($event) use ($victims, $damages, $aid) {
            $key = $event['bencana_key'];
            $v = $victims[$key] ?? [];
            $d = $damages[$key] ?? [];

            return [
                'id' => $event['id'], 'wilayah' => $event['wilayah'], 'tanggal' => $event['tanggal'],
                'nama' => ucfirst($event['jenis']).' '.$event['wilayah'], 'jenis' => $event['jenis'],
                'lokasi' => $event['lokasi'], 'keparahan' => ucfirst($event['keparahan']), 'status' => ucfirst($event['status']),
                'korban' => ($v['meninggal'] ?? 0).' · '.(($v['luka berat'] ?? 0) + ($v['luka ringan'] ?? 0)).' · '.($v['hilang'] ?? 0).' · '.($v['mengungsi'] ?? 0),
                'unit' => (string) ($d['unit'] ?? 0), 'kerugian' => $d['kerugian'] ?? 0, 'bantuan' => $aid[$key] ?? 0,
            ];
        }, $events);
    }

    /**
     * Detail satu kejadian
     */
    public function detailKejadian(int $idBencana): ?array
    {
        $kejadian = $this->db->table('dwh.dim_bencana')
            ->where('id_bencana', $idBencana)
            ->first();

        if (! $kejadian) {
            return null;
        }

        return [
            'id' => (int) $kejadian->id_bencana,
            'bencana_key' => (int) $kejadian->bencana_key,
            'jenis' => $kejadian->jenis_bencana,
            'lokasi' => $kejadian->lokasi,
            'wilayah' => $this->parseWilayah($kejadian->lokasi),
            'tanggal' => $kejadian->tanggal_kejadian,
            'keparahan' => $kejadian->tingkat_keparahan,
            'status' => $kejadian->status_tanggap,
            'deskripsi' => $kejadian->deskripsi_kejadian,
        ];
    }

    /**
     * Korban detail per jenis untuk satu kejadian
     */
    public function korbanDetail(int $bencanaKey): array
    {
        return $this->db->table('dwh.fact_korban')
            ->where('bencana_key', $bencanaKey)
            ->select('jenis_korban', 'jumlah_korban', 'keterangan')
            ->orderBy('id_korban')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

    }

    /**
     * Kerusakan detail per objek untuk satu kejadian
     */
    public function kerusakanDetail(int $bencanaKey): array
    {
        return $this->db->table('dwh.fact_kerusakan')
            ->where('bencana_key', $bencanaKey)
            ->select(
                'jenis_objek',
                'tingkat_kerusakan',
                'jumlah_unit',
                'lokasi_kerusakan',
                'estimasi_kerugian_rupiah'
            )
            ->get()
            ->map(fn ($r) => [
                'objek' => $r->jenis_objek,
                'tingkat' => $r->tingkat_kerusakan,
                'lokasi' => $r->lokasi_kerusakan,
                'unit' => (int) $r->jumlah_unit,
                'kerugian' => (float) $r->estimasi_kerugian_rupiah,
            ])
            ->all();
    }

    /**
     * Bantuan detail untuk satu kejadian
     */
    public function bantuanDetail(int $bencanaKey): array
    {
        return $this->db->table('dwh.fact_bantuan')
            ->leftJoin('dwh.dim_waktu as w', 'fact_bantuan.waktu_key', '=', 'w.waktu_key')
            ->orderBy('w.tanggal')
            ->where('bencana_key', $bencanaKey)
            ->select(
                'w.tanggal', 'jenis_bantuan',
                'sumber_bantuan',
                'jumlah_bantuan',
                'satuan',
                'penerima_bantuan',
                'lokasi_distribusi'
            )
            ->get()
            ->map(fn ($r) => [
                'tanggal' => $r->tanggal, 'jenis' => $r->jenis_bantuan,
                'sumber' => $r->sumber_bantuan,
                'jumlah' => $r->jumlah_bantuan,
                'satuan' => $r->satuan,
                'penerima' => $r->penerima_bantuan,
                'lokasi' => $r->lokasi_distribusi,
            ])
            ->all();
    }

    /**
     * Rehabilitasi untuk satu kejadian
     */
    public function rehabilitasiDetail(int $bencanaKey): array
    {
        return $this->db->table('dwh.fact_rehabilitasi')
            ->where('bencana_key', $bencanaKey)
            ->select(
                'jenis_rehabilitasi', 'tanggal_mulai', 'lokasi', 'sumber_dana',
                'status_pelaksanaan',
                'persentase_penyelesaian',
                'anggaran_rupiah'
            )
            ->get()
            ->map(fn ($r) => [
                'tanggal_mulai' => $r->tanggal_mulai,
                'lokasi' => $r->lokasi,
                'sumber_dana' => $r->sumber_dana,
                'jenis' => $r->jenis_rehabilitasi,
                'status' => $r->status_pelaksanaan,
                'persen' => (int) $r->persentase_penyelesaian,
                'anggaran' => (float) $r->anggaran_rupiah,
            ])
            ->all();
    }

    /**
     * Rekonstruksi untuk satu kejadian
     */
    public function rekonstruksiDetail(int $bencanaKey): array
    {
        return $this->db->table('dwh.fact_rekonstruksi')
            ->where('bencana_key', $bencanaKey)
            ->select(
                'nama_proyek', 'tanggal_mulai', 'tanggal_target_selesai', 'kontraktor_pelaksana',
                'jenis_pembangunan',
                'status_proyek',
                'persentase_penyelesaian',
                'anggaran_rupiah'
            )
            ->get()
            ->map(fn ($r) => [
                'tanggal_mulai' => $r->tanggal_mulai,
                'tanggal_target_selesai' => $r->tanggal_target_selesai,
                'kontraktor_pelaksana' => $r->kontraktor_pelaksana,
                'nama' => $r->nama_proyek,
                'jenis' => $r->jenis_pembangunan,
                'status' => $r->status_proyek,
                'persen' => (int) $r->persentase_penyelesaian,
                'anggaran' => (float) $r->anggaran_rupiah,
            ])
            ->all();
    }
}

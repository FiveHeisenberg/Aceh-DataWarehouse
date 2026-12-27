<?php

namespace App\Http\Controllers\KetangguhanBencana;

use App\Http\Controllers\Controller;
use App\Services\BencanaQueryService;

class KetangguhanBencanaController extends Controller
{
    private $query;

    public function __construct(BencanaQueryService $query)
    {
        $this->query = $query;
    }

    private function quality(string ...$tables): array
    {
        return array_map(function ($table) {
            $stats = $this->query->queryBuilder()->table('dwh.'.$table)
                ->selectRaw('MAX(waktu_load) latest, COUNT(*) total')->first();

            return [
                'sumber' => 'dwh.'.$table,
                'etl' => $stats->latest ? date('d M Y H:i', strtotime($stats->latest)) : '—',
                'status' => $stats->total ? 'Tersedia' : 'Kosong',
                'tone' => $stats->total ? 'done' : 'partial',
                'kelengkapan' => $stats->total.' baris',
                'dampak' => $stats->total ? 'Digunakan dalam perhitungan' : 'Data kosong',
            ];
        }, $tables);
    }

    private function position(string $table = 'dim_bencana'): string
    {
        $date = $this->query->queryBuilder()->table('dwh.'.$table)->max('waktu_load');

        return $date ? date('d M Y', strtotime($date)) : '—';
    }

    private function timeline(array $event, array $aid, array $rehab, array $recon): array
    {
        $start = substr($event['tanggal'], 0, 10);
        $dates = [
            'Kejadian' => $start,
            'Bantuan pertama' => collect($aid)->min('tanggal'),
            'Mulai rehabilitasi' => collect($rehab)->min('tanggal_mulai'),
            'Mulai rekonstruksi' => collect($recon)->min('tanggal_mulai'),
        ];
        $steps = [];
        $cutoff = $this->query->queryBuilder()->table('dwh.dim_bencana')->max('waktu_load');
        asort($dates);
        foreach (array_filter($dates) as $label => $date) {
            $days = date_diff(date_create($start), date_create(substr($date, 0, 10)))->format('%R%a');
            $steps[] = [
                'label' => $label.($date > $cutoff ? ' (rencana)' : ''),
                'tanggal' => date('d M Y', strtotime($date)),
                'jeda' => $label === 'Kejadian' ? '—' : $days.' hari',
            ];
        }

        return $steps;
    }

    private function recovery(): array
    {
        $events = collect($this->query->daftarKejadian());
        $rehab = collect($this->query->tableRows('fact_rehabilitasi'))->groupBy('bencana_key');
        $recon = collect($this->query->tableRows('fact_rekonstruksi'))->groupBy('bencana_key');
        $damage = $this->query->kerusakanPerKejadian($events->pluck('bencana_key')->all());
        $years = [];
        $ratios = [];
        foreach ($events->groupBy(fn ($e) => substr($e['tanggal'], 0, 4))->sortKeys() as $year => $group) {
            $keys = $group->pluck('bencana_key')->all();
            $activities = $rehab->only($keys)->collapse();
            $projects = $recon->only($keys)->collapse();
            $finished = $projects->where('status_proyek', 'selesai');
            $dated = $finished->whereNotNull('tanggal_target_selesai')->whereNotNull('tanggal_selesai_aktual');
            $years[$year] = [
                'rehab' => $activities->count() ? 100 * $activities->where('status_pelaksanaan', 'selesai')->count() / $activities->count() : null,
                'progress' => $activities->avg('persentase_penyelesaian'),
                'recon' => $projects->count() ? 100 * $finished->count() / $projects->count() : null,
                'timely' => $dated->count() ? 100 * $dated->filter(fn ($r) => $r['tanggal_selesai_aktual'] <= $r['tanggal_target_selesai'])->count() / $dated->count() : null,
            ];
        }
        foreach ($events as $event) {
            $key = $event['bencana_key'];
            $loss = $damage[$key]['kerugian'] ?? null;
            $budgets = collect($rehab->get($key))->merge($recon->get($key, []))->pluck('anggaran_rupiah')->filter(fn ($v) => $v !== null);
            if ($loss > 0 && $budgets->isNotEmpty()) {
                $ratios[ucfirst($event['jenis']).' · '.$event['wilayah'].' · '.$event['id']] = 100 * $budgets->sum() / $loss;
            }
        }
        arsort($ratios);

        return compact('years', 'ratios');
    }

    private function previous(array $values): array
    {
        return array_merge(array_fill(0, 4, null), array_slice($values, 0, -4));
    }

    private function quarters(array $years): array
    {
        $labels = [];
        foreach (range(min($years), max($years)) as $year) {
            foreach (range(1, 4) as $quarter) {
                $labels[] = "Q{$quarter} ".substr($year, -2);
            }
        }

        return $labels;
    }

    private function indicators(array $events, array $victims, array $damage, array $years, bool $overview): array
    {
        $totals = array_fill_keys($years, array_fill_keys(['events', 'emergency', 'deaths', 'displaced', 'units', 'loss', 'budget'], 0));
        $eventYears = [];
        foreach ($events as $event) {
            $key = $event['bencana_key'];
            $year = $eventYears[$key] = $event['tahun'];
            $totals[$year]['events']++;
            $totals[$year]['emergency'] += (int) ($event['status'] === 'tanggap darurat');
            $totals[$year]['deaths'] += $victims[$key]['meninggal'] ?? 0;
            $totals[$year]['displaced'] += $victims[$key]['mengungsi'] ?? 0;
            $totals[$year]['units'] += $damage[$key]['unit'] ?? 0;
            $totals[$year]['loss'] += $damage[$key]['kerugian'] ?? 0;
        }
        if ($overview) {
            foreach (['fact_rehabilitasi', 'fact_rekonstruksi'] as $table) {
                foreach ($this->query->tableRows($table) as $row) {
                    $totals[$eventYears[$row['bencana_key']]]['budget'] += $row['anggaran_rupiah'];
                }
            }
        }
        $labels = [
            'events' => ['Kejadian', 'bi-calendar-event'],
            'emergency' => ['Tanggap Darurat', 'bi-exclamation-triangle'],
            'deaths' => ['Korban Meninggal', 'bi-person-dash'],
            'displaced' => ['Korban Mengungsi', 'bi-people'],
            'units' => ['Unit Objek Rusak', 'bi-buildings'],
            'loss' => ['Estimasi Kerugian', 'bi-cash-stack'],
            'budget' => ['Anggaran Pemulihan', 'bi-wallet2'],
        ];
        $kpis = $comparison = [];
        $last = max($years);
        foreach ($labels as $key => [$label, $icon]) {
            if (! $overview && in_array($key, ['emergency', 'displaced', 'budget'])) {
                continue;
            }
            $format = static function ($value) use ($key) {
                if (in_array($key, ['loss', 'budget'])) {
                    return $value >= 1e9 ? 'Rp '.number_format($value / 1e9, 1, ',', '.').' M' : 'Rp '.number_format($value, 0, ',', '.');
                }

                return number_format($value, 0, ',', '.');
            };
            $values = array_column($totals, $key);
            $prior = $totals[$last - 1][$key] ?? 0;
            $delta = $prior ? round(100 * ($totals[$last][$key] - $prior) / $prior) : null;
            $tone = $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat');
            $selisih = $delta === null ? '—' : abs($delta).'%';
            if ($key !== 'emergency') {
                $comparison[] = compact('tone', 'selisih') + ['indikator' => $label, 'values' => array_map($format, $values)];
            }
            if ($key !== 'budget') {
                $kpis[] = compact('label', 'icon') + [
                    'value' => $format(array_sum($values)), 'unit' => count($years) === 1 ? 'Tahun '.$last : 'Seluruh periode',
                    'tone' => 'flat', 'delta' => '', 'note' => '',
                ];
            }
        }
        $lossBudgetChart = ['labels' => $years, 'series' => []];
        foreach (['loss' => '#2f4b78', 'budget' => '#3f8fb0'] as $key => $color) {
            $lossBudgetChart['series'][] = [
                'name' => $labels[$key][0], 'color' => $color,
                'data' => array_map(fn ($row) => round($row[$key] / 1e9, 3), array_values($totals)),
            ];
        }

        return compact('kpis', 'comparison', 'lossBudgetChart');
    }

    public function overview()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('dim_bencana')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Overview Bencana']);
        }

        $daftarKejadian = $this->query->daftarKejadian();
        $bencanaKeys = array_column($daftarKejadian, 'bencana_key');
        $korbanMap = $this->query->korbanPerKejadian($bencanaKeys);
        $kerusakanMap = $this->query->kerusakanPerKejadian($bencanaKeys);
        $bantuanMap = $this->query->bantuanPerKejadian($bencanaKeys);
        ['kpis' => $kpis, 'comparison' => $comparison, 'lossBudgetChart' => $lossBudgetChart] =
            $this->indicators($daftarKejadian, $korbanMap, $kerusakanMap, $filters['years'], true);

        // Peta wilayah (agregat kejadian per kabupaten/kota)
        $mapEvents = [];
        $mapLoss = [];
        $mapValues = [];
        foreach ($this->query->wilayahSummary() as $row) {
            $mapEvents[$row['nama']] = $row['kejadian'];
            $mapLoss[$row['nama']] = $row['kerugian'];
            $mapValues[$row['nama']] = $row['meninggal'];
        }

        // Ranking wilayah tertinggi
        arsort($mapValues);
        $ranking = array_slice(array_map(function ($nama, $value) {
            return ['nama' => $nama, 'value' => $value];
        }, array_keys($mapValues), $mapValues), 0, 5);

        // Chart kejadian per triwulan menurut jenis (dari dim_bencana)
        $quarters = $this->quarters($filters['years']);
        $jenisColor = ['gempa bumi' => '#2f4b78', 'banjir' => '#3f8fb0', 'tanah longsor' => '#6b4fa0', 'kebakaran' => '#c07a9b', 'angin puting beliung' => '#94a3b8'];
        $quarterSeries = array_fill_keys(array_keys($jenisColor), array_fill(0, count($quarters), 0));
        foreach ($daftarKejadian as $event) {
            $ts = strtotime($event['tanggal']);
            $idx = (date('Y', $ts) - min($filters['years'])) * 4 + intdiv((int) date('n', $ts) - 1, 3);
            if ($idx < 0 || $idx >= count($quarters)) {
                continue;
            }
            $jenis = strtolower($event['jenis']);
            $jenisColor[$jenis] ??= '#64748b';
            $quarterSeries[$jenis] ??= array_fill(0, count($quarters), 0);
            $quarterSeries[$jenis][$idx]++;
        }
        $series = [];
        foreach ($quarterSeries as $jenis => $data) {
            if (array_sum($data) === 0) {
                continue;
            }
            $series[] = ['name' => ucfirst($jenis), 'color' => $jenisColor[$jenis], 'data' => $data];
        }
        if (! $series) {
            $series[] = ['name' => 'Total', 'color' => '#2f4b78', 'data' => array_fill(0, count($quarters), 0)];
        }
        $totals = array_map(fn ($i) => array_sum(array_column(array_column($series, 'data'), $i)), array_keys($quarters));
        $quarterChart = ['labels' => $quarters, 'series' => $series, 'previous' => $this->previous($totals), 'previousLabel' => 'Tahun sebelumnya'];
        $response = $this->query->queryBuilder()->table('dwh.fact_bantuan as a')
            ->join('dwh.dim_waktu as w', 'a.waktu_key', '=', 'w.waktu_key')
            ->join('dwh.dim_bencana as b', 'a.bencana_key', '=', 'b.bencana_key')
            ->selectRaw('a.bencana_key, MIN(DATEDIFF(w.tanggal, b.tanggal_kejadian)) AS days_waited')
            ->whereIn('a.bencana_key', $bencanaKeys)
            ->whereRaw('w.tanggal >= DATE(b.tanggal_kejadian)')
            ->groupBy('a.bencana_key')->pluck('days_waited', 'bencana_key');

        // Matriks kejadian: baris dari DWH (agregat per kejadian)
        $rehabCount = [];
        foreach ($this->query->tableRows('fact_rehabilitasi') as $row) {
            $key = (int) $row['bencana_key'];
            $rehabCount[$key]['total'] = ($rehabCount[$key]['total'] ?? 0) + 1;
            if (strtolower($row['status_pelaksanaan']) === 'selesai') {
                $rehabCount[$key]['selesai'] = ($rehabCount[$key]['selesai'] ?? 0) + 1;
            }
        }
        $rekonCount = [];
        foreach ($this->query->tableRows('fact_rekonstruksi') as $row) {
            $key = (int) $row['bencana_key'];
            $rekonCount[$key]['total'] = ($rekonCount[$key]['total'] ?? 0) + 1;
            if (strtolower($row['status_proyek']) === 'selesai') {
                $rekonCount[$key]['selesai'] = ($rekonCount[$key]['selesai'] ?? 0) + 1;
            }
        }
        $matrix = [];
        foreach ($daftarKejadian as $event) {
            $key = $event['bencana_key'];
            $korban = $korbanMap[$key] ?? [];
            $rusak = $kerusakanMap[$key] ?? [];
            $bantuan = $bantuanMap[$key] ?? 0;
            $rh = $rehabCount[$key] ?? ['total' => 0, 'selesai' => 0];
            $rk = $rekonCount[$key] ?? ['total' => 0, 'selesai' => 0];
            $matrix[] = [
                'id' => $event['id'],
                'nama' => ucfirst($event['jenis']).' '.$event['wilayah'],
                'jenis' => ucfirst($event['jenis']),
                'tanggal' => date('d M Y', strtotime($event['tanggal'])),
                'korban' => ($korban['meninggal'] ?? 0).' · '.($korban['mengungsi'] ?? 0),
                'kerusakan' => number_format($rusak['unit'] ?? 0, 0, ',', '.').' unit',
                'bantuan' => $bantuan > 0 ? $bantuan.' catatan' : 'Belum ada',
                'rehab' => ($rh['selesai'] ?? 0).'/'.($rh['total'] ?? 0),
                'rehab_tone' => $rh['total'] && ($rh['selesai'] ?? 0) === $rh['total'] ? 'done' : ($rh['total'] ? 'partial' : 'none'),
                'rekon' => ($rk['selesai'] ?? 0).'/'.($rk['total'] ?? 0),
                'rekon_tone' => $rk['total'] && ($rk['selesai'] ?? 0) === $rk['total'] ? 'done' : ($rk['total'] ? 'partial' : 'none'),
                'respons' => isset($response[$key]) ? $response[$key].' hari' : '—',
            ];
        }

        // Keparahan per jenis
        $severityMap = [];
        foreach ($daftarKejadian as $event) {
            $jenis = ucfirst($event['jenis']);
            if (! isset($severityMap[$jenis])) {
                $severityMap[$jenis] = ['jenis' => $jenis, 'ringan' => 0, 'sedang' => 0, 'berat' => 0];
            }
            $sev = strtolower($event['keparahan']);
            if (isset($severityMap[$jenis][$sev])) {
                $severityMap[$jenis][$sev]++;
            }
        }
        $severity = array_values($severityMap);

        // Status tanggap (chips) dari DWH
        $statusRaw = array_count_values(array_column($daftarKejadian, 'status'));
        $statusMeta = ['tanggap darurat' => ['label' => 'Tanggap darurat', 'color' => '#b42318'], 'pemulihan' => ['label' => 'Pemulihan', 'color' => '#d99a2b'], 'selesai' => ['label' => 'Selesai', 'color' => '#2f855a']];
        $statusTotal = array_sum($statusRaw) ?: 1;
        $statusTanggap = [];
        foreach ($statusMeta as $k => $meta) {
            $val = $statusRaw[$k] ?? 0;
            $statusTanggap[] = ['label' => $meta['label'], 'value' => $val, 'pct' => round($val / $statusTotal * 100), 'color' => $meta['color']];
        }

        $recovery = $this->recovery();
        $quality = $this->quality('dim_bencana', 'fact_korban', 'fact_kerusakan', 'fact_bantuan', 'fact_rehabilitasi', 'fact_rekonstruksi');

        return view('Ketangguhan-Bencana.overview', compact(
            'filters',
            'kpis',
            'quarterChart',
            'comparison',
            'lossBudgetChart',
            'mapValues',
            'mapEvents', 'mapLoss', 'recovery',
            'ranking',
            'matrix',
            'severity',
            'statusTanggap',
            'quality',
        ));
    }

    public function detailKejadian($id = null)
    {
        $event = $id ? $this->query->detailKejadian((int) $id) : null;
        $filters = $this->query->selectEvents(request()->query()) + ['periode' => 'Per kejadian', 'posisi' => $this->position()];
        $identifikasi = collect($this->query->daftarKejadian())->map(fn ($item) => ['id' => $item['id'], 'nama' => ucfirst($item['jenis']).' '.$item['wilayah']]);
        $detail = null;
        if ($event) {
            $key = $event['bencana_key'];
            $victimRows = collect($this->query->korbanDetail($key));
            $victims = $victimRows->groupBy('jenis_korban')->map(fn ($items) => $items->sum('jumlah_korban'))->all();
            $damage = $this->query->kerusakanDetail($key);
            $aid = $this->query->bantuanDetail($key);
            $rehab = $this->query->rehabilitasiDetail($key);
            $recon = $this->query->rekonstruksiDetail($key);
            $totalVictims = array_sum($victims);
            $totalUnits = array_sum(array_column($damage, 'unit'));
            $totalLoss = array_sum(array_column($damage, 'kerugian'));
            $detail = [
                'judul' => ucfirst($event['jenis']).' '.$event['wilayah'], 'kode' => 'B-'.date('Y', strtotime($event['tanggal'])).'-'.str_pad($event['id'], 3, '0', STR_PAD_LEFT),
                'jenis' => ucfirst($event['jenis']), 'keparahan' => ucfirst($event['keparahan']), 'keparahan_tone' => strtolower($event['keparahan']),
                'status' => ucfirst($event['status']), 'status_tone' => strtolower($event['status']) === 'tanggap darurat' ? 'darurat' : 'netral',
                'lokasi' => $event['lokasi'], 'tanggal' => date('d F Y', strtotime($event['tanggal'])), 'deskripsi' => $event['deskripsi'] ?? 'Tidak ada deskripsi.',
                'timeline' => $this->timeline($event, $aid, $rehab, $recon),
                'kpis' => [
                    ['label' => 'Korban', 'value' => number_format($totalVictims, 0, ',', '.'), 'unit' => 'jiwa tercatat', 'sub' => 'meninggal '.($victims['meninggal'] ?? 0).' · mengungsi '.($victims['mengungsi'] ?? 0), 'icon' => 'bi-people'],
                    ['label' => 'Kerusakan', 'value' => number_format($totalUnits, 0, ',', '.'), 'unit' => 'unit', 'sub' => 'estimasi Rp '.number_format($totalLoss, 0, ',', '.'), 'icon' => 'bi-buildings'],
                    ['label' => 'Bantuan', 'value' => count($aid), 'unit' => 'catatan distribusi', 'sub' => 'satuan berbeda, tidak dijumlahkan', 'icon' => 'bi-box-seam'],
                    ['label' => 'Rehabilitasi', 'value' => count($rehab), 'unit' => 'kegiatan', 'sub' => 'Rp '.number_format(array_sum(array_column($rehab, 'anggaran')), 0, ',', '.'), 'icon' => 'bi-clipboard-check'],
                    ['label' => 'Rekonstruksi', 'value' => count($recon), 'unit' => 'proyek', 'sub' => 'Rp '.number_format(array_sum(array_column($recon, 'anggaran')), 0, ',', '.'), 'icon' => 'bi-kanban'],
                ],
                'korban' => $victimRows->map(fn ($row) => [
                    'jenis' => ucfirst($row['jenis_korban']),
                    'jumlah' => number_format($row['jumlah_korban'], 0, ',', '.'),
                    'keterangan' => $row['keterangan'] ?: '-',
                ])->all(),
                'kerusakan' => array_map(fn ($row) => ['objek' => ucfirst($row['objek']), 'tingkat' => ucfirst($row['tingkat']), 'unit' => $row['unit'], 'estimasi' => 'Rp '.number_format($row['kerugian'], 0, ',', '.'), 'lokasi' => $row['lokasi']], $damage),
                'bantuan' => array_map(fn ($row) => ['tanggal' => $row['tanggal'] ?? '—', 'jenis' => ucfirst($row['jenis']), 'sumber' => $row['sumber'], 'jumlah' => $row['jumlah'], 'satuan' => $row['satuan'], 'penerima' => $row['penerima'] ?: '-', 'lokasi' => $row['lokasi']], $aid),
                'rehabilitasi' => array_map(fn ($row) => ['jenis' => ucfirst($row['jenis']), 'lokasi' => $row['lokasi'], 'anggaran' => 'Rp '.number_format($row['anggaran'], 0, ',', '.'), 'sumber' => $row['sumber_dana'] ?? '—', 'status' => ucfirst($row['status']), 'progres' => $row['persen'].'%'], $rehab),
                'rekonstruksi' => array_map(fn ($row) => ['proyek' => $row['nama'], 'jenis' => ucfirst($row['jenis']), 'kontraktor' => $row['kontraktor_pelaksana'] ?? '—', 'anggaran' => 'Rp '.number_format($row['anggaran'], 0, ',', '.'), 'target' => substr($row['tanggal_target_selesai'] ?? '—', 0, 10), 'progres' => $row['persen'].'%', 'status' => ucfirst($row['status'])], $recon),

            ];
        }
        $namaKejadian = $detail['judul'] ?? 'Detail Kejadian';

        return view('Ketangguhan-Bencana.detail-kejadian', compact('filters', 'detail', 'id', 'namaKejadian'));
    }

    public function daftarKejadian()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('dim_bencana')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Daftar Kejadian']);
        }

        $events = $this->query->eventRows();
        $wilayah = $this->query->wilayahSummary();
        foreach ($wilayah as &$row) {
            $row['kerugian'] = $row['kerugian'] > 0 ? 'Rp '.number_format($row['kerugian'], 0, ',', '.') : '—';
            $row['terakhir'] = $row['terakhir'] ? date('d M Y', strtotime($row['terakhir'])) : '—';
        }
        unset($row);
        $kejadian = array_map(function ($row) {
            $row['kerugian'] = $row['kerugian'] > 0 ? 'Rp '.number_format($row['kerugian'], 0, ',', '.') : '—';

            return $row;
        }, $events);

        return view('Ketangguhan-Bencana.daftar-kejadian', compact('filters', 'wilayah', 'kejadian'));
    }

    public function kejadianDampak()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('dim_bencana')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Kejadian & Dampak']);
        }

        $rows = $this->query->tableRows('fact_korban');
        $damageRows = $this->query->tableRows('fact_kerusakan');
        $events = $this->query->daftarKejadian();
        $byType = [];
        foreach ($rows as $row) {
            $event = collect($events)->firstWhere('bencana_key', (int) $row['bencana_key']);
            if (! $event) {
                continue;
            }
            $type = $event['jenis'];
            $byType[$type][$row['jenis_korban']] = ($byType[$type][$row['jenis_korban']] ?? 0) + (int) $row['jumlah_korban'];
        }
        $victimMatrix = [];
        foreach ($byType as $jenis => $values) {
            $victimMatrix[] = ['jenis' => ucfirst($jenis), 'meninggal' => $values['meninggal'] ?? 0, 'luka' => ($values['luka berat'] ?? 0) + ($values['luka ringan'] ?? 0), 'hilang' => $values['hilang'] ?? 0, 'mengungsi' => $values['mengungsi'] ?? 0];
        }
        $damage = [];
        foreach ($damageRows as $row) {
            $key = $row['jenis_objek'];
            if (! isset($damage[$key])) {
                $damage[$key] = ['objek' => ucfirst($key), 'ringan' => 0, 'berat' => 0, 'total' => 0];
            }
            $level = str_replace('rusak ', '', strtolower(trim($row['tingkat_kerusakan'])));
            $damage[$key][$level] = ($damage[$key][$level] ?? 0) + (int) $row['jumlah_unit'];
        }
        $victimMap = $this->query->korbanPerKejadian(array_column($events, 'bencana_key'));
        $damageMap = $this->query->kerusakanPerKejadian(array_column($events, 'bencana_key'));
        $kpis = $this->indicators($events, $victimMap, $damageMap, $filters['years'], false)['kpis'];
        $quarters = $this->quarters($filters['years']);
        $berat = array_fill(0, count($quarters), 0);
        $meninggal = array_fill(0, count($quarters), 0);
        $severityNum = ['ringan' => 0, 'sedang' => 1, 'berat' => 2];
        $scatter = [];
        $deathsPerEvent = [];
        foreach ($events as $event) {
            $ts = strtotime($event['tanggal']);
            $idx = (date('Y', $ts) - min($filters['years'])) * 4 + (intdiv((int) date('n', $ts) - 1, 3));
            if ($idx < 0 || $idx >= count($quarters)) {
                continue;
            }
            $key = $event['bencana_key'];
            $dead = $victimMap[$key]['meninggal'] ?? 0;
            $loss = ($damageMap[$key]['kerugian'] ?? 0) / 1e9;
            if (strtolower($event['keparahan']) === 'berat') {
                $berat[$idx]++;
            }
            $meninggal[$idx] += $dead;
            $scatter[] = ['nama' => $event['wilayah'], 'jenis' => ucfirst($event['jenis']), 'keparahan' => $severityNum[strtolower($event['keparahan'])] ?? 0, 'kerugian' => round($loss, 1)];
            $deathsPerEvent[] = ['nama' => $event['wilayah'], 'dead' => $dead];
        }
        $beratChart = ['labels' => $quarters, 'berat' => $berat, 'previous' => $this->previous($berat)];
        $meninggalChart = ['labels' => $quarters, 'data' => $meninggal, 'previous' => $this->previous($meninggal)];
        usort($deathsPerEvent, fn ($a, $b) => $b['dead'] <=> $a['dead']);
        $totalDead = array_sum(array_column($deathsPerEvent, 'dead')) ?: 1;
        $running = 0;
        $paretoLabels = [];
        $paretoValues = [];
        $paretoCumulative = [];
        foreach ($deathsPerEvent as $i => $row) {
            $running += $row['dead'];
            $paretoLabels[] = 'K'.($i + 1);
            $paretoValues[] = $row['dead'];
            $paretoCumulative[] = round($running / $totalDead * 100);
        }
        $pareto = ['labels' => $paretoLabels, 'values' => $paretoValues, 'cumulative' => $paretoCumulative];
        $regions = $this->query->wilayahSummary();
        $quality = $this->quality('dim_bencana', 'fact_korban', 'fact_kerusakan');

        return view('Ketangguhan-Bencana.kejadian-dampak', compact('filters', 'kpis', 'regions', 'beratChart', 'meninggalChart', 'scatter', 'pareto', 'victimMatrix', 'damage', 'quality'));
    }

    public function distribusiBantuan()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('fact_bantuan')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Distribusi Bantuan']);
        }

        $events = $this->query->daftarKejadian();
        $eventMap = [];
        foreach ($events as $event) {
            $eventMap[$event['bencana_key']] = $event;
        }
        $dateMap = collect($this->query->tableRows('dim_waktu'))->pluck('tanggal', 'waktu_key')->all();
        $aidRows = $this->query->tableRows('fact_bantuan');
        $quarters = $this->quarters($filters['years']);
        $quarterAid = array_fill(0, count($quarters), 0);
        $quarterEvents = array_fill(0, count($quarters), 0);
        $sources = [];
        $types = [];
        $units = [];
        $responseByEvent = [];
        $responseByType = [];
        $aidByEvent = [];
        foreach ($aidRows as $row) {
            $key = (int) $row['bencana_key'];
            $event = $eventMap[$key] ?? null;
            if (! $event) {
                continue;
            }
            $aidDate = $dateMap[$row['waktu_key']] ?? null;
            $date = $aidDate ? strtotime($aidDate) : strtotime($event['tanggal']);
            $idx = (date('Y', $date) - min($filters['years'])) * 4 + intdiv((int) date('n', $date) - 1, 3);
            if ($aidDate && $idx >= 0 && $idx < count($quarters)) {
                $quarterAid[$idx]++;
            }
            $aidByEvent[$key] = ($aidByEvent[$key] ?? 0) + 1;
            if ($aidDate && $aidDate >= substr($event['tanggal'], 0, 10)) {
                $days = max(0, (int) date_diff(new \DateTime(date('Y-m-d', strtotime($event['tanggal']))), new \DateTime(date('Y-m-d', strtotime($aidDate))))->days);
                if (! isset($responseByEvent[$key]) || $days < $responseByEvent[$key]) {
                    $responseByEvent[$key] = $days;
                }
            }
            $source = $row['sumber_bantuan'] ?: 'Tidak tercatat';
            $sources[$source] = ($sources[$source] ?? 0) + 1;
            $type = $row['jenis_bantuan'] ?: 'Tidak tercatat';
            $types[$type] = ($types[$type] ?? 0) + 1;
            $unit = $row['satuan'] ?: 'Tidak tercatat';
            $units[$type.'|'.$unit]['jenis'] = $type;
            $units[$type.'|'.$unit]['satuan'] = $unit;
            $units[$type.'|'.$unit]['jumlah'] = ($units[$type.'|'.$unit]['jumlah'] ?? 0) + (is_numeric($row['jumlah_bantuan']) ? (float) $row['jumlah_bantuan'] : 0);
        }
        foreach ($events as $event) {
            $date = strtotime($event['tanggal']);

            $idx = (date('Y', $date) - min($filters['years'])) * 4 + intdiv((int) date('n', $date) - 1, 3);
            if ($idx >= 0 && $idx < count($quarters)) {
                $quarterEvents[$idx]++;
            }
        }
        foreach ($responseByEvent as $key => $days) {
            $type = $eventMap[$key]['jenis'];
            $responseByType[$type][] = $days;
        }
        $median = static function (array $values): ?float {
            if (! $values) {
                return null;
            }
            sort($values);
            $count = count($values);
            $middle = intdiv($count, 2);

            return $count % 2 ? (float) $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
        };
        $withAid = count($aidByEvent);
        $withoutAid = count($events) - $withAid;
        $colors = ['#2f4b78', '#3f8fb0', '#6b4fa0', '#c07a9b', '#94a3b8', '#cbd5e1'];
        $komposisi = [];
        $i = 0;
        foreach ($sources as $source => $count) {
            $komposisi[] = ['sumber' => $source, 'catatan' => $count, 'color' => $colors[$i++ % count($colors)]];
        }
        $responsJenis = [];
        foreach ($responseByType as $type => $delays) {
            $days = $median($delays);
            if ($days !== null) {
                $responsJenis[] = ['jenis' => ucfirst($type), 'hari' => $days, 'over' => $days > 3];
            }
        }
        usort($responsJenis, fn ($a, $b) => $b['hari'] <=> $a['hari']);
        $responsKejadian = [];
        foreach ($events as $event) {
            $key = $event['bencana_key'];
            if (isset($responseByEvent[$key])) {
                $responsKejadian[] = ['nama' => ucfirst($event['jenis']).' '.$event['wilayah'], 'hari' => $responseByEvent[$key], 'over' => $responseByEvent[$key] > 3];
            }
        }
        usort($responsKejadian, fn ($a, $b) => $b['hari'] <=> $a['hari']);
        $responseByYear = [];
        foreach ($events as $event) {
            $key = $event['bencana_key'];
            if (isset($responseByEvent[$key])) {
                $responseByYear[date('Y', strtotime($event['tanggal']))][] = $responseByEvent[$key];
            }
        }
        $responseYearMedian = array_map(fn ($values) => $median($values) ?? 0, $responseByYear);
        $cakupan = ['dengan' => $withAid, 'tanpa' => $withoutAid, 'tanpaCatatan' => array_values(array_map(fn ($event) => ucfirst($event['jenis']).' '.$event['wilayah'], array_filter($events, fn ($event) => ! isset($aidByEvent[$event['bencana_key']])))), 'medianPengungsi' => collect($this->query->korbanPerKejadian(array_keys($eventMap)))->median('mengungsi') ?? '—'];
        $aidByWilayah = [];
        foreach ($aidRows as $row) {
            $event = $eventMap[(int) $row['bencana_key']] ?? null;
            if ($event) {
                $aidByWilayah[$event['wilayah']] = ($aidByWilayah[$event['wilayah']] ?? 0) + 1;
            }
        }
        $rasioWilayah = [];
        foreach ($this->query->wilayahSummary() as $row) {
            if ($row['mengungsi'] > 0 && isset($aidByWilayah[$row['nama']])) {
                $rasioWilayah[] = ['nama' => $row['nama'], 'value' => round($aidByWilayah[$row['nama']] / ($row['mengungsi'] / 1000), 1)];
            }
        }
        usort($rasioWilayah, fn ($a, $b) => $b['value'] <=> $a['value']);
        $rasioWilayah = array_slice($rasioWilayah, 0, 5);
        $jumlahBantuan = array_values($units);
        foreach ($jumlahBantuan as &$row) {
            $row['jumlah'] = number_format($row['jumlah'], 0, ',', '.');
        } unset($row);
        $totalAid = count($aidRows);
        $allResponseDays = array_values($responseByEvent);
        $medianResponse = $median($allResponseDays);

        $kpis = [['label' => 'Catatan Distribusi', 'value' => $totalAid, 'unit' => 'catatan · seluruh periode', 'delta' => '', 'tone' => 'flat', 'note' => 'DWH', 'icon' => 'bi-box-seam'], ['label' => 'Median Waktu Respons', 'value' => $medianResponse === null ? '—' : number_format($medianResponse, 1, ',', '.').' hari', 'unit' => 'dari kejadian dengan catatan bantuan', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Kejadian Menerima Bantuan', 'value' => $withAid.'/'.count($events), 'unit' => 'kejadian', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-check2-circle']];
        $distribusiChart = ['labels' => $quarters, 'catatan' => $quarterAid, 'previous' => $this->previous($quarterAid), 'kejadian' => $quarterEvents];
        $responsTahun = ['labels' => $filters['years'], 'data' => array_map(fn ($year) => $responseYearMedian[$year] ?? null, $filters['years'])];
        $quality = $this->quality('dim_bencana', 'fact_bantuan', 'fact_korban');

        return view('Ketangguhan-Bencana.distribusi-bantuan', compact('filters', 'kpis', 'distribusiChart', 'responsTahun', 'responsJenis', 'responsKejadian', 'cakupan', 'rasioWilayah', 'komposisi', 'jumlahBantuan', 'quality'));
    }

    public function rehabilitasi()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('fact_rehabilitasi')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Rehabilitasi']);
        }

        $rows = $this->query->tableRows('fact_rehabilitasi');
        $count = count($rows);
        $done = count(array_filter($rows, fn ($r) => strtolower($r['status_pelaksanaan']) === 'selesai'));
        $avg = $count ? round(array_sum(array_map(fn ($r) => (float) $r['persentase_penyelesaian'], $rows)) / $count) : 0;
        $statusColors = ['perencanaan' => '#2f4b78', 'dalam proses' => '#d99a2b', 'selesai' => '#2f855a', 'tertunda' => '#b42318'];
        $statusPelaksanaan = [];
        foreach ($rows as $row) {
            $s = strtolower($row['status_pelaksanaan']);
            if (! isset($statusPelaksanaan[$s])) {
                $statusPelaksanaan[$s] = 0;
            } $statusPelaksanaan[$s]++;
        }
        $statusPelaksanaan = array_map(fn ($label, $value) => ['label' => ucfirst($label), 'value' => $value, 'pct' => $count ? round($value / $count * 100) : 0, 'color' => $statusColors[$label] ?? '#64748b'], array_keys($statusPelaksanaan), $statusPelaksanaan);
        $anggaranBySource = [];
        foreach ($rows as $row) {
            $source = $row['sumber_dana'] ?: 'Tidak tercatat';
            $anggaranBySource[$source] = ($anggaranBySource[$source] ?? 0) + (float) $row['anggaran_rupiah'];
        }
        $budgetTotal = array_sum($anggaranBySource) ?: 1;
        $budgetColors = ['#2f4b78', '#3f8fb0', '#6b4fa0', '#c07a9b'];
        $anggaran = [];
        $budgetIndex = 0;
        foreach ($anggaranBySource as $source => $value) {
            $anggaran[] = ['sumber' => $source, 'nilai' => 'Rp '.number_format($value, 0, ',', '.'), 'pct' => round($value / $budgetTotal * 100), 'color' => $budgetColors[$budgetIndex++ % count($budgetColors)]];
        }
        $recovery = $this->recovery();

        $kpis = [['label' => 'Total Kegiatan', 'value' => $count, 'unit' => 'dari DWH', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clipboard-check'], ['label' => 'Tingkat Penyelesaian', 'value' => $count ? round($done / $count * 100).'%' : '—', 'unit' => $done.' dari '.$count.' selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Rata-rata Progres', 'value' => $avg.'%', 'unit' => 'rata-rata saat ini', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-percent']];
        $cumulative = [];
        foreach ($rows as $row) {
            foreach (['tanggal_mulai' => 'Dimulai', 'tanggal_selesai' => 'Selesai'] as $field => $label) {
                if ($row[$field]) {
                    $date = strtotime($row[$field]);
                    $quarter = date('Y', $date).' Q'.ceil(date('n', $date) / 3);
                    $cumulative[$quarter][$label] = ($cumulative[$quarter][$label] ?? 0) + 1;
                }
            }
        }
        ksort($cumulative);
        $totals = ['Dimulai' => 0, 'Selesai' => 0];
        foreach ($cumulative as $quarter => $changes) {
            foreach ($totals as $label => $total) {
                $totals[$label] += $changes[$label] ?? 0;
            }
            $cumulative[$quarter] = $totals;
        }

        $eventWilayah = [];
        foreach ($this->query->daftarKejadian() as $event) {
            $eventWilayah[$event['bencana_key']] = $event['wilayah'];
        }
        $rumahRusak = [];
        foreach ($this->query->tableRows('fact_kerusakan') as $row) {
            if (stripos($row['jenis_objek'], 'rumah') !== false) {
                $w = $eventWilayah[(int) $row['bencana_key']] ?? null;
                if ($w) {
                    $rumahRusak[$w] = ($rumahRusak[$w] ?? 0) + (int) $row['jumlah_unit'];
                }
            }
        }
        $rehabRumah = [];
        foreach ($rows as $row) {
            if (stripos($row['jenis_rehabilitasi'], 'rumah') !== false) {
                $w = $eventWilayah[(int) $row['bencana_key']] ?? null;
                if ($w) {
                    $rehabRumah[$w] = ($rehabRumah[$w] ?? 0) + 1;
                }
            }
        }
        $perbaikanRumah = [];
        foreach ($rehabRumah as $w => $jumlah) {
            $units = $rumahRusak[$w] ?? 0;
            if ($units > 0) {
                $perbaikanRumah[] = ['nama' => $w, 'value' => round($jumlah / ($units / 1000), 1)];
            }
        }
        usort($perbaikanRumah, fn ($a, $b) => $b['value'] <=> $a['value']);
        $perbaikanRumah = array_slice($perbaikanRumah, 0, 5);
        $quality = $this->quality('fact_rehabilitasi', 'fact_kerusakan');

        return view('Ketangguhan-Bencana.rehabilitasi', compact('filters', 'kpis', 'recovery', 'cumulative', 'perbaikanRumah', 'statusPelaksanaan', 'anggaran', 'quality'));
    }

    public function rekonstruksi()
    {
        $filters = $this->query->selectEvents(request()->query()) + ['posisi' => $this->position('fact_rekonstruksi')];
        if (! $filters['count']) {
            return view('Ketangguhan-Bencana.empty', ['filters' => $filters, 'title' => 'Rekonstruksi']);
        }

        $rows = $this->query->tableRows('fact_rekonstruksi');
        $count = count($rows);
        $doneRows = array_filter($rows, fn ($r) => strtolower($r['status_proyek']) === 'selesai');
        $done = count($doneRows);
        $avg = $count ? round(array_sum(array_map(fn ($r) => (float) $r['persentase_penyelesaian'], $rows)) / $count) : 0;
        $statusColors = ['perencanaan' => '#2f4b78', 'tender' => '#6f8bab', 'konstruksi' => '#3f8fb0', 'selesai' => '#2f855a', 'ditangguhkan' => '#b42318'];
        $statusProyek = [];
        foreach ($rows as $row) {
            $s = strtolower($row['status_proyek']);
            $statusProyek[$s] = ($statusProyek[$s] ?? 0) + 1;
        }
        $statusProyek = array_map(fn ($label, $value) => ['label' => ucfirst($label), 'value' => $value, 'pct' => $count ? round($value / $count * 100) : 0, 'color' => $statusColors[$label] ?? '#64748b'], array_keys($statusProyek), $statusProyek);
        $anggaranBySource = [];
        foreach ($rows as $row) {
            $source = $row['sumber_dana'] ?: 'Tidak tercatat';
            $anggaranBySource[$source] = ($anggaranBySource[$source] ?? 0) + (float) $row['anggaran_rupiah'];
        }
        $budgetTotal = array_sum($anggaranBySource) ?: 1;
        $budgetColors = ['#2f4b78', '#3f8fb0', '#6b4fa0', '#94a3b8'];
        $anggaran = [];
        $budgetIndex = 0;
        foreach ($anggaranBySource as $source => $value) {
            $anggaran[] = ['sumber' => $source, 'nilai' => 'Rp '.number_format($value, 0, ',', '.'), 'pct' => round($value / $budgetTotal * 100), 'color' => $budgetColors[$budgetIndex++ % count($budgetColors)]];
        }
        $onTime = 0;
        $rateJenis = [];
        foreach ($rows as $row) {
            if (strtolower($row['status_proyek']) !== 'selesai' || ! $row['tanggal_selesai_aktual'] || ! $row['tanggal_target_selesai']) {
                continue;
            } $type = $row['jenis_pembangunan'] ?: 'Tidak tercatat';
            $rateJenis[$type]['selesai'] = ($rateJenis[$type]['selesai'] ?? 0) + 1;
            if (strtotime($row['tanggal_selesai_aktual']) <= strtotime($row['tanggal_target_selesai'])) {
                $onTime++;
                $rateJenis[$type]['tepat'] = ($rateJenis[$type]['tepat'] ?? 0) + 1;
            }
        }
        $tepatWaktuJenis = [];
        foreach ($rateJenis as $jenis => $data) {
            $tepatWaktuJenis[] = ['jenis' => $jenis, 'tepat' => $data['tepat'] ?? 0, 'selesai' => $data['selesai']];
        }
        $recovery = $this->recovery();
        $cutoff = collect($rows)->max('waktu_load');
        $delayByType = [];
        foreach ($rows as $row) {
            $end = $row['status_proyek'] === 'selesai' ? $row['tanggal_selesai_aktual'] : $cutoff;
            if ($row['tanggal_target_selesai'] && $end && $end > $row['tanggal_target_selesai']) {
                $days = date_diff(date_create(substr($row['tanggal_target_selesai'], 0, 10)), date_create(substr($end, 0, 10)))->days;
                if ($days > 0) {
                    $delayByType[$row['jenis_pembangunan']][] = $days;
                }
            }
        }
        $keterlambatan = [];
        foreach ($delayByType as $jenis => $days) {
            $keterlambatan[] = ['jenis' => $jenis, 'hari' => round(array_sum($days) / count($days), 1), 'jumlah' => count($days)];
        }

        $kpis = [['label' => 'Total Proyek', 'value' => $count, 'unit' => 'dari DWH', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-kanban'], ['label' => 'Tingkat Penyelesaian', 'value' => $count ? round($done / $count * 100).'%' : '—', 'unit' => $done.' dari '.$count.' selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-check2-circle'], ['label' => 'Tepat Waktu', 'value' => ($doneDated = array_sum(array_column($tepatWaktuJenis, 'selesai'))) ? round($onTime / $doneDated * 100).'%' : '—', 'unit' => $onTime.' dari '.$doneDated.' proyek selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Rata-rata Progres', 'value' => $avg.'%', 'unit' => 'rata-rata saat ini', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-percent']];
        $targetAktual = ['labels' => [], 'target' => [], 'aktual' => []];
        $dates = collect($rows)->pluck('tanggal_target_selesai')->concat(array_column($rows, 'tanggal_selesai_aktual'))->filter();
        if ($dates->isNotEmpty()) {
            $quarter = \Carbon\Carbon::parse($dates->min())->startOfQuarter();
            while ($quarter->toDateString() <= $dates->max()) {
                $end = $quarter->copy()->endOfQuarter()->toDateTimeString();
                $targetAktual['labels'][] = 'Q'.$quarter->quarter.' '.$quarter->year;
                $targetAktual['target'][] = collect($rows)->whereNotNull('tanggal_target_selesai')->where('tanggal_target_selesai', '<=', $end)->count();
                $targetAktual['aktual'][] = $quarter->toDateString() > $cutoff ? null : collect($rows)->whereNotNull('tanggal_selesai_aktual')->where('tanggal_selesai_aktual', '<=', $end)->count();
                $quarter->addQuarter();
            }
        }

        $eventWilayah = [];
        foreach ($this->query->daftarKejadian() as $event) {
            $eventWilayah[$event['bencana_key']] = $event['wilayah'];
        }
        $proyekPerWilayah = [];
        foreach ($rows as $row) {
            $w = $eventWilayah[(int) $row['bencana_key']] ?? null;
            if ($w) {
                $proyekPerWilayah[$w] = ($proyekPerWilayah[$w] ?? 0) + 1;
            }
        }
        $per1kUnit = [];
        foreach ($this->query->wilayahSummary() as $row) {
            if ($row['unit'] > 0 && isset($proyekPerWilayah[$row['nama']])) {
                $per1kUnit[] = ['nama' => $row['nama'], 'value' => round($proyekPerWilayah[$row['nama']] / ($row['unit'] / 1000), 1)];
            }
        }
        usort($per1kUnit, fn ($a, $b) => $b['value'] <=> $a['value']);
        $per1kUnit = array_slice($per1kUnit, 0, 5);
        $quality = $this->quality('fact_rekonstruksi', 'fact_rehabilitasi', 'fact_kerusakan');

        return view('Ketangguhan-Bencana.rekonstruksi', compact('filters', 'kpis', 'recovery', 'targetAktual', 'keterlambatan', 'tepatWaktuJenis', 'per1kUnit', 'statusProyek', 'anggaran', 'quality'));
    }
}

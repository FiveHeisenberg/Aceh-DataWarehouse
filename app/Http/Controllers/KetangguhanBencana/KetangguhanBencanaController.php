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

    public function overview()
    {
        $tahunAktif = 2026;
        $tahunList = [2024, 2025, 2026];

        // Data dari server
        $kejadianPerTahun = $this->query->kejadianPerTahun($tahunList);
        $korbanMeninggal = $this->query->korbanMeninggalPerTahun($tahunList);
        $korbanMengungsi = $this->query->korbanMengungsiPerTahun($tahunList);
        $unitRusak = $this->query->unitKerusakanPerTahun($tahunList);
        $kerugian = $this->query->estimasiKerugianPerTahun($tahunList);
        $statusTanggap = $this->query->statusTanggap($tahunAktif);
        $kejadianPerWilayah = $this->query->kejadianPerWilayah($tahunAktif);
        $daftarKejadian = $this->query->daftarKejadian();

        // Agregat bantuan/rehab/rekon
        $bencanaKeys = array_column($daftarKejadian, 'bencana_key');
        $korbanMap = $this->query->korbanPerKejadian($bencanaKeys);
        $kerusakanMap = $this->query->kerusakanPerKejadian($bencanaKeys);
        $bantuanMap = $this->query->bantuanPerKejadian($bencanaKeys);

        $anggaranRehab = $this->query->anggaranRehabilitasiPerTahun($tahunList);
        $anggaranRekon = $this->query->anggaranRekonstruksiPerTahun($tahunList);

        // Helper untuk format rupiah
        $formatRp = function ($nilai) {
            if ($nilai >= 1e9) {
                return 'Rp '.number_format($nilai / 1e9, 1, ',', '.').' M';
            }
            if ($nilai >= 1e6) {
                return 'Rp '.number_format($nilai / 1e6, 1, ',', '.').' Jt';
            }

            return 'Rp '.number_format($nilai, 0, ',', '.');
        };

        $formatAngka = function ($nilai) {
            if ($nilai >= 1000) {
                return number_format($nilai, 0, ',', '.');
            }

            return (string) $nilai;
        };

        $hitungDelta = function ($sekarang, $sebelum) {
            if ($sebelum == 0) {
                return $sekarang > 0 ? '+100%' : '0%';
            }
            $pct = round((($sekarang - $sebelum) / $sebelum) * 100);

            return ($pct >= 0 ? '+' : '').$pct.'%';
        };

        $toneFromDelta = function ($delta) {
            if (strpos($delta, '+') === 0) {
                return 'up';
            }
            if (strpos($delta, '-') === 0 || strpos($delta, '▼') === 0) {
                return 'down';
            }

            return 'flat';
        };
        // KPI
        $kejadian2026 = $kejadianPerTahun[2026] ?? 0;
        $kejadian2025 = $kejadianPerTahun[2025] ?? 0;
        $deltaKejadian = $hitungDelta($kejadian2026, $kejadian2025);

        $meninggal2026 = $korbanMeninggal[2026] ?? 0;
        $meninggal2025 = $korbanMeninggal[2025] ?? 0;
        $deltaMeninggal = $hitungDelta($meninggal2026, $meninggal2025);

        $mengungsi2026 = $korbanMengungsi[2026] ?? 0;
        $mengungsi2025 = $korbanMengungsi[2025] ?? 0;
        $deltaMengungsi = $hitungDelta($mengungsi2026, $mengungsi2025);

        $rusak2026 = $unitRusak[2026] ?? 0;
        $rusak2025 = $unitRusak[2025] ?? 0;
        $deltaRusak = $hitungDelta($rusak2026, $rusak2025);

        $kerugian2026 = $kerugian[2026] ?? 0;
        $kerugian2025 = $kerugian[2025] ?? 0;
        $deltaKerugian = $hitungDelta($kerugian2026, $kerugian2025);

        $tanggapDarurat = $statusTanggap['tanggap darurat'] ?? 0;

        $filters = [
            'periode' => 'Tahun 2026',
            'bandingkan' => 'Tahun 2025',
            'posisi' => date('d M Y').' (terbaru)',
            'wilayah' => 'Semua wilayah',
        ];

        $statusChips = [
            ['label' => 'Data dari server dwh (data nyata)', 'tone' => 'muted'],
            ['label' => 'Diperbarui: '.date('d M Y H:i'), 'tone' => 'muted'],
            ['label' => 'Wilayah: 23 kabupaten/kota Aceh', 'tone' => 'muted'],
        ];

        $kpis = [
            [
                'label' => 'Kejadian',
                'value' => (string) $kejadian2026,
                'unit' => 'Tahun 2026',
                'sub' => 'Tahun 2026',
                'delta' => $deltaKejadian,
                'tone' => $toneFromDelta($deltaKejadian),
                'note' => '2025: '.$kejadian2025,
                'icon' => 'bi-calendar-event',
            ],
            [
                'label' => 'Tanggap Darurat',
                'value' => (string) $tanggapDarurat,
                'unit' => 'posisi data terakhir',
                'sub' => 'status saat ini',
                'delta' => '',
                'tone' => 'flat',
                'note' => '',
                'icon' => 'bi-exclamation-triangle',
            ],
            [
                'label' => 'Korban Meninggal',
                'value' => $formatAngka($meninggal2026),
                'unit' => 'jiwa · 2026',
                'sub' => 'akumulasi tahun berjalan',
                'delta' => $deltaMeninggal,
                'tone' => $toneFromDelta($deltaMeninggal),
                'note' => '2025: '.$meninggal2025,
                'icon' => 'bi-person-dash',
            ],
            [
                'label' => 'Korban Mengungsi',
                'value' => $formatAngka($mengungsi2026),
                'unit' => 'jiwa · 2026',
                'sub' => 'akumulasi tahun berjalan',
                'delta' => $deltaMengungsi,
                'tone' => $toneFromDelta($deltaMengungsi),
                'note' => '2025: '.$formatAngka($mengungsi2025),
                'icon' => 'bi-people',
            ],
            [
                'label' => 'Unit Objek Rusak',
                'value' => $formatAngka($rusak2026),
                'unit' => 'unit · 2026',
                'sub' => 'jumlah unit kerusakan tercatat',
                'delta' => $deltaRusak,
                'tone' => $toneFromDelta($deltaRusak),
                'note' => '2025: '.$formatAngka($rusak2025),
                'icon' => 'bi-buildings',
            ],
            [
                'label' => 'Estimasi Kerugian',
                'value' => $formatRp($kerugian2026),
                'unit' => 'nilai tercatat · 2026',
                'sub' => 'bukan realisasi belanja',
                'delta' => $deltaKerugian,
                'tone' => $toneFromDelta($deltaKerugian),
                'note' => '2025: '.$formatRp($kerugian2025),
                'icon' => 'bi-cash-stack',
            ],
        ];

        // Peta wilayah (agregat kejadian per kabupaten/kota)
        $mapEvents = $kejadianPerWilayah;
        $mapValues = [];
        foreach ($this->query->wilayahSummary() as $row) {
            $mapValues[$row['nama']] = $row['meninggal'] + $row['mengungsi'];
        }

        // Ranking wilayah tertinggi
        arsort($mapValues);
        $ranking = array_slice(array_map(function ($nama, $value) {
            return ['nama' => $nama, 'value' => $value];
        }, array_keys($mapValues), $mapValues), 0, 5);

        // Tabel perbandingan tahunan
        $anggaran2024 = ($anggaranRehab[2024] ?? 0) + ($anggaranRekon[2024] ?? 0);
        $anggaran2025 = ($anggaranRehab[2025] ?? 0) + ($anggaranRekon[2025] ?? 0);
        $anggaran2026 = ($anggaranRehab[2026] ?? 0) + ($anggaranRekon[2026] ?? 0);

        $comparison = [
            ['indikator' => 'Kejadian', 'y2024' => (string) ($kejadianPerTahun[2024] ?? 0), 'y2025' => (string) $kejadian2025, 'y2026' => (string) $kejadian2026, 'selisih' => $deltaKejadian, 'tone' => $toneFromDelta($deltaKejadian)],
            ['indikator' => 'Korban meninggal', 'y2024' => $formatAngka($korbanMeninggal[2024] ?? 0), 'y2025' => $formatAngka($meninggal2025), 'y2026' => $formatAngka($meninggal2026), 'selisih' => $deltaMeninggal, 'tone' => $toneFromDelta($deltaMeninggal)],
            ['indikator' => 'Korban mengungsi', 'y2024' => $formatAngka($korbanMengungsi[2024] ?? 0), 'y2025' => $formatAngka($mengungsi2025), 'y2026' => $formatAngka($mengungsi2026), 'selisih' => $deltaMengungsi, 'tone' => $toneFromDelta($deltaMengungsi)],
            ['indikator' => 'Unit objek rusak', 'y2024' => $formatAngka($unitRusak[2024] ?? 0), 'y2025' => $formatAngka($rusak2025), 'y2026' => $formatAngka($rusak2026), 'selisih' => $deltaRusak, 'tone' => $toneFromDelta($deltaRusak)],
            ['indikator' => 'Estimasi kerugian', 'y2024' => $formatRp($kerugian[2024] ?? 0), 'y2025' => $formatRp($kerugian2025), 'y2026' => $formatRp($kerugian2026), 'selisih' => $deltaKerugian, 'tone' => $toneFromDelta($deltaKerugian)],
            ['indikator' => 'Anggaran pemulihan', 'y2024' => $formatRp($anggaran2024), 'y2025' => $formatRp($anggaran2025), 'y2026' => $formatRp($anggaran2026), 'selisih' => $hitungDelta($anggaran2026, $anggaran2025), 'tone' => $toneFromDelta($hitungDelta($anggaran2026, $anggaran2025))],
        ];

        $lossBudgetChart = [
            'labels' => ['2024', '2025', '2026'],
            'series' => [
                ['name' => 'Estimasi kerugian', 'color' => '#2f4b78', 'data' => [round(($kerugian[2024] ?? 0) / 1e6), round($kerugian2025 / 1e6), round($kerugian2026 / 1e6)]],
                ['name' => 'Anggaran pemulihan (rehabilitasi + rekonstruksi)', 'color' => '#3f8fb0', 'data' => [round($anggaran2024 / 1e6), round($anggaran2025 / 1e6), round($anggaran2026 / 1e6)]],
            ],
        ];

        // Chart kejadian per triwulan menurut jenis (dari dim_bencana)
        $quarters = ["Q1'24", "Q2'24", "Q3'24", "Q4'24", "Q1'25", "Q2'25", "Q3'25", "Q4'25", "Q1'26", "Q2'26", "Q3'26", "Q4'26"];
        $jenisColor = ['gempa bumi' => '#2f4b78', 'banjir' => '#3f8fb0', 'tanah longsor' => '#6b4fa0', 'kebakaran' => '#c07a9b', 'angin puting beliung' => '#94a3b8'];
        $quarterSeries = array_fill_keys(array_keys($jenisColor), array_fill(0, 12, 0));
        foreach ($daftarKejadian as $event) {
            $ts = strtotime($event['tanggal']);
            $idx = (date('Y', $ts) - 2024) * 4 + intdiv((int) date('n', $ts) - 1, 3);
            if ($idx < 0 || $idx > 11) {
                continue;
            }
            $jenis = strtolower($event['jenis']);
            if (isset($quarterSeries[$jenis])) {
                $quarterSeries[$jenis][$idx]++;
            }
        }
        $series = [];
        foreach ($quarterSeries as $jenis => $data) {
            if (array_sum($data) === 0) {
                continue;
            }
            $series[] = ['name' => ucfirst($jenis), 'color' => $jenisColor[$jenis], 'data' => $data];
        }
        if (! $series) {
            $series[] = ['name' => 'Total', 'color' => '#2f4b78', 'data' => array_fill(0, 12, 0)];
        }
        $quarterChart = ['labels' => $quarters, 'series' => $series, 'previous' => array_fill(0, 12, null), 'previousLabel' => 'Tahun sebelumnya'];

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
                'respons' => '—',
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
        $statusRaw = $this->query->statusTanggap();
        $statusMeta = ['tanggap darurat' => ['label' => 'Tanggap darurat', 'color' => '#b42318'], 'pemulihan' => ['label' => 'Pemulihan', 'color' => '#d99a2b'], 'selesai' => ['label' => 'Selesai', 'color' => '#2f855a']];
        $statusTotal = array_sum($statusRaw) ?: 1;
        $statusTanggap = [];
        foreach ($statusMeta as $k => $meta) {
            $val = $statusRaw[$k] ?? 0;
            $statusTanggap[] = ['label' => $meta['label'], 'value' => $val, 'pct' => round($val / $statusTotal * 100), 'color' => $meta['color']];
        }

        $quality = [];
        foreach (['dim_bencana', 'fact_korban', 'fact_kerusakan', 'fact_bantuan', 'fact_rehabilitasi', 'fact_rekonstruksi'] as $table) {
            $rows = $this->query->tableRows($table);
            $latest = collect($rows)->pluck('waktu_load')->filter()->max();
            $quality[] = [
                'sumber' => 'dwh.'.$table,
                'etl' => $latest ? date('d M Y H:i', strtotime($latest)) : '—',
                'status' => $rows ? 'Berhasil' : 'Kosong',
                'tone' => $rows ? 'done' : 'partial',
                'kelengkapan' => count($rows).' baris tersedia',
                'dampak' => $rows ? 'Digunakan oleh dashboard' : 'Indikator terkait tidak tersedia',
            ];
        }

        return view('Ketangguhan-Bencana.overview', compact(
            'filters',
            'statusChips',
            'kpis',
            'quarterChart',
            'comparison',
            'lossBudgetChart',
            'mapValues',
            'mapEvents',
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
        $filters = ['periode' => 'Seluruh periode', 'posisi' => date('d M Y').' (terbaru)'];
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted']];
        $identifikasi = collect($this->query->daftarKejadian())->map(fn ($item) => ['id' => $item['id'], 'nama' => ucfirst($item['jenis']).' '.$item['wilayah']]);
        $detail = null;
        if ($event) {
            $key = $event['bencana_key'];
            $victims = $this->query->korbanDetail($key);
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
                'timeline' => [],
                'kpis' => [
                    ['label' => 'Korban', 'value' => number_format($totalVictims, 0, ',', '.'), 'unit' => 'jiwa tercatat', 'sub' => 'meninggal '.($victims['meninggal'] ?? 0).' · mengungsi '.($victims['mengungsi'] ?? 0), 'icon' => 'bi-people'],
                    ['label' => 'Kerusakan', 'value' => number_format($totalUnits, 0, ',', '.'), 'unit' => 'unit', 'sub' => 'estimasi Rp '.number_format($totalLoss, 0, ',', '.'), 'icon' => 'bi-buildings'],
                    ['label' => 'Bantuan', 'value' => count($aid), 'unit' => 'catatan distribusi', 'sub' => 'satuan berbeda, tidak dijumlahkan', 'icon' => 'bi-box-seam'],
                    ['label' => 'Rehabilitasi', 'value' => count($rehab), 'unit' => 'kegiatan', 'sub' => 'anggaran tercatat', 'icon' => 'bi-clipboard-check'],
                    ['label' => 'Rekonstruksi', 'value' => count($recon), 'unit' => 'proyek', 'sub' => 'anggaran tercatat', 'icon' => 'bi-kanban'],
                ],
                'korban' => collect($victims)->map(fn ($jumlah, $jenis) => ['jenis' => ucfirst($jenis), 'jumlah' => number_format($jumlah, 0, ',', '.'), 'keterangan' => '-'])->values()->all(),
                'kerusakan' => array_map(fn ($row) => ['objek' => ucfirst($row['objek']), 'tingkat' => ucfirst($row['tingkat']), 'unit' => $row['unit'], 'estimasi' => 'Rp '.number_format($row['kerugian'], 0, ',', '.'), 'lokasi' => $event['wilayah']], $damage),
                'bantuan' => array_map(fn ($row) => ['tanggal' => '-', 'jenis' => ucfirst($row['jenis']), 'sumber' => $row['sumber'], 'jumlah' => $row['jumlah'], 'satuan' => $row['satuan'], 'penerima' => $row['penerima'] ?: '-', 'lokasi' => $row['lokasi']], $aid),
                'rehabilitasi' => array_map(fn ($row) => ['jenis' => ucfirst($row['jenis']), 'lokasi' => $event['wilayah'], 'anggaran' => 'Rp '.number_format($row['anggaran'], 0, ',', '.'), 'sumber' => '-', 'status' => ucfirst($row['status']), 'progres' => $row['persen'].'%'], $rehab),
                'rekonstruksi' => array_map(fn ($row) => ['proyek' => $row['nama'], 'jenis' => ucfirst($row['jenis']), 'kontraktor' => '-', 'anggaran' => 'Rp '.number_format($row['anggaran'], 0, ',', '.'), 'target' => '-', 'progres' => $row['persen'].'%', 'status' => ucfirst($row['status'])], $recon),
                'riwayat' => [],
            ];
        }
        $namaKejadian = $detail['judul'] ?? 'Detail Kejadian';

        return view('Ketangguhan-Bencana.detail-kejadian', compact('filters', 'statusChips', 'detail', 'id', 'namaKejadian'));
    }

    public function daftarKejadian()
    {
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
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted'], ['label' => 'Diperbarui: '.date('d M Y H:i'), 'tone' => 'muted']];

        return view('Ketangguhan-Bencana.daftar-kejadian', compact('statusChips', 'wilayah', 'kejadian'));
    }

    public function kejadianDampak()
    {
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
                $damage[$key] = ['objek' => ucfirst($key), 'ringan' => 0, 'berat' => 0];
            } $damage[$key][str_contains($row['tingkat_kerusakan'], 'ringan') ? 'ringan' : 'berat'] += (int) $row['jumlah_unit'];
        }
        $tahun = [2024, 2025, 2026];
        $counts = $this->query->kejadianPerTahun($tahun);
        $dead = $this->query->korbanMeninggalPerTahun($tahun);
        $units = $this->query->unitKerusakanPerTahun($tahun);
        $loss = $this->query->estimasiKerugianPerTahun($tahun);
        $fmt = fn ($v) => $v >= 1e9 ? 'Rp '.number_format($v / 1e9, 1, ',', '.').' M' : 'Rp '.number_format($v, 0, ',', '.');
        $filters = ['periode' => 'Seluruh periode', 'bandingkan' => 'Tahun 2025', 'posisi' => date('d M Y').' (terbaru)', 'wilayah' => 'Semua wilayah'];
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted']];
        $delta = fn ($a, $b) => $b ? (($a - $b >= 0 ? '+' : '').round(($a - $b) / $b * 100).'%') : '—';
        $kpis = [['label' => 'Kejadian', 'value' => $counts[2026] ?? 0, 'unit' => 'Tahun 2026', 'delta' => $delta($counts[2026] ?? 0, $counts[2025] ?? 0), 'tone' => 'flat', 'note' => 'DWH', 'icon' => 'bi-exclamation-triangle'], ['label' => 'Korban Meninggal', 'value' => $dead[2026] ?? 0, 'unit' => 'jiwa · 2026', 'delta' => $delta($dead[2026] ?? 0, $dead[2025] ?? 0), 'tone' => 'up', 'note' => 'DWH', 'icon' => 'bi-person-dash'], ['label' => 'Unit Objek Rusak', 'value' => $units[2026] ?? 0, 'unit' => 'unit · 2026', 'delta' => $delta($units[2026] ?? 0, $units[2025] ?? 0), 'tone' => 'up', 'note' => 'DWH', 'icon' => 'bi-buildings'], ['label' => 'Estimasi Kerugian', 'value' => $fmt($loss[2026] ?? 0), 'unit' => 'tercatat · 2026', 'delta' => $delta($loss[2026] ?? 0, $loss[2025] ?? 0), 'tone' => 'up', 'note' => 'DWH', 'icon' => 'bi-info-circle']];
        $victimMap = $this->query->korbanPerKejadian(array_column($events, 'bencana_key'));
        $damageMap = $this->query->kerusakanPerKejadian(array_column($events, 'bencana_key'));
        $quarters = ["Q1'24", "Q2'24", "Q3'24", "Q4'24", "Q1'25", "Q2'25", "Q3'25", "Q4'25", "Q1'26", "Q2'26", "Q3'26", "Q4'26"];
        $berat = array_fill(0, 12, 0);
        $meninggal = array_fill(0, 12, 0);
        $severityNum = ['ringan' => 0, 'sedang' => 1, 'berat' => 2];
        $scatter = [];
        $deathsPerEvent = [];
        foreach ($events as $event) {
            $ts = strtotime($event['tanggal']);
            $idx = (date('Y', $ts) - 2024) * 4 + (intdiv((int) date('n', $ts) - 1, 3));
            if ($idx < 0 || $idx > 11) {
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
        $beratChart = ['labels' => $quarters, 'berat' => $berat, 'previous' => array_fill(0, 12, null)];
        $meninggalChart = ['labels' => $quarters, 'data' => $meninggal, 'previous' => array_fill(0, 12, null)];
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
        $quality = [['sumber' => 'fact_korban/fact_kerusakan', 'etl' => date('d M Y H:i'), 'status' => 'Berhasil', 'tone' => 'done', 'kelengkapan' => 'Agregat per kejadian', 'dampak' => 'Penyebut penduduk/rumah belum tersedia']];

        return view('Ketangguhan-Bencana.kejadian-dampak', compact('filters', 'statusChips', 'kpis', 'beratChart', 'meninggalChart', 'scatter', 'pareto', 'victimMatrix', 'damage', 'quality'));
    }

    public function distribusiBantuan()
    {
        $events = $this->query->daftarKejadian();
        $eventMap = [];
        foreach ($events as $event) {
            $eventMap[$event['bencana_key']] = $event;
        }
        $dateMap = collect($this->query->tableRows('dim_waktu'))->pluck('tanggal', 'waktu_key')->all();
        $aidRows = $this->query->tableRows('fact_bantuan');
        $quarters = ["Q1'24", "Q2'24", "Q3'24", "Q4'24", "Q1'25", "Q2'25", "Q3'25", "Q4'25", "Q1'26", "Q2'26", "Q3'26", "Q4'26"];
        $quarterAid = array_fill(0, 12, 0);
        $quarterEvents = array_fill(0, 12, 0);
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
            $idx = (date('Y', $date) - 2024) * 4 + intdiv((int) date('n', $date) - 1, 3);
            if ($idx >= 0 && $idx < 12) {
                $quarterAid[$idx]++;
            }
            $aidByEvent[$key] = ($aidByEvent[$key] ?? 0) + 1;
            if ($aidDate) {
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
            $units[$type.'|'.$unit]['jumlah'] = ($units[$type.'|'.$unit]['jumlah'] ?? 0) + (float) $row['jumlah_bantuan'];
        }
        foreach ($aidRows as $row) {
            $event = $eventMap[(int) $row['bencana_key']] ?? null;
            if (! $event) {
                continue;
            }
            $aidDate = $dateMap[$row['waktu_key']] ?? null;
            $date = $aidDate ? strtotime($aidDate) : strtotime($event['tanggal']);
            $idx = (date('Y', $date) - 2024) * 4 + intdiv((int) date('n', $date) - 1, 3);
            if ($idx >= 0 && $idx < 12) {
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
        $cakupan = ['dengan' => $withAid, 'tanpa' => $withoutAid, 'tanpaCatatan' => array_values(array_map(fn ($event) => ucfirst($event['jenis']).' '.$event['wilayah'], array_filter($events, fn ($event) => ! isset($aidByEvent[$event['bencana_key']])))), 'medianPengungsi' => 'Tidak tersedia'];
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
        $overTarget = count(array_filter($allResponseDays, fn ($days) => $days > 3));
        $kpis = [['label' => 'Catatan Distribusi', 'value' => $totalAid, 'unit' => 'catatan · seluruh periode', 'delta' => '', 'tone' => 'flat', 'note' => 'DWH', 'icon' => 'bi-box-seam'], ['label' => 'Median Waktu Respons', 'value' => $medianResponse === null ? '—' : number_format($medianResponse, 1, ',', '.').' hari', 'unit' => 'dari kejadian dengan catatan bantuan', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Kejadian Menerima Bantuan', 'value' => $withAid.'/'.count($events), 'unit' => 'kejadian', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-check2-circle'], ['label' => 'Respons Melebihi Target', 'value' => $overTarget.' dari '.count($allResponseDays), 'unit' => 'kejadian dengan respons > 3 hari', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-exclamation-triangle']];
        $filters = ['periode' => 'Seluruh periode', 'bandingkan' => 'Tidak tersedia', 'posisi' => date('d M Y').' (terbaru)', 'wilayah' => 'Semua wilayah'];
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted']];
        $distribusiChart = ['labels' => $quarters, 'catatan' => $quarterAid, 'previous' => array_fill(0, 12, null), 'kejadian' => $quarterEvents];
        $responsTahun = ['labels' => ['2024', '2025', '2026'], 'data' => array_map(fn ($year) => $responseYearMedian[$year] ?? null, [2024, 2025, 2026])];
        $quality = [['sumber' => 'fact_bantuan', 'etl' => date('d M Y H:i'), 'status' => 'Berhasil', 'tone' => 'done', 'kelengkapan' => count($aidRows).' baris tersedia', 'dampak' => 'Respons tidak dihitung karena tanggal bantuan tidak tersedia']];

        return view('Ketangguhan-Bencana.distribusi-bantuan', compact('filters', 'statusChips', 'kpis', 'distribusiChart', 'responsTahun', 'responsJenis', 'responsKejadian', 'cakupan', 'rasioWilayah', 'komposisi', 'jumlahBantuan', 'quality'));
    }

    public function rehabilitasi()
    {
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
        $keterlambatan = [];
        $delayCount = null;
        $delayAverage = null;
        $filters = ['periode' => 'Data saat ini', 'bandingkan' => 'Tidak tersedia', 'posisi' => date('d M Y').' (terbaru)', 'wilayah' => 'Semua wilayah'];
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted'], ['label' => 'Snapshot historis belum tersedia', 'tone' => 'warn']];
        $kpis = [['label' => 'Total Kegiatan', 'value' => $count, 'unit' => 'dari DWH', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clipboard-check'], ['label' => 'Tingkat Penyelesaian', 'value' => $count ? round($done / $count * 100).'%' : '—', 'unit' => $done.' dari '.$count.' selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Rata-rata Progres', 'value' => $avg.'%', 'unit' => 'rata-rata saat ini', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-percent'], ['label' => 'Keterlambatan', 'value' => $delayAverage === null ? '—' : $delayAverage.' hari', 'unit' => $delayCount.' kegiatan melewati jadwal', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock-history']];
        $progresWaktu = [];
        $delayByType = [];
        foreach ($rows as $row) {
            if ($row['tanggal_mulai'] && $row['tanggal_selesai'] && strtolower($row['status_pelaksanaan']) !== 'selesai') {
                $start = strtotime($row['tanggal_mulai']);
                $end = strtotime($row['tanggal_selesai']);
                $total = $end - $start;
                if ($total > 0) {
                    $waktu = (int) round(max(0, min(100, (time() - $start) / $total * 100)));
                    $progres = (int) $row['persentase_penyelesaian'];
                    $tone = $progres >= $waktu - 5 ? 'ok' : ($progres < $waktu - 25 ? 'far' : 'late');
                    $progresWaktu[] = ['waktu' => $waktu, 'progres' => $progres, 'tone' => $tone];
                }
                if ($end < time()) {
                    $type = $row['jenis_rehabilitasi'] ?: 'Tidak tercatat';
                    $delayByType[$type]['jumlah'] = ($delayByType[$type]['jumlah'] ?? 0) + 1;
                    $delayByType[$type]['hari'] = max($delayByType[$type]['hari'] ?? 0, (int) floor((time() - $end) / 86400));
                }
            }
        }
        $keterlambatan = [];
        foreach ($delayByType as $jenis => $data) {
            $keterlambatan[] = ['jenis' => $jenis, 'hari' => $data['hari'], 'jumlah' => $data['jumlah']];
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
        $quality = [['sumber' => 'fact_rehabilitasi', 'etl' => date('d M Y H:i'), 'status' => 'Berhasil', 'tone' => 'done', 'kelengkapan' => 'Data fact tersedia', 'dampak' => 'Snapshot historis belum tersedia']];

        return view('Ketangguhan-Bencana.rehabilitasi', compact('filters', 'statusChips', 'kpis', 'keterlambatan', 'progresWaktu', 'perbaikanRumah', 'statusPelaksanaan', 'anggaran', 'quality'));
    }

    public function rekonstruksi()
    {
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
        $delayByType = [];
        foreach ($rows as $row) {
            $target = $row['tanggal_target_selesai'] ? strtotime($row['tanggal_target_selesai']) : null;
            if ($target && strtolower($row['status_proyek']) !== 'selesai' && $target < time()) {
                $type = $row['jenis_pembangunan'] ?: 'Tidak tercatat';
                $delayByType[$type]['jumlah'] = ($delayByType[$type]['jumlah'] ?? 0) + 1;
                $delayByType[$type]['hari'] = max($delayByType[$type]['hari'] ?? 0, (int) floor((time() - $target) / 86400));
            }
        }
        $keterlambatan = [];
        foreach ($delayByType as $jenis => $data) {
            $keterlambatan[] = ['jenis' => $jenis, 'hari' => $data['hari'], 'jumlah' => $data['jumlah']];
        }
        $filters = ['periode' => 'Data saat ini', 'bandingkan' => 'Tidak tersedia', 'posisi' => date('d M Y').' (terbaru)', 'wilayah' => 'Semua wilayah'];
        $statusChips = [['label' => 'Data dari server dwh', 'tone' => 'muted'], ['label' => 'Snapshot historis belum tersedia', 'tone' => 'warn']];
        $kpis = [['label' => 'Total Proyek', 'value' => $count, 'unit' => 'dari DWH', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-kanban'], ['label' => 'Tingkat Penyelesaian', 'value' => $count ? round($done / $count * 100).'%' : '—', 'unit' => $done.' dari '.$count.' selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-check2-circle'], ['label' => 'Tepat Waktu', 'value' => ($doneDated = array_sum(array_column($tepatWaktuJenis, 'selesai'))) ? round($onTime / $doneDated * 100).'%' : '—', 'unit' => $onTime.' dari '.$doneDated.' proyek selesai', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-clock'], ['label' => 'Rata-rata Progres', 'value' => $avg.'%', 'unit' => 'rata-rata saat ini', 'delta' => '', 'tone' => 'flat', 'note' => '', 'icon' => 'bi-percent']];
        $quarters = ["Q1'24", "Q2'24", "Q3'24", "Q4'24", "Q1'25", "Q2'25", "Q3'25", "Q4'25", "Q1'26", "Q2'26", "Q3'26", "Q4'26"];
        $quarterEnd = [];
        foreach ([2024, 2025, 2026] as $yearIndex => $year) {
            foreach ([3, 6, 9, 12] as $quarter => $month) {
                $quarterEnd[(($year - 2024) * 4) + $quarter] = strtotime(sprintf('%04d-%02d-01 23:59:59', $year, $month).' +1 month -1 second');
            }
        }
        $incTarget = array_fill(0, 12, 0);
        $incAktual = array_fill(0, 12, 0);
        foreach ($rows as $row) {
            if ($row['tanggal_target_selesai']) {
                $ts = strtotime($row['tanggal_target_selesai']);
                $idx = (date('Y', $ts) - 2024) * 4 + intdiv((int) date('n', $ts) - 1, 3);
                if ($idx >= 0 && $idx < 12) {
                    $incTarget[$idx]++;
                }
            }
            if (strtolower($row['status_proyek']) === 'selesai' && $row['tanggal_selesai_aktual']) {
                $ts = strtotime($row['tanggal_selesai_aktual']);
                $idx = (date('Y', $ts) - 2024) * 4 + intdiv((int) date('n', $ts) - 1, 3);
                if ($idx >= 0 && $idx < 12) {
                    $incAktual[$idx]++;
                }
            }
        }
        $targetAktual = ['labels' => $quarters, 'target' => [], 'aktual' => []];
        $sumTarget = 0;
        $sumAktual = 0;
        for ($i = 0; $i < 12; $i++) {
            $sumTarget += $incTarget[$i];
            $sumAktual += $incAktual[$i];
            $targetAktual['target'][] = $sumTarget;
            $targetAktual['aktual'][] = $sumAktual;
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
        $quality = [['sumber' => 'fact_rekonstruksi', 'etl' => date('d M Y H:i'), 'status' => 'Berhasil', 'tone' => 'done', 'kelengkapan' => 'Data fact tersedia', 'dampak' => 'Snapshot historis belum tersedia']];

        return view('Ketangguhan-Bencana.rekonstruksi', compact('filters', 'statusChips', 'kpis', 'targetAktual', 'keterlambatan', 'tepatWaktuJenis', 'per1kUnit', 'statusProyek', 'anggaran', 'quality'));
    }
}

<?php

namespace App\Http\Controllers\Ketenagakerjaan;

use App\Http\Controllers\Controller;
use App\Services\KetenagakerjaanQueryService;
use Illuminate\Http\Request;

class KetenagakerjaanController extends Controller
{
    public const PAGES = [
        'informasi-pasar-kerja' => 'Informasi Pasar Kerja',
        'pelatihan-penempatan' => 'Pelatihan & Penempatan',
        'hubungan-industrial' => 'Hubungan Industrial',
    ];

    public const TYPES = ['lowongan' => 'Lowongan', 'pelatihan' => 'Pelatihan', 'kasus' => 'Kasus HI'];

    public function __construct(private KetenagakerjaanQueryService $service) {}

    private function context(Request $request): array
    {
        $request->validate([
            'tahun' => 'nullable|digits:4', 'banding' => 'nullable|digits:4', 'asal' => 'nullable|string', 'wilayah' => 'nullable|string|max:80',
            'jenis' => 'nullable|in:lowongan,pelatihan,kasus', 'q' => 'nullable|string|max:100',
            'urut' => 'nullable|in:nama,pencari,penempatan,pelatihan', 'isi' => 'nullable|boolean',
            'daftar' => 'nullable|boolean', 'status' => 'nullable|string|max:80',
        ]);
        $data = $this->service->load();
        $origin = substr($request->route()->getName(), 7);
        if (! isset(self::PAGES[$origin])) {
            $origin = isset(self::PAGES[$request->asal]) ? $request->asal : array_key_first(self::PAGES);
        }
        $sources = match ($origin) {
            'hubungan-industrial' => ['cases'],
            'pelatihan-penempatan' => ['programs', 'entries'],
            default => ['jobs', 'placements'],
        };
        $years = collect($sources)
            ->flatMap(fn ($key) => $data[$key]->pluck('date'))->filter()
            ->map(fn ($date) => substr($date, 0, 4))->unique()->sortDesc()->values();
        $year = $request->query('tahun');
        $selected = fn ($row) => ! $year || str_starts_with($row->date ?? '', $year);
        $regions = collect(json_decode(file_get_contents(public_path('aceh-regencies.json')))->features)
            ->pluck('properties.name')->sort()->values();
        $region = $request->query('wilayah');
        abort_if($region && ! $regions->contains($region), 404);
        $browse = array_filter(['asal' => $origin, 'tahun' => $year, 'wilayah' => $region, 'banding' => $request->query('banding')]);
        $all = $data;
        foreach (['jobs', 'programs', 'entries', 'cases', 'placements'] as $key) {
            $data[$key] = $all[$key]->filter($selected);
        }
        if ($region) {
            foreach (['people', 'entries', 'placements'] as $key) {
                $data[$key] = $data[$key]->where('region', $region);
            }
        }
        $valid = $all['placements']->where('valid', true)->whereIn('job', $data['jobs']->keys());
        $workers = $data['companies']->sum('permanent') + $data['companies']->sum('contract');
        $percent = fn ($n, $d) => $d ? round(100 * $n / $d, 1).'%' : '—';
        $types = self::TYPES;

        return $data + compact('origin', 'year', 'years', 'regions', 'region', 'browse', 'all', 'valid', 'workers', 'percent', 'types');
    }

    public function dashboard(Request $request)
    {
        $data = $this->context($request);
        $data['title'] = self::PAGES[$data['origin']];
        $data['comparison'] = [];
        if ($data['year'] && $request->banding && $data['year'] !== $request->banding) {
            foreach ([$data['year'], $request->banding] as $year) {
                $byYear = fn ($key) => $data['all'][$key]->filter(fn ($r) => str_starts_with($r->date ?? '', $year));
                $local = fn ($key) => $data['region'] ? $byYear($key)->where('region', $data['region']) : $byYear($key);
                $data['comparison'][$year] = match ($data['origin']) {
                    'hubungan-industrial' => [
                        'Laporan' => $byYear('cases')->count(),
                        'Selesai' => $byYear('cases')->where('status', 'Selesai')->count(),
                        'Eskalasi pengadilan' => $byYear('cases')->where('status', 'Eskalasi Pengadilan')->count(),
                    ],
                    'pelatihan-penempatan' => [
                        'Program' => $byYear('programs')->count(),
                        'Pendaftaran' => $local('entries')->count(),
                        'Peserta unik' => $local('entries')->unique('person')->count(),
                    ],
                    default => [
                        'Lowongan' => $byYear('jobs')->count(),
                        'Kuota' => $byYear('jobs')->sum('quota'),
                        'Penempatan' => $local('placements')->count(),
                    ],
                };
            }
        }

        return view('Ketenagakerjaan.dashboard', $data);
    }

    public function records(Request $request)
    {
        $data = $this->context($request);
        $search = mb_strtolower(trim($request->query('q', '')));
        $summary = $data['regions']->map(fn ($name) => [
            'nama' => $name,
            'pencari' => $data['all']['people']->where('region', $name)->count(),
            'penempatan' => $data['all']['placements']->where('region', $name)->filter(fn ($r) => str_starts_with($r->date ?? '', $data['year'] ?? ''))->count(),
            'pelatihan' => $data['all']['entries']->where('region', $name)->filter(fn ($r) => str_starts_with($r->date ?? '', $data['year'] ?? ''))->count(),
        ])->filter(fn ($row) => str_contains(mb_strtolower($row['nama']), $search)
            && (! $request->boolean('isi') || $row['pencari'] + $row['penempatan'] + $row['pelatihan']));
        $sort = $request->query('urut', 'pencari');
        $summary = $sort === 'nama' ? $summary->sortBy('nama') : $summary->sortByDesc($sort);
        // A residential selection only identifies associated placements and enrollments.
        $groups = [
            'lowongan' => $data['region'] ? $data['all']['jobs']->only($data['placements']->pluck('job')->all()) : $data['jobs'],
            'pelatihan' => $data['region'] ? $data['all']['programs']->only($data['entries']->pluck('program')->all()) : $data['programs'],
            'kasus' => $data['region'] ? collect() : $data['cases'],
        ];
        $records = collect();
        foreach ($groups as $type => $rows) {
            if ($request->jenis && $request->jenis !== $type) {
                continue;
            }
            foreach ($rows as $row) {
                $row->type = $type;
                $records->push($row);
            }
        }
        $statuses = $records->pluck('status')->unique();
        $records = $records->filter(fn ($r) => (! $request->status || $r->status === $request->status)
            && str_contains(mb_strtolower(implode(' ', [$r->title, $r->sector, $r->employer ?? ''])), $search))->sortByDesc('date');

        return view('Ketenagakerjaan.records', $data + compact('summary', 'records', 'statuses') + ['title' => 'Daftar Catatan']);
    }

    public function detail(Request $request, string $type, string $id)
    {
        $data = $this->context($request);
        $key = ['lowongan' => 'jobs', 'pelatihan' => 'programs', 'kasus' => 'cases'][$type];
        $record = $data['all'][$key]->firstWhere('id', $id);
        abort_unless($record, 404);
        $company = $data['companies']->firstWhere('company', $record->company ?? null);

        return view('Ketenagakerjaan.detail',$data + compact('type','record','company') + ['title' => 'Detail Catatan']);
    }
}

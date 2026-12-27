@extends('layouts.app')

@push('styles')
    <style>
        :root { --ov-line: #e5e7eb; --ov-teal-ink: #0d9488; }
        .ov-wrap { max-width: 1500px; }
        .ov-badge { display: inline-flex; align-items: center; gap: .35rem; font-size: .72rem; font-weight: 700; padding: .28rem .6rem; border-radius: .4rem; line-height: 1; }
        .ov-badge.teal { background: #e7f6f3; color: #0d7a70; border: 1px solid #c7ece5; }
        .ov-badge.amber { background: #fdf3e2; color: #a86b12; border: 1px solid #f5e2c2; }
        .ov-badge-dot { width: .42rem; height: .42rem; border-radius: 50%; display: inline-block; }
        .ov-title { font-size: 2.15rem; font-weight: 800; color: #111827; letter-spacing: -.02em; margin: .35rem 0 .2rem; line-height: 1.15; }
        .ov-title .accent { color: var(--ov-teal-ink); }
        .ov-chip { display: inline-flex; align-items: center; font-size: .72rem; color: #64748b; padding: .2rem .55rem; border-radius: .25rem; background: #fff; border: 1px solid #e5e7eb; }
        .ov-chip.warn { background: #fff9ef; color: #a86b12; border-color: #eadfc9; }
        .ov-card { background: #fff; border: 1px solid var(--ov-line); border-radius: .75rem; }
        .ov-note { font-size: .7rem; color: #8a94a3; }
        .df-banner { background: #fff8ee; border: 1px solid #f0e2c4; border-radius: .7rem; padding: .75rem .9rem; }
        .df-banner h2 { font-size: .95rem; font-weight: 700; color: #a86b12; margin: 0; }
        .df-banner p { font-size: .78rem; color: #8a6a32; margin: .15rem 0 0; }
        .df-go { font-size: .78rem; font-weight: 700; color: #1f2937; background: #fff; border: 1px solid #e5d3ae; border-radius: .45rem; padding: .4rem .7rem; text-decoration: none; white-space: nowrap; }
        .df-go:hover { background: #fffdf8; color: #111827; }
        .df-search, .df-toggle { font-size: .82rem; border: 1px solid #d1d9e2; border-radius: .45rem; padding: .38rem .7rem; background: #fff; color: #334155; }
        .df-sorts { display: inline-flex; border: 1px solid #d1d9e2; border-radius: .45rem; overflow: hidden; }
        .df-sorts button { border: 0; background: #fff; font-size: .75rem; font-weight: 600; color: #475569; padding: .38rem .7rem; }
        .df-sorts button.on { background: #0d9488; color: #fff; }
        .ov-table { margin: 0; }
        .ov-table thead th { font-size: .75rem; color: #6b7280; font-weight: 600; border-bottom: 1px solid var(--ov-line); white-space: nowrap; }
        .ov-table tbody td { font-size: .8rem; color: #334155; vertical-align: middle; border-color: #eef2f7; }
        .ov-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ov-table tbody tr.link { cursor: pointer; }
        .ov-table tbody tr.link:hover { background: #f8fafc; }
        .bdg { font-size: .66rem; font-weight: 700; padding: .16rem .45rem; border-radius: 999px; white-space: nowrap; }
        .bdg.berat, .bdg.darurat { background: #fde8e6; color: #b42318; }
        .bdg.sedang, .bdg.pemulihan { background: #fdf6e7; color: #a86b12; }
        .bdg.ringan, .bdg.selesai { background: #e7f5ec; color: #2f855a; }
        .df-sum { display: flex; gap: 1.2rem; flex-wrap: wrap; font-size: .78rem; color: #475569; }
        .df-sum b { color: #0f172a; font-size: .95rem; }
        .df-back { font-size: .82rem; font-weight: 600; color: #334155; background: #fff; border: 1px solid #d1d9e2; border-radius: .45rem; padding: .38rem .7rem; }
    </style>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bencana.css') }}">
@endpush

@section('content')
    <div class="container-fluid px-4 py-3 ov-wrap">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="{{ route('index') }}" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.overview', $filters['active']) }}" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.kejadian-dampak', $filters['active']) }}" class="text-decoration-none text-dark">Kejadian &amp; Dampak</a></li>
                <li class="breadcrumb-item active" aria-current="page">Daftar Kejadian</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ov-badge teal"><span class="ov-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="ov-badge amber"><span class="ov-badge-dot" style="background:#d99a2b;"></span> Gudang data Aceh · DWH</span>
        </div>
        <h1 class="ov-title">Daftar <span class="accent">Kejadian</span></h1>

        @include('Ketangguhan-Bencana.filters')

        <div id="stageWilayah">
            <div class="df-banner d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <div>
                    <h2>Kejadian per Wilayah</h2>
                    <p>Pilih kabupaten/kota untuk melihat semua kejadian di wilayah itu.</p>
                </div>
                <button type="button" class="df-go" id="lihatSemua">Lihat semua kejadian ›</button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <input type="search" id="cariWilayah" class="df-search" placeholder="Cari kabupaten/kota">
                <button type="button" class="df-toggle" id="onlyEv" @if(isset($filters['active']['wilayah'])) hidden @endif>Hanya wilayah dengan kejadian: aktif</button>
                <span class="ov-note">Urutkan:</span>
                <div class="df-sorts" id="sorts">
                    <button type="button" data-sort="kejadian" class="on">Jumlah kejadian</button>
                    <button type="button" data-sort="meninggal">Korban meninggal</button>
                    <button type="button" data-sort="kerugian">Kerugian</button>
                    <button type="button" data-sort="nama">Nama</button>
                </div>
            </div>
            <div class="ov-card">
                <div class="table-responsive">
                    <table class="table ov-table mb-0">
                        <thead>
                            <tr>
                                <th>Wilayah</th><th class="num">Kejadian</th><th class="num">Meninggal</th>
                                <th class="num">Mengungsi</th><th class="num">Unit rusak</th><th class="num">Kerugian</th>
                                <th class="num">Kejadian terakhir</th><th></th>
                            </tr>
                        </thead>
                        <tbody id="wilayahBody"></tbody>
                    </table>
                </div>
                <p class="ov-note px-3 py-2 mb-0">Angka dihitung dari seluruh kejadian pada periode data; wilayah dipetakan dari lokasi teks ke kabupaten/kota.</p>
            </div>
        </div>

        <div id="stageDaftar" class="d-none">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <button type="button" class="df-back" id="kembaliWilayah">‹ Semua wilayah</button>
                <span class="ov-note" id="judulWilayah"></span>
            </div>
            <div class="df-sum mb-2" id="ringkasan"></div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <input type="search" id="cariKejadian" class="df-search" placeholder="Cari kejadian">
                <select id="fJenis" class="df-search"><option value="">Semua jenis</option></select>
                <select id="fKeparahan" class="df-search">
                    <option value="">Semua keparahan</option>
                    <option>Ringan</option><option>Sedang</option><option>Berat</option>
                </select>
                <select id="fStatus" class="df-search">
                    <option value="">Semua status</option>
                    <option>Tanggap darurat</option><option>Pemulihan</option><option>Selesai</option>
                </select>
            </div>
            <div class="ov-card">
                <div class="table-responsive">
                    <table class="table ov-table mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th><th>Kejadian</th><th>Lokasi</th><th>Keparahan</th><th>Status</th>
                                <th>Korban</th><th class="num">Unit rusak</th><th class="num">Kerugian</th><th class="num">Bantuan</th>
                            </tr>
                        </thead>
                        <tbody id="kejadianBody"></tbody>
                    </table>
                </div>
                <p class="ov-note px-3 py-2 mb-0 d-none" id="kosong">Tidak ada kejadian yang cocok dengan filter.</p>
            </div>
        </div>

        <p class="ov-note mt-3 mb-0">Sumber data: dwh.dim_bencana, dwh.fact_korban, dwh.fact_kerusakan, dwh.fact_bantuan · Periode: mengikuti tanggal pada warehouse. Angka merupakan data yang tersedia di warehouse.</p>
    </div>
@endsection

@push('scripts')
    <script>
        const wilayah = @json($wilayah);
        const kejadian = @json($kejadian);
        const detailUrl = @json(route('ketangguhan-bencana.detail-kejadian', ['id' => '__ID__'] + $filters['active']));

        const fmt = (n) => Number(n).toLocaleString('id-ID');
        const rupiah = (s) => {
            const m = String(s).replace(/\./g, '').match(/[\d]+/);
            return m ? Number(m[0]) : 0;
        };

        let onlyWith = true;
        let sortKey = 'kejadian';
        let wilayahAktif = null;

        function renderWilayah() {
            const q = document.getElementById('cariWilayah').value.trim().toLowerCase();
            const rows = wilayah
                .filter((w) => (!onlyWith || w.kejadian > 0) && w.nama.toLowerCase().includes(q))
                .sort((a, b) => {
                    if (sortKey === 'nama') return a.nama.localeCompare(b.nama, 'id');
                    if (sortKey === 'kerugian') return rupiah(b.kerugian) - rupiah(a.kerugian);
                    return b[sortKey] - a[sortKey] || a.nama.localeCompare(b.nama, 'id');
                });
            document.getElementById('wilayahBody').innerHTML = rows.map((w) => `
                <tr class="link" data-wilayah="${w.nama}">
                    <td class="fw-semibold">${w.nama}</td>
                    <td class="num">${fmt(w.kejadian)}</td>
                    <td class="num">${fmt(w.meninggal)}</td>
                    <td class="num">${fmt(w.mengungsi)}</td>
                    <td class="num">${fmt(w.unit)}</td>
                    <td class="num">${w.kerugian}</td>
                    <td class="num">${w.terakhir}</td>
                    <td class="text-end text-muted">›</td>
                </tr>`).join('');
        }

        function bukaDaftar(nama) {
            wilayahAktif = nama;
            document.getElementById('stageWilayah').classList.add('d-none');
            document.getElementById('stageDaftar').classList.remove('d-none');
            document.getElementById('judulWilayah').textContent = nama ? nama : 'Semua wilayah';
            renderKejadian();
        }

        function renderKejadian() {
            const q = document.getElementById('cariKejadian').value.trim().toLowerCase();
            const jenis = document.getElementById('fJenis').value;
            const kep = document.getElementById('fKeparahan').value;
            const st = document.getElementById('fStatus').value;
            const rows = kejadian.filter((k) =>
                (!wilayahAktif || k.wilayah === wilayahAktif) &&
                (!jenis || k.jenis === jenis) &&
                (!kep || k.keparahan === kep) &&
                (!st || k.status === st) &&
                (k.nama + k.lokasi).toLowerCase().includes(q)
            );
            const tone = { Berat: 'berat', Sedang: 'sedang', Ringan: 'ringan', 'Tanggap darurat': 'darurat', Pemulihan: 'pemulihan', Selesai: 'selesai' };
            document.getElementById('kejadianBody').innerHTML = rows.map((k) => `
                <tr class="link" data-id="${k.id}">
                    <td>${k.tanggal}</td>
                    <td><div class="fw-semibold">${k.nama}</div><div class="ov-note">${k.jenis}</div></td>
                    <td>${k.lokasi}</td>
                    <td><span class="bdg ${tone[k.keparahan] || ''}">${k.keparahan}</span></td>
                    <td><span class="bdg ${tone[k.status] || ''}">${k.status}</span></td>
                    <td class="ov-note">${k.korban}</td>
                    <td class="num">${k.unit}</td>
                    <td class="num">${k.kerugian}</td>
                    <td class="num">${k.bantuan}</td>
                </tr>`).join('');
            document.getElementById('kosong').classList.toggle('d-none', rows.length > 0);
            const sum = (key) => rows.reduce((a, r) => a + (key === 'kerugian' ? rupiah(r.kerugian) : Number(String(r[key]).replace(/\./g, '')) || 0), 0);
            document.getElementById('ringkasan').innerHTML = [
                ['Kejadian', rows.length],
                ['Meninggal', rows.reduce((a, r) => a + Number(r.korban.split('·')[0]), 0)],
                ['Mengungsi', rows.reduce((a, r) => a + Number(r.korban.split('·')[3].replace(/\./g, '')), 0)],
                ['Unit rusak', sum('unit')],
                ['Kerugian', 'Rp ' + sum('kerugian').toLocaleString('id-ID')],
            ].map(([l, v]) => `<span>${l}<br><b>${typeof v === 'number' ? fmt(v) : v}</b></span>`).join('');
        }

        document.getElementById('wilayahBody').addEventListener('click', (e) => {
            const tr = e.target.closest('tr');
            if (tr) bukaDaftar(tr.dataset.wilayah);
        });
        document.getElementById('kejadianBody').addEventListener('click', (e) => {
            const tr = e.target.closest('tr');
            if (tr) window.location = detailUrl.replace('__ID__', tr.dataset.id);
        });
        document.getElementById('lihatSemua').addEventListener('click', () => bukaDaftar(null));
        document.getElementById('kembaliWilayah').addEventListener('click', () => {
            document.getElementById('stageDaftar').classList.add('d-none');
            document.getElementById('stageWilayah').classList.remove('d-none');
        });
        document.getElementById('cariWilayah').addEventListener('input', renderWilayah);
        document.getElementById('onlyEv').addEventListener('click', (e) => {
            onlyWith = !onlyWith;
            e.currentTarget.textContent = 'Hanya wilayah dengan kejadian: ' + (onlyWith ? 'aktif' : 'nonaktif');
            renderWilayah();
        });
        document.getElementById('sorts').addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            sortKey = btn.dataset.sort;
            document.querySelectorAll('#sorts button').forEach((b) => b.classList.toggle('on', b === btn));
            renderWilayah();
        });
        ['cariKejadian', 'fJenis', 'fKeparahan', 'fStatus'].forEach((id) => {
            document.getElementById(id).addEventListener('input', renderKejadian);
        });

        const jenis = [...new Set(kejadian.map((k) => k.jenis))];
        document.getElementById('fJenis').insertAdjacentHTML('beforeend', jenis.map((j) => `<option>${j}</option>`).join(''));
        renderWilayah();

        const awal = new URLSearchParams(window.location.search).get('buka');
        if (awal === 'semua') bukaDaftar(null);
        else if (awal) bukaDaftar(awal);
    </script>
@endpush

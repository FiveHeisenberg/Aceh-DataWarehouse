{{--
    Header + filter bar modul SDA & Lingkungan.
    Pola & ukuran kontrol mengikuti halaman Pendapatan Daerah (kepatuhan_tunggakan.blade.php):
    Tahun + Kategori + Daerah, lalu tombol Filter. Semua nilai dikirim sebagai GET
    sehingga controller bisa memfilter KPI, grafik, dan tabel dari satu sumber.
--}}
<form method="GET" action="{{ $action }}" id="filter-sda" class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-3">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">SDA &amp; Lingkungan</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0" style="color:#111827;">{{ $title }}</h1>
        <p class="mb-0 mt-1" style="font-size:.875rem;color:#6b7280;">{{ $subtitle }}</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-shrink-0 flex-wrap">
        <div>
            <label for="filter-tahun" class="visually-hidden">Tahun</label>
            <select name="tahun" id="filter-tahun" class="form-select form-select-sm shadow-sm" style="width:auto;">
                @forelse ($tahunList as $t)
                    <option value="{{ $t }}" @selected((int) $t === (int) $tahun)>{{ $t }}</option>
                @empty
                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                @endforelse
            </select>
        </div>
        <div>
            <label for="filter-kategori" class="visually-hidden">Kategori</label>
            <select name="kategori" id="filter-kategori" class="form-select form-select-sm shadow-sm" style="width:auto;min-width:180px;">
                <option value="Semua" @selected($kategori === 'Semua')>Semua Kategori</option>
                @foreach ($kategoriList as $k)
                    <option value="{{ $k }}" @selected($kategori === (string) $k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-wilayah" class="visually-hidden">Kabupaten/Kota</label>
            <select name="wilayah" id="filter-wilayah" class="form-select form-select-sm shadow-sm" style="width:auto;min-width:180px;">
                <option value="Semua" @selected($wilayah === 'Semua')>Semua Daerah</option>
                @foreach ($wilayahList as $w)
                    <option value="{{ $w }}" @selected($wilayah === $w)>{{ $w }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-sm text-white" style="background-color:#111827;border-color:#111827;">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
    </div>
</form>

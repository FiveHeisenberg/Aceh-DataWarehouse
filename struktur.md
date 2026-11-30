# Struktur & Arsitektur — Aceh Data Warehouse

Dokumen ini menjelaskan arsitektur **kondisi saat ini** proyek. Proyek ini adalah aplikasi
**Laravel 12 + Blade murni + Vanilla JS**: seluruh halaman dirender server-side oleh Blade dan
dihidupkan oleh JavaScript biasa (Leaflet + Chart.js) yang diload dari `public/js/`.

> Stack ini **tidak** memakai React, Inertia, atau TypeScript. Folder `components/`,
> `resources/js/Pages/`, dan file `.jsx` / `.tsx` tidak ada di repo ini.

---

## 1. Ringkasan

| Aspek | Nilai |
|---|---|
| Framework | Laravel 12.69.3 (PHP 8.2+) |
| View | Blade (Bootstrap 5 via CDN) |
| Frontend | Vanilla JS + Leaflet 1.9.4 + Chart.js (via CDN) — **bukan** lewat Vite |
| Asset bundler | Vite 7 + Tailwind CSS 4 (hanya `resources/css/app.css` + `resources/js/app.js`) |
| Database | Aiven MySQL 8.4 — star schema, 4 schema: `defaultdb`, `dwh`, `raw_data`, `staging_area` |
| Query ke DWH | **Query Builder** ke `dwh.*` (bukan Eloquent) |
| Export | `maatwebsite/excel` 4.x |
| Testing | PHPUnit 11 (SQLite in-memory) |
| Style | Laravel Pint (PSR-12) |

### Modul

| Modul | Status | Bentuk |
|---|---|---|
| **Dispenda** | ✅ Selesai | Blade: Dashboard (peta + tren), Data Tagihan, Objek Pajak, export Excel, modal detail |
| **Penduduk** | ✅ Selesai | Blade + API JSON (`/api/penduduk/*`) |
| **Kesehatan** | ⚠️ Kerangka | Controller + route saja, belum ada view |
| **Autentikasi** | ✅ | Login/registrasi, profil, manajemen user (tabel `db_auth.tb_user`) |

---

## 2. Peta Direktori

```
dwh/
├── app/
│   ├── Exports/
│   │   ├── ObjekPajakExport.php        # Excel objek pajak (maatwebsite/excel 4.x)
│   │   └── TagihanExport.php           # Excel tagihan
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── RegisteredUserController.php
│   │   │   ├── Dispenda/
│   │   │   │   └── DispendaController.php      # inti modul Dispenda
│   │   │   ├── Kesehatan/KesehatanController.php
│   │   │   ├── Penduduk/
│   │   │   │   ├── PendudukApiController.php   # 12 endpoint JSON
│   │   │   │   └── PendudukController.php
│   │   │   ├── Controller.php                  # base controller
│   │   │   ├── ManageUserController.php
│   │   │   └── ProfileController.php
│   │   └── Requests/
│   │       ├── UpdatePasswordRequest.php
│   │       └── UpdateProfileRequest.php
│   ├── Models/
│   │   ├── Penduduk/
│   │   │   ├── JumlahPenduduk.php
│   │   │   └── KartuKeluarga.php
│   │   ├── Role.php                      # koneksi db_auth, tabel tb_role
│   │   └── User.php                      # koneksi db_auth, tabel tb_user
│   ├── Providers/AppServiceProvider.php
│   └── Rules/UniqueAuthTable.php         # validasi unique lintas koneksi db_auth
│
├── bootstrap/
│   ├── app.php                           # registrasi route + middleware
│   ├── providers.php
│   └── cache/
│
├── config/                               # app, auth, cache, database, excel, filesystems,
│                                         # logging, mail, queue, services, session
├── database/
│   ├── factories/UserFactory.php
│   └── seeders/DatabaseSeeder.php        # buat user 'operator' kalau 'admin' belum ada
│                                         # ⚠️ tidak ada folder migrations — DB DWH
│                                         #   dibuat di sisi ETL, bukan lewat Laravel
│
├── public/
│   ├── aceh-regencies.json              # GeoJSON 23 kab/kota (properties.name) — dipakai peta Dispenda
│   ├── build/                            # output Vite (gitignored)
│   ├── hot                               # marker Vite dev server (gitignored)
│   ├── js/
│   │   ├── Dispenda/
│   │   │   ├── dashboard.js              # peta choropleth + Chart.js tren
│   │   │   ├── detail-modal.js           # modal detail tagihan / objek pajak
│   │   │   ├── filters.js                # auto-submit form filter
│   │   │   └── objek-pajak.js            # filter + tabel objek pajak
│   │   ├── Penduduk/
│   │   │   ├── aceh-kabupaten.geojson   # GeoJSON (properties.kode / properties.nama)
│   │   │   ├── jumlah_penduduk.js
│   │   │   ├── kartu_keluarga.js
│   │   │   └── map-leaflet.js
│   │   └── landing.js
│   ├── index.php
│   └── .htaccess
│
├── resources/
│   ├── css/app.css                       # Tailwind 4 + shadcn/ui variables (oklch)
│   ├── js/
│   │   ├── app.js                        # entry point Vite (hanya bootstrap axios)
│   │   └── bootstrap.js                  # set up axios global
│   └── views/
│       ├── layouts/app.blade.php         # root template (shared semua modul)
│       ├── Dispenda/
│       │   ├── dashboard.blade.php
│       │   ├── data_tagihan.blade.php
│       │   └── objek_pajak.blade.php
│       ├── Penduduk/
│       │   ├── jumlah_penduduk.blade.php
│       │   └── kartu_keluarga.blade.php
│       ├── index.blade.php               # landing / dashboard utama
│       ├── login.blade.php
│       ├── signin.blade.php
│       ├── manage-user.blade.php
│       └── profile.blade.php
│
├── routes/
│   ├── web.php                           # route auth + require routes/dispenda/web.php
│   ├── api.php                           # kosong
│   ├── console.php
│   ├── dispenda/
│   │   └── web.php                       # 8 route modul Dispenda
│   └── Penduduk/
│       ├── web.php
│       └── api.php
│
├── storage/                              # compiled view, log, session (file driver)
├── tests/
│   ├── Unit/DispendaControllerFormatTest.php   # unit test murni (tanpa DB)
│   └── Feature/                               # kosong
│
├── .editorconfig  .env  .env.example  .gitattributes  .gitignore
├── AGENTS.md                             # aturan kerja untuk AI agent
├── MEMORY.md                             # catatan arsitektur & skema DWH
├── artisan  composer.json  package.json  phpunit.xml  vite.config.js
└── struktur.md                           # dokumen ini
```

---

## 3. Alur MVC (request → data → render)

```
Browser
  │  GET /Dispenda/dashboard?tahun=2026&wilayah_id=19
  ▼
routes/dispenda/web.php            Route::get('/dashboard', [DispendaController::class, 'index'])
  │  middleware: auth
  ▼
DispendaController@index()
  │  $db = DB::connection('mysql');            // Aiven DWH
  │  Query Builder ke dwh.fact_pembayaran / dwh.fact_tagihan / dwh.dim_wilayah_penduduk
  │  → $revenueByRegency, $taxTrend, $totalPendapatan, ...
  ▼
view('Dispenda.dashboard', [...])
  │  <script type="application/json" id="data-revenue">@json($revenueByRegency)</script>
  ▼
public/js/Dispenda/dashboard.js
     JSON.parse(...) → Map by nama → L.geoJSON(geojson) + colorScale → tooltip
```

**Pola intinya: tidak ada AJAX untuk halaman Dispenda.** Server merender seluruh HTML, lalu
menyisipkan data JSON ke dalam `<script type="application/json">` di body Blade. JavaScript
hanya membaca dan memvisualisasikannya. Halaman Penduduk berbeda: modul itu memakai endpoint
JSON `/api/penduduk/*` dan fetch dari sisi klien.

---

## 4. Backend

### 4.1 Koneksi database

`config/database.php` mendefinisikan:

| Koneksi | Target | Dipakai untuk |
|---|---|---|
| `mysql` (default) | Aiven, database `defaultdb` | Seluruh data DWH → `dwh.*`, `defaultdb.*` |
| `db_auth` | Aiven, database `db_auth` | `tb_user`, `tb_role` (model `User`, `Role`, `Rules\UniqueAuthTable`) |
| `sqlite` | file lokal | default saat `DB_CONNECTION` tidak diset |

Kredensial lewat `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `AUTH_DB_*`). **Jangan** hardcode
kredensial di kode.

> **Tidak ada koneksi `mysql_dwh`.** Koneksi `mysql` sudah mengarah ke Aiven DWH. Membuat
> koneksi kedua yang menunjuk host sama hanya menghasilkan 2 nama untuk 1 database.

### 4.2 Prefix schema — wajib

Database `defaultdb` berisi 4 schema. Tabel DWH ada di schema `dwh`:

```php
DB::connection('mysql')->table('dwh.fact_tagihan')  // ✅
DB::connection('mysql')->table('fact_tagihan')      // ❌ table not found
```

### 4.3 Tabel DWH yang dipakai

| Tabel | Isi |
|---|---|
| `dwh.fact_tagihan` | Tagihan pajak (1.813 baris), `status_tagihan`: `Lunas` / `Belum Lunas` |
| `dwh.fact_pembayaran` | Pembayaran (831 baris), `total_bayar` sudah termasuk denda |
| `dwh.dim_wajib_pajak` | Wajib pajak (1.794 baris) — `id_kabupaten_kota` terisi semua (2 digit) |
| `dwh.dim_objek_pajak` | Objek pajak (kendaraan, properti) |
| `dwh.dim_wilayah_penduduk` | 23 kab/kota Aceh, **1 baris per desa** (214 baris) |
| `dwh.dim_waktu` | Dimension waktu, `id_waktu` = `YYYYMMDD` (string) |
| `dwh.dim_kategori_pajak` | 5 jenis pajak, `tarif_persentase` |
| `dwh.dim_metode_bayar` | 12 metode pembayaran |

> Tabel `dwh.dim_wilayah` **sudah tidak ada** — digantikan `dim_wilayah_penduduk`.

### 4.4 Query kunci: realisasi pendapatan per wilayah

Ini query yang menyuplai peta, tabel wilayah, dan KPI "Total Pendapatan":

```php
$wilayahDistinct = $db->table('dwh.dim_wilayah_penduduk')
    ->select('id_kabupaten_kota', 'nama_kabupaten_kota')
    ->distinct();

$rows = $db->query()
    ->fromSub($wilayahDistinct, 'w')
    ->leftJoin('dwh.dim_wajib_pajak as wp', 'w.id_kabupaten_kota', '=', 'wp.id_kabupaten_kota')
    ->leftJoin('dwh.fact_tagihan as ft',    'wp.wajib_pajak_key',  '=', 'ft.wajib_pajak_key')
    ->leftJoin('dwh.fact_pembayaran as fp',  'ft.fact_tagihan_key', '=', 'fp.fact_tagihan_key')
    ->select('w.id_kabupaten_kota', 'w.nama_kabupaten_kota as wilayah')
    ->selectRaw('COALESCE(SUM(fp.total_bayar), 0) as total_nilai')
    ->groupBy('w.id_kabupaten_kota', 'w.nama_kabupaten_kota')
    ->get();
```

Dua hal wajib di sini:

1. **`DISTINCT` sebelum join.** `dim_wilayah_penduduk` berisi 1 baris per desa (Banda Aceh 16,
   Aceh Besar 27). Join tanpa `DISTINCT` membuat `SUM` fan-out: Banda Aceh jadi 10,4 M
   (16×), Aceh Besar 6,9 M (27×). `fromSub()` ada di **query builder**, bukan di
   `DB::connection()` — pakainya lewat `$db->query()->fromSub(...)`.
2. **Realisasi = `fact_pembayaran.total_bayar`, bukan `fact_tagihan.nominal_tagihan`.**
   591 dari 1.420 tagihan `Lunas` tidak punya baris di `fact_pembayaran`, jadi nominal tagihan
   (Rp 6,93 M) bukan uang masuk (Rp 4,89 M).

---

## 5. Frontend

### 5.1 Blade + Vanilla JS

Semua halaman dirender server-side. JavaScript modul berada di `public/js/{Modul}/` dan dimuat
manual di Blade:

```blade
<script src="{{ asset('js/Dispenda/dashboard.js') }}"></script>
```

File-file ini **tidak** ikut bundle Vite. Setelah mengubah `public/js/Dispenda/*.js`, cukup
refresh browser (hard refresh kalau cache browser menahan).

Vite hanya menangani dua entry:

```js
// vite.config.js
input: ['resources/css/app.css', 'resources/js/app.js']
```

`resources/js/app.js` cuma mengimpor `bootstrap.js` (setup axios). CSS `app.css` memuat
Tailwind 4 + shadcn/ui variables (`--card`, `--muted-foreground`, dst. dalam oklch) yang
dipakai class `bg-card`, `text-muted-foreground`, `border-border`.

### 5.2 Kontrak data peta

Server mengirim data ke klien lewat tag JSON di body Blade:

```blade
<script type="application/json" id="data-revenue">@json($revenueByRegency)</script>
```

Isi tiap baris:

| Field | Tipe | Arti |
|---|---|---|
| `id` | string | `id_kabupaten_kota` (2 digit, mis. `"19"`) |
| `name` | string | nama tanpa prefiks (`Banda Aceh`, bukan `Kota Banda Aceh`) |
| `value` | int | juta rupiah bulat — **hanya** untuk skala warna |
| `total` | int | rupiah penuh — untuk tabel |
| `label` | string | angka ringkas siap tampil (`Rp 474 Jt`, `Rp 4,9 M`) |

`public/js/Dispenda/dashboard.js` membacanya:

```js
const revenue = JSON.parse(revenueSrc.textContent || '[]');
const byName = new Map(revenue.map((r) => [normalizeName(r.name), r]));
const values  = revenue.map((r) => Number(r.value) || 0);
const colorScale = makeScale(Math.min(...values), Math.max(...values));
```

### 5.3 GeoJSON & pencocokan nama

| File | Dipakai oleh | Properti |
|---|---|---|
| `public/aceh-regencies.json` | Peta Dispenda | `properties.name` (23 feature) |
| `public/js/Penduduk/aceh-kabupaten.geojson` | Peta Penduduk | `properties.kode`, `properties.nama` |

Peta Dispenda mencocokkan **`name`**, bukan `id` — GeoJSON tidak punya kolom kode. Nama di DB
berprefiks (`Kabupaten Bireuen`, `Kota Banda Aceh`), sedangkan GeoJSON memakai `Kota Banda Aceh`
untuk kota dan `Bireuen` untuk kabupaten. Karena itu normalisasi dilakukan di **dua sisi**:

- Server: `DispendaController::labelWilayah()` membuang prefiks `Kabupaten `/`Kota `
- Klien: `normalizeName()` di `dashboard.js` membuang prefiks yang sama

Semua 23 feature GeoJSON harus punya pasangan di payload — kalau tidak, wilayah tampil abu-abu
dengan tooltip "Belum ada realisasi pembayaran".

### 5.4 Angka ringkas — satuan Indonesia

Di Indonesia `M` = **Miliar**, `Jt` = **Juta** (bukan "M" = Million gaya Inggris):

```php
$rupiah >= 1_000_000_000  →  'Rp ' . number_format($rupiah / 1_000_000_000, 1, ',', '.') . ' M';  // Rp 4,9 M
$rupiah >= 1_000_000      →  'Rp ' . number_format($rupiah / 1_000_000, 0, ',', '.') . ' Jt';         // Rp 474 Jt
$lainnya                  →  'Rp ' . number_format($rupiah, 0, ',', '.');                              // Rp 500.000
```

Implementasi: `DispendaController::formatRingkas()` (unit test: `tests/Unit/DispendaControllerFormatTest.php`).

---

## 6. Modul Dispenda

### 6.1 Halaman

| Route | View | Isi |
|---|---|---|
| `GET /Dispenda` | `Dispenda/dashboard` | KPI, peta choropleth, tren, tabel wilayah |
| `GET /Dispenda/dashboard` | sama | alias |
| `GET /Dispenda/tagihan` | `Dispenda/data_tagihan` | tabel + filter tagihan |
| `GET /Dispenda/tagihan-export` | — | Excel tagihan |
| `GET /Dispenda/tagihan/{id}` | — | detail (modal) |
| `GET /Dispenda/objek-pajak` | `Dispenda/objek_pajak` | tabel + filter objek pajak |
| `GET /Dispenda/objek-pajak-export` | — | Excel objek pajak |
| `GET /Dispenda/objek-pajak/{id}` | — | detail (modal) |

> **Urutan route penting.** Route dengan suffix literal harus didaftarkan sebelum route dengan
> parameter, kalau tidak literal-nya tertangkap sebagai nilai parameter:
> `Route::get('/tagihan-export')` **sebelum** `Route::get('/tagihan/{id}')`.

### 6.2 Scope filter tahun

| Visualisasi | Diff filter tahun? |
|---|---|
| Peta (choropleth) | ❌ all-time |
| Tabel wilayah | ❌ all-time |
| KPI "Total Pendapatan" | ❌ all-time |
| Grafik tren | ✅ per tahun terpilih |

Alasannya: `fact_pembayaran` punya 116 baris tanpa `tanggal_bayar` (Rp 764.658.400, 15,6% dari
realisasi). Memfilter per tahun akan menghapus data legacy itu. Karena itu label di UI
menyatakan eksplisit: header "akumulasi seluruh pembayaran", kolom tabel "Periode → Akumulasi",
dan select tahun diberi label "Tahun tren".

Kolom **Tahun** pada trend chart diambil dari `fact_tagihan.tahun_pajak` (semua data = 2026).

---

## 7. Modul Penduduk

Blade untuk tampilan + API JSON untuk data dinamis.

| Endpoint | Fungsi |
|---|---|
| `GET /api/penduduk/tahun` | daftar tahun |
| `GET /api/penduduk/jumlah-penduduk` | data jumlah penduduk |
| `GET /api/penduduk/map-jumlah-penduduk` | data peta |
| `GET /api/penduduk/detail-penduduk` | detail per wilayah |
| `GET /api/penduduk/komposisi-agama` | komposisi agama |
| `GET /api/penduduk/pyramid-umur` | piramida umur |
| `GET /api/penduduk/struktur-umur` | struktur umur |
| `GET /api/penduduk/status-perkawinan` | status perkawinan |
| `GET /api/penduduk/trend-pertumbuhan` | tren pertumbuhan |
| `GET /api/penduduk/jumlah-kk` | total kartu keluarga |
| `GET /api/penduduk/kartu-keluarga/summary` | ringkasan KK |
| `GET /api/penduduk/kartu-keluarga/trend` | tren KK |
| `GET /api/penduduk/kartu-keluarga/detail` | detail KK |

Peta modul ini memakai `public/js/Penduduk/aceh-kabupaten.geojson` (pencocokan via
`properties.kode`).

---

## 8. Routing & catatan path

`bootstrap/app.php` mendaftarkan route lewat `withRouting()`:

```php
web: [
    __DIR__.'/../routes/web.php',
    __DIR__.'/../routes/penduduk/web.php',
    __DIR__.'/../routes/pendapatan_daerah/web.php',   // ⚠️ file ini tidak ada
],
api: [
    __DIR__.'/../routes/penduduk/api.php',
    __DIR__.'/../routes/pendapatan_daerah/api.php',   // ⚠️ file ini tidak ada
],
```

> **Laravel 12 diam-diam melewati file route yang `realpath()`-nya `false`.** Karena
> `routes/pendapatan_daerah/` tidak pernah ada, folder `routes/dispenda/` **tidak** terdaftar
> otomatis. Route web Dispenda tetap jalan karena `routes/web.php` meng-include-nya manual:
> `require __DIR__.'/dispenda/web.php';`
>
> Kalau nanti folder `routes/dispenda/` mau didaftarkan otomatis, perbaiki path di
> `bootstrap/app.php` (atau rename folder ke `pendapatan_daerah`) — jangan biarkan nama
> keduanya berbeda diam-diam. Modul Dispenda tidak punya route API: semua halamannya
> dirender Blade, dengan data dikirim lewat tag `<script type="application/json">`.

---

## 9. Konvensi Kode

### Code Style

- **Charset** UTF-8, **EOL** LF, **indent** 4 spasi, **final newline** ya, **trailing whitespace** dibuang (`.editorconfig`)
- Ikuti PSR-12 + Laravel Pint: `./vendor/bin/pint` (fix) / `./vendor/bin/pint --test` (check)
- Type hint parameter + return type
- DocBlock untuk method yang logikanya tidak langsung jelas

### Penamaan

| Objek | Konvensi | Contoh |
|---|---|---|
| Controller | PascalCase + `Controller` | `DispendaController` |
| Model | PascalCase singular | `User`, `KartuKeluarga` |
| View | snake_case | `data_tagihan.blade.php` |
| Route | kebab-case | `/objek-pajak`, `/tagihan-export` |
| Tabel | snake_case plural | `tb_user`, `dim_objek_pajak` |
| Namespace | sesuai modul | `App\Http\Controllers\Dispenda` |

### Branch

- Semua operasi Git adalah tanggung jawab developer manusia. **AI agent tidak menjalankan
  perintah git** (lihat `AGENTS.md`).
- Selalu tampilkan: file yang diubah, ringkasan perubahan, cara verifikasi.

---

## 10. Testing, Build & Dev

### Testing

```bash
composer test                        # atau: php artisan test
php artisan test --filter NamaTest
```

`phpunit.xml`: SQLite in-memory, cache array, queue sync, mail array.
Test yang ada (`tests/Unit/DispendaControllerFormatTest.php`) adalah unit test murni — memanggil
private static method controller lewat reflection, tanpa database. Tutupan `tests/Feature/` masih
kosong; fitur Dispenda sulit diuji otomatis karena butuh DWH Aiven (bukan SQLite).

### Build

```bash
npm install
npm run build      # output ke public/build
npm run dev        # Vite dev server (port 5173)
```

> `npm run build` sukses **≠** halaman jalan. Query bisa sudah salah dan build tetap hijau.
> Verifikasi lewat HTTP:
> ```bash
> php artisan serve --port=8123
> Invoke-WebRequest "http://127.0.0.1:8123/Dispenda/dashboard" -UseBasicParsing
> ```
> Data yang dikirim ke JS ada di body Blade sebagai `<script type="application/json" id="data-...">`.
> Parse itu untuk verifikasi row count, total, dan agregat.

### Development bersamaan

```bash
composer dev
```

Menjalankan `php artisan serve`, `php artisan queue:listen`, dan `npm run dev` bersamaan.

---

## 11. Gotcha & Troubleshooting

| Gejala | Penyebab | Fix |
|---|---|---|
| Peta menampilkan angka ~16× lebih besar | Join `dim_wilayah_penduduk` tanpa `DISTINCT` | Pakai `fromSub()` + `distinct()` (lihat §4.4) |
| Total peta ≠ total KPI | Satu pakai tagihan, satu pakai pembayaran | Keduanya wajib `SUM(fact_pembayaran.total_bayar)` |
| Chart kosong padahal data ada | `SUM()`/`COUNT()` dari query builder datang sebagai **string** | Cast `(int)` di controller, bukan di JS |
| Peta/tabel bereaksi ke filter, chart tidak | Chart dibangun ulang dari query kosong | Turunkan dari `(clone $baseQuery)` |
| Tooltip "Rp 474 M" untuk 474 juta | Salah satuan (M = Miliar di Indonesia) | Pakai `formatRingkas()`: Jt / M |
| `/Dispenda/tagihan-export` return 404 | Route `{id}` didaftarkan lebih dulu | Daftarkan literal sebelum parameter |
| `Table 'dwh.fact_tagihan' not found` | Lupa prefix schema | `dwh.fact_tagihan` |
| `Database connection [X] not configured` | Pakai koneksi tak terdaftar | `mysql` sudah Aiven DWH; `db_auth` untuk user |
| Fatal error saat export Excel | `maatwebsite/excel` 4.x butuh return type eksplisit | `collection(): Enumerable`, `styles(): ?array` |
| Halaman 500 setelah ubah view | Cache view belum di-clear | `php artisan optimize:clear` |
| Area peta abu-abu | Nama wilayah tidak cocok dengan GeoJSON | Cek normalisasi prefiks di §5.3 |

### Perintah diagnosa

```bash
php artisan db:show                          # list schema + tabel
php artisan db:table dwh.fact_tagihan         # struktur kolom + index
php artisan route:list
php artisan optimize:clear
```

---

## 12. Referensi

| File | Isi |
|---|---|
| `AGENTS.md` | Aturan kerja, konvensi, gotcha ringkas untuk AI agent |
| `MEMORY.md` | Detail arsitektur, skema DWH, snapshot angka terverifikasi |
| `struktur.md` | Dokumen ini |

# Catatan Implementasi — Modul Perencanaan

Dokumen ini menjembatani **mockup FigCraft** (`Perencanaan-Mockup.figcraft`) ke tahap kode.
Fokus: (1) reuse pola peta choropleth, (2) aturan normalisasi kanonik di staging sebelum masuk DWH.

> Status: modul **Perencanaan belum ada di kode**. Halaman SDA & Lingkungan sudah jalan sebagai acuan.
> Stack aktual repo: **Blade + vanilla JS + Leaflet** (bukan React/Inertia).

---

## 1. Peta Choropleth — Reuse pola SDA & Lingkungan

### File acuan yang dipakai ulang

| Peran | File |
|---|---|
| Script peta acuan | `public/js/Sda-Lingkungan/sda-map.js` |
| GeoJSON 23 kab/kota | `public/js/Penduduk/aceh-kabupaten.geojson` |
| Contoh view acuan | `resources/views/Sda-Lingkungan/kualitas-air-udara.blade.php` |

Target baru: `public/js/Perencanaan/perencanaan-map.js` (struktur & gaya meniru `sda-map.js`).

### Kontrak view (Blade)

```blade
<div id="petaPerencanaan"
     data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"
     style="height: 340px; border-radius: 10px; background: #edf3f1;"></div>

<script type="application/json" id="data-skor-kabupaten">
    {!! json_encode($skorPerKabupaten) !!}
</script>

<script src="{{ asset('js/Perencanaan/perencanaan-map.js') }}"></script>
```

### Struktur GeoJSON (penting)

Berdasarkan inspeksi `aceh-kabupaten.geojson`:

- `type`: `FeatureCollection`, **23 fitur**.
- Properti: `kode` (4 digit) dan `nama`.
- `nama` untuk kabupaten **tanpa** prefix "Kabupaten" (mis. `Bener Meriah`), sedangkan kota **memakai** prefix "Kota" (mis. `Kota Langsa`).

> ⚠️ **Jangan join lewat `kode` GeoJSON.** Nilai `kode` di file ini **bukan** kode BPS standar
> (contoh: `1106` = `Aceh Besar`, padahal BPS 11.06 = Aceh Tengah). Join yang benar adalah lewat **nama**.

### Aturan kunci join (sama seperti `sda-map.js`)

`sda-map.js` menormalkan nama sebelum mencocokkan:

```js
const norm = (value) => String(value || "")
    .replace(/^Kabupaten\s+/i, "")
    .replace(/^Kota\s+/i, "")
    .replace(/^Kab\.\s+/i, "")
    .trim()
    .toLowerCase();
```

Konsekuensi untuk backend:

- Data skor dikirim sebagai **Map/dict** dengan key = `norm(nama_kabupaten_kota)`.
- Nama di DB boleh memakai prefix `Kabupaten ` / `Kota `; `norm()` di JS yang menyeragamkan.
- Pastikan **23 key** unik dan tidak ada yang miss.

### Kerangka `perencanaan-map.js`

```js
(function () {
  "use strict";
  const norm = (v) => String(v || "")
    .replace(/^Kabupaten\s+/i, "").replace(/^Kota\s+/i, "")
    .replace(/^Kab\.\s+/i, "").trim().toLowerCase();

  // 4 level skor -> warna design system (sesuai mockup final)
  function scoreColor(score) {
    if (score == null || !isFinite(score)) return "#CBD5E1"; // tanpa data
    if (score > 85) return "#0D7A5F";  // Sangat Tinggi
    if (score >= 70) return "#34A889"; // Tinggi
    if (score >= 60) return "#F59E0B"; // Sedang
    return "#E06D53";                  // Rendah
  }

  function init() {
    const mapEl = document.getElementById("petaPerencanaan");
    const dataEl = document.getElementById("data-skor-kabupaten");
    if (!mapEl || !dataEl) return;

    const values = new Map(
      JSON.parse(dataEl.textContent).map((r) => [norm(r.nama_kabupaten_kota), Number(r.skor)])
    );

    const map = L.map(mapEl, { scrollWheelZoom: false }).setView([4.7, 96.8], 8);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19 }).addTo(map);

    fetch(mapEl.dataset.geojson)
      .then((r) => r.json())
      .then((geojson) => {
        L.geoJSON(geojson, {
          style: (f) => ({
            color: "rgba(255,255,255,.9)",
            weight: 1.2,
            fillColor: scoreColor(values.get(norm(f.properties && f.properties.nama))),
            fillOpacity: 0.82,
          }),
          onEachFeature: (f, layer) => {
            const nama = (f.properties && f.properties.nama) || "-";
            const v = values.get(norm(nama));
            layer.bindTooltip(
              `<strong>${nama}</strong><br>Skor: ${v == null || !isFinite(v) ? "Tanpa data" : v.toFixed(1)}`,
              { sticky: true }
            );
          },
        }).addTo(map);
      });
  }

  document.addEventListener("DOMContentLoaded", init);
})();
```

Catatan: template peta di mockup (blob warna) hanya placeholder validasi desain — di kode wajib memakai `L.geoJSON` di atas.

---

## 2. Normalisasi kanonik di staging (Airflow) sebelum DWH

### Prinsip

- Normalisasi **di staging (`staging_area`) / transform Airflow**, bukan di frontend dan bukan di controller.
- Gunakan **canonical mapping**, bukan `INITCAP()` buta (singkatan seperti ESDM, DLHK, PUPR, Bappeda akan rusak).
- Bersihkan: `TRIM` spasi tepi, collapse spasi ganda (`REGEXP_REPLACE(..., '\s+', ' ')`), lalu samakan ke nilai kanonik.
- Praktik aman: buat kolom kunci ternormalisasi sekali, pakai untuk join & validasi.

Operasi dasar (MySQL 8.4):

```sql
REGEXP_REPLACE(TRIM(nama_skpa), '\\s+', ' ')   -- bersihkan spasi
LOWER(...)                                      -- kunci pencocokan
LPAD(TRIM(id_kabupaten_kota), 2, '0')           -- zero-padding 2 digit
```

### 2a. Daftar kanonik 10 `nama_skpa` + `bidang_urusan`

| # | `nama_skpa` (kanonik) | `bidang_urusan` | Contoh nilai mentah / alias |
|---|---|---|---|
| 1 | Dinas Lingkungan Hidup dan Kebersihan Aceh | Lingkungan Hidup | `DLHK Aceh`, `dinas lingkungan hidup aceh` |
| 2 | Dinas Pengairan Aceh | Sumber Daya Air | `Dinas Pengairan`, `dinas pengairan` |
| 3 | Dinas Pendidikan Aceh | Pendidikan | `dinas pendidikan`, `Dinas Pendidikan` |
| 4 | Dinas Energi dan Sumber Daya Mineral Aceh | Energi dan Sumber Daya Mineral | `Dinas ESDM Aceh`, `dinas esdm` |
| 5 | Dinas Kesehatan Aceh | Kesehatan | `  Dinas Kesehatan Aceh  `, `dinas kesehatan` |
| 6 | Dinas Sosial Aceh | Sosial | `dinas sosial aceh` |
| 7 | Dinas Pekerjaan Umum dan Penataan Ruang Aceh | Pekerjaan Umum dan Penataan Ruang | `Dinas PUPR Aceh`, `pupr` |
| 8 | Dinas Perumahan dan Kawasan Permukiman Aceh | Perumahan dan Kawasan Permukiman | `Dinas PKP Aceh`, `perumahan rakyat` |
| 9 | Dinas Pertanian dan Perkebunan Aceh | Pertanian | `Dinas Pertanian Aceh`, `pertanian` |
| 10 | Badan Perencanaan Pembangunan Daerah Aceh | Perencanaan Pembangunan | `Bappeda Aceh`, `BAPPEDA`, `bappeda` |

> `pendidikan` (huruf kecil) **wajib** dipetakan ke `bidang_urusan = 'Pendidikan'` dan
> `nama_skpa = 'Dinas Pendidikan Aceh'`.

**Rekomendasi implementasi:** tabel referensi, bukan `CASE` raksasa.

```sql
CREATE TABLE staging_area.ref_skpa (
  nama_kunci     VARCHAR(120) PRIMARY KEY,  -- LOWER(REGEXP_REPLACE(TRIM(nama_skpa),'\\s+',' '))
  nama_skpa      VARCHAR(150) NOT NULL,
  bidang_urusan  VARCHAR(150) NOT NULL
);

INSERT INTO staging_area.ref_skpa (nama_kunci, nama_skpa, bidang_urusan) VALUES
('dinas lingkungan hidup dan kebersihan aceh','Dinas Lingkungan Hidup dan Kebersihan Aceh','Lingkungan Hidup'),
('dinas pengairan aceh','Dinas Pengairan Aceh','Sumber Daya Air'),
('dinas pendidikan aceh','Dinas Pendidikan Aceh','Pendidikan'),
('dinas energi dan sumber daya mineral aceh','Dinas Energi dan Sumber Daya Mineral Aceh','Energi dan Sumber Daya Mineral'),
('dinas kesehatan aceh','Dinas Kesehatan Aceh','Kesehatan'),
('dinas sosial aceh','Dinas Sosial Aceh','Sosial'),
('dinas pekerjaan umum dan penataan ruang aceh','Dinas Pekerjaan Umum dan Penataan Ruang Aceh','Pekerjaan Umum dan Penataan Ruang'),
('dinas perumahan dan kawasan permukiman aceh','Dinas Perumahan dan Kawasan Permukiman Aceh','Perumahan dan Kawasan Permukiman'),
('dinas pertanian dan perkebunan aceh','Dinas Pertanian dan Perkebunan Aceh','Pertanian'),
('badan perencanaan pembangunan daerah aceh','Badan Perencanaan Pembangunan Daerah Aceh','Perencanaan Pembangunan');

-- VIEW pembersih
CREATE OR REPLACE VIEW staging_area.stg_skpa_clean AS
SELECT
  s.*,
  LOWER(REGEXP_REPLACE(TRIM(s.nama_skpa), '\\s+', ' ')) AS nama_kunci,
  COALESCE(r.nama_skpa,     REGEXP_REPLACE(TRIM(s.nama_skpa), '\\s+', ' ')) AS nama_skpa_kanonik,
  r.bidang_urusan
FROM staging_area.stg_skpa s
LEFT JOIN staging_area.ref_skpa r
  ON r.nama_kunci = LOWER(REGEXP_REPLACE(TRIM(s.nama_skpa), '\\s+', ' '));
```

> Nilai yang tidak punya pasangan `ref_skpa` **jangan dibuang diam-diam** — catat ke tabel
> `staging_area.reject_ref` / log Airflow agar tim data bisa menambah alias.

### 2b. Normalisasi `satuan_fisik` (target)

Kanonik hanya 4 nilai: **`Ton`, `Hektar`, `Kilometer`, `Unit`**.

| Kanonik | Alias yang harus dipetakan |
|---|---|
| `Ton` | `ton`, `TON`, `tons`, `Kg` → konversi bila perlu (1 Ton = 1000 Kg) |
| `Hektar` | `ha`, `Ha`, `HA`, `hektar`, `hektare` |
| `Kilometer` | `km`, `KM`, `Km`, `kilometer`, `kilometer panjang` |
| `Unit` | `unit`, `UNIT`, `buah`, `paket` |

```sql
CASE LOWER(TRIM(satuan_fisik))
  WHEN 'ton' THEN 'Ton' WHEN 'tons' THEN 'Ton'
  WHEN 'ha' THEN 'Hektar' WHEN 'hektar' THEN 'Hektar' WHEN 'hektare' THEN 'Hektar'
  WHEN 'km' THEN 'Kilometer' WHEN 'kilometer' THEN 'Kilometer'
  WHEN 'unit' THEN 'Unit' WHEN 'buah' THEN 'Unit' WHEN 'paket' THEN 'Unit'
  ELSE TRIM(satuan_fisik)
END AS satuan_fisik
```

Satuan yang tetap tidak dikenal → masuk log reject. Jangan memaksa `Kg` menjadi `Ton` tanpa konversi nilai.

### 2c. Normalisasi `id_kabupaten_kota` & `nama_kabupaten_kota`

**`id_kabupaten_kota`**: `CHAR(2)` zero-padded. `LPAD(TRIM(id), 2, '0')` sehingga `1` → `01`, `71` tetap `71`.

> ⚠️ **Sumber kebenaran kode 2 digit adalah `dwh.dim_wilayah_penduduk`**, bukan GeoJSON.
> Verifikasi dulu sebelum mapping:
> ```sql
> SELECT DISTINCT id_kabupaten_kota, nama_kabupaten_kota
> FROM dwh.dim_wilayah_penduduk
> ORDER BY id_kabupaten_kota;
> ```
> Tabel di bawah memakai urutan **BPS 2 digit** sebagai default; cocokkan dengan hasil query di atas.

**`nama_kabupaten_kota`**: kanonik dengan prefix `Kabupaten ` / `Kota `.
Frontend (`norm()`) yang membuang prefix saat join ke GeoJSON, jadi aman walau GeoJSON menulis `Bener Meriah` tanpa prefix.

Mapping 23 wilayah (default BPS, **verifikasi ke DWH**):

| `id_kabupaten_kota` | `nama_kabupaten_kota` (kanonik) | Jenis |
|---|---|---|
| 01 | Kabupaten Simeulue | Kabupaten |
| 02 | Kabupaten Aceh Singkil | Kabupaten |
| 03 | Kabupaten Aceh Selatan | Kabupaten |
| 04 | Kabupaten Aceh Tenggara | Kabupaten |
| 05 | Kabupaten Aceh Timur | Kabupaten |
| 06 | Kabupaten Aceh Tengah | Kabupaten |
| 07 | Kabupaten Aceh Barat | Kabupaten |
| 08 | Kabupaten Aceh Besar | Kabupaten |
| 09 | Kabupaten Pidie | Kabupaten |
| 10 | Kabupaten Bireuen | Kabupaten |
| 11 | Kabupaten Aceh Utara | Kabupaten |
| 12 | Kabupaten Aceh Barat Daya | Kabupaten |
| 13 | Kabupaten Gayo Lues | Kabupaten |
| 14 | Kabupaten Aceh Tamiang | Kabupaten |
| 15 | Kabupaten Nagan Raya | Kabupaten |
| 16 | Kabupaten Aceh Jaya | Kabupaten |
| 17 | Kabupaten Bener Meriah | Kabupaten |
| 18 | Kabupaten Pidie Jaya | Kabupaten |
| 71 | Kota Banda Aceh | Kota |
| 72 | Kota Sabang | Kota |
| 73 | Kota Lhokseumawe | Kota |
| 74 | Kota Langsa | Kota |
| 75 | Kota Subulussalam | Kota |

```sql
-- kunci join peta (harus sama dengan norm() di JS)
LOWER(
  REGEXP_REPLACE(
    REGEXP_REPLACE(TRIM(nama_kabupaten_kota), '^(Kabupaten|Kota|Kab\\.)\\s+', ''),
    '\\s+', ' '
  )
) AS kab_kunci
```

---

## 3. Validasi (Definition of Done) sebelum publish ke DWH

Jalankan sebagai gate di DAG Airflow; gagal = jangan lanjut load ke `dwh`.

```sql
-- 1) SKPA: tepat 10 nilai kanonik, tidak ada spasi ganda / tepi
SELECT COUNT(DISTINCT nama_skpa_kanonik) AS n FROM staging_area.stg_skpa_clean;         -- harus 10
SELECT * FROM staging_area.stg_skpa_clean
WHERE nama_skpa_kanonik <> TRIM(nama_skpa_kanonik)
   OR nama_skpa_kanonik LIKE '%  %'
   OR nama_skpa_kanonik REGEXP BINARY '^[a-z]';                                           -- harus 0 baris

-- 2) Satuan: hanya 4 nilai kanonik
SELECT DISTINCT satuan_fisik FROM staging_area.stg_target_clean
WHERE satuan_fisik NOT IN ('Ton','Hektar','Kilometer','Unit');                           -- harus 0 baris

-- 3) Kab/kota: 23 wilayah, id 2 digit, tidak ada yang miss ke GeoJSON
SELECT COUNT(DISTINCT id_kabupaten_kota) FROM staging_area.stg_target_clean;             -- harus 23
SELECT * FROM staging_area.stg_target_clean
WHERE CHAR_LENGTH(id_kabupaten_kota) <> 2;                                               -- harus 0 baris

-- 4) Anti-join nama vs GeoJSON (cocokkan setelah norm())
--    Ekspektasi: 23 matched, 0 missing. Jalankan norm() di aplikasi/ETL, bukan manual.
SELECT nama_kabupaten_kota FROM staging_area.stg_target_clean
WHERE kab_kunci NOT IN (
  -- daftar 23 nilai norm() dari aceh-kabupaten.geojson
  'simeulue','aceh singkil','aceh selatan','aceh tenggara','aceh timur','aceh tengah',
  'aceh barat','aceh besar','pidie','bireuen','aceh utara','aceh barat daya','gayo lues',
  'aceh tamiang','nagan raya','aceh jaya','bener meriah','pidie jaya',
  'banda aceh','sabang','lhokseumawe','langsa','subulussalam'
);                                                                                       -- harus 0 baris
```

Checklist manual:

- [ ] `perencanaan-map.js` memakai `L.geoJSON` + `norm()`, bukan blob.
- [ ] 23 fitur GeoJSON semuanya dapat warna (tidak ada `Tanpa data`).
- [ ] `SELECT DISTINCT nama_skpa` = 10 kanonik.
- [ ] `SELECT DISTINCT satuan_fisik` = 4 kanonik.
- [ ] `id_kabupaten_kota` 2 digit & konsisten dengan `dim_wilayah_penduduk`.
- [ ] Nilai tak dikenal tercatat di log reject, tidak hilang.

---

## 4. Titik implementasi

| Lapisan | Lokasi |
|---|---|
| Transform/normalisasi | Airflow DAG (pola `sda.py`) → tulis ke `staging_area` → `dwh` |
| Referensi | `staging_area.ref_skpa`, `staging_area.ref_satuan`, `staging_area.ref_kabupaten` |
| Map | `public/js/Perencanaan/perencanaan-map.js` |
| View | `resources/views/Perencanaan/*.blade.php` (pola `Sda-Lingkungan/*.blade.php`) |
| Controller | `app/Http/Controllers/Perencanaan/PerencanaanController.php` (belum ada) |

> Jangan normalisasi di controller/JS selain `norm()` untuk kunci peta. Semua bentuk kanonik berasal dari staging.

---

## 5. Status kerangka yang sudah dibuat

| File | Status | Keterangan |
|---|---|---|
| `public/js/Perencanaan/perencanaan-map.js` | ✅ ada | Auto-init pada `[data-prc-map]`, baca data dari `data-source`, warna 4 level, tooltip + hover, `fitBounds` |
| `resources/views/Perencanaan/partials/peta-choropleth.blade.php` | ✅ ada | Card + judul/subtitle + legenda; push style/script sekali (`@once`) |

Pemakaian di view Perencanaan nanti:

```blade
@include('Perencanaan.partials.peta-choropleth', [
    'skorPerKabupaten' => $skorPerKabupaten, // [['nama_kabupaten_kota' => 'Kota Banda Aceh', 'skor' => 88.4], ...]
    'judul'    => 'Peta Skor Evaluasi Pembangunan',
    'subtitle' => 'Skor gabungan capaian fisik & serapan anggaran TW III 2026',
])
```

Belum dibuat (menunggu modul Perencanaan): controller, route, view halaman penuh.

---

## 6. Fase 1 selesai — kondisi DWH aktual

Nama tabel nyata di Aiven **berprefix `perencanaan`** (bukan `dim_skpa` seperti sketsa awal):

| Lapisan | Tabel |
|---|---|
| Raw | `raw_data.raw_perencanaan_{skpa,program,kegiatan,target,realisasi,evaluasi}` |
| Staging | `staging_area.stg_perencanaan_{skpa,program,kegiatan,target,realisasi,evaluasi}` |
| Referensi | `staging_area.ref_{skpa,wilayah,satuan}` |
| Dimensi | `dwh.dim_perencanaan_{skpa,program,kegiatan,wilayah,waktu}` |
| Fakta | `dwh.fact_perencanaan_{realisasi,evaluasi}` |

### Menjalankan ETL

```bash
php artisan perencanaan:etl                  # ref -> staging -> dwh -> gate
php artisan perencanaan:etl --only=dwh       # satu langkah
php artisan perencanaan:etl --validate-only  # gate saja
```

Sumber kebenaran transform: `database/sql/perencanaan/*.sql` (dipisah penanda `-- @@`).
DAG Airflow `dags/perencanaan.py` membaca file SQL yang sama, jadi aturan normalisasi
tidak boleh ditulis ulang di PHP/Python.

### Kondisi data hasil ETL (12 Des 2026)

- 10 SKPA kanonik, 23 kab/kota (nama & id 2 digit sesuai `ref_wilayah`), 11 satuan fisik valid.
- `dim_perencanaan_wilayah` = 36 baris (1 per desa), bukan 23 — agregasi peta **wajib**
  `GROUP BY id_kabupaten_kota` dan jangan `SUM` lintas desa tanpa collapse.
- 56 baris `fact_perencanaan_realisasi`, 38 baris `fact_perencanaan_evaluasi`; semua
  surrogate key terisi.
- 6 baris anomali ter-flag: `Duplikat Laporan` (RLS-013, RLS-014), `Jurnal Koreksi` (RLS-018),
  `Over-Target` (RLS-015), `Pagu Nol` (RLS-019), `Tanggal Tidak Valid` (RLS-021).

> ⚠️ **Duplikat sengaja tidak dibuang** (muncul di Log Anomali), tetapi ikut terhitung bila
> di-`SUM`. Semua agregat uang/volume di controller wajib:
> `WHERE COALESCE(flag_anomali,'') <> 'Duplikat Laporan'`.
> Selisihnya nyata: Rp 88,27 M vs Rp 85,03 M untuk total realisasi all-time.

---

## 7. Fase 2 selesai — route, controller, peta

| Endpoint | Route name | Controller |
|---|---|---|
| `GET /Perencanaan/evaluasi-pembangunan` | `perencanaan.evaluasi-pembangunan` | `evaluasiPembangunan()` |
| `GET /Perencanaan/program-kegiatan` | `perencanaan.program-kegiatan` | `programKegiatan()` |
| `GET /Perencanaan/target-realisasi` | `perencanaan.target-realisasi` | `targetRealisasi()` |
| `GET /Perencanaan/export?type=evaluasi\|program\|target` | `perencanaan.export` | `export()` |

Route didaftarkan lewat `routes/Perencanaan/web.php` di `bootstrap/app.php`, di dalam
middleware `auth` — sama seperti Dispenda. Prefix memakai huruf kapital (`/Perencanaan`),
jadi filter CLI harus `php artisan route:list --path=Perencanaan` (huruf kecil tidak match,
persis seperti `--path=Dispenda`).

### Aturan query di controller

- `TANPA_DUPLIKAT = "COALESCE(f.flag_anomali, '') <> 'Duplikat Laporan'"` dipakai semua
  SUM/AVG fakta realisasi (KPI, Kurva S, per-SKPA, export target).
- Log anomali **tidak** difilter duplikat & tidak difilter tahun: seluruh 6 baris tampil
  (2 Duplikat, 1 Jurnal Koreksi, 1 Over-Target, 1 Pagu Nol, 1 Tanggal Tidak Valid).
- Peta memakai skor evaluasi **all-time** agar 23 kab/kota terwarnai semua.
- Semua agregasi di-cast `(int)`/`(float)`; label uang memakai `rupiahRingkas()`
  (`M` = miliar, `Jt` = juta).

Angka acuan 2026 (hasil verifikasi): pagu program Rp 64,15 M, realisasi bersih Rp 59,58 M
(serapan 92,88%), rata-rata skor evaluasi 74,30 (predikat Tinggi), 6 anomali + 24 kendala
lapangan.

---

## 8. Fase 3 selesai — halaman & navigasi

| File | Isi |
|---|---|
| `resources/views/layouts/app.blade.php` | Menu **Perencanaan** setelah SDA & Lingkungan, 3 submenu |
| `resources/views/Perencanaan/partials/styles.blade.php` | Style bersama `.prc-*` (KPI, panel, tabel, pill, badge, banner) |
| `resources/views/Perencanaan/evaluasi-pembangunan.blade.php` | 4 KPI + peta + donut predikat + bar tindak lanjut + ranking + tabel prioritas |
| `resources/views/Perencanaan/program-kegiatan.blade.php` | 4 KPI + bar alokasi SKPA + donut sumber dana + tabel monitoring |
| `resources/views/Perencanaan/target-realisasi.blade.php` | 3 KPI + Kurva S + grouped bar per SKPA + log anomali/kendala |
| `public/js/Perencanaan/evaluasi-pembangunan.js` | Donut + bar + ranking Chart.js, filter pill tabel prioritas |
| `public/js/Perencanaan/program-kegiatan.js` | Bar alokasi + donut sumber dana, search & pill status tabel |
| `public/js/Perencanaan/target-realisasi.js` | Kurva S + grouped bar, filter pill anomali/kendala |

### Kontrak data ke JavaScript

HTML menyimpan payload di `<script type="application/json" id="...">`:

| ID | Isi | Dipakai |
|---|---|---|
| `data-prc-evaluasi` | `predikat`, `tindakLanjut`, `ranking` | `evaluasi-pembangunan.js` |
| `data-prc-program` | `alokasi`, `sumberDana` | `program-kegiatan.js` |
| `data-prc-target` | `kurvaS`, `perSkpa` | `target-realisasi.js` |
| `petaPerencanaan-data` | array `nama_kabupaten_kota` + `skor` | `perencanaan-map.js` (dari partial peta) |

> ⚠️ **Jangan pakai `@json([...])` multiline.** Compiler Blade memecah argumen
> berdasarkan koma sehingga array multiline berubah menjadi `json_encode(` tanpa `]`
> (error *Unclosed '['*). Pola yang dipakai: susun array di `@php`, lalu
> `{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}`.

### Catatan implementasi

- `perencanaan-map.js` di-*push* oleh partial peta (`@once`). **Jangan** menambahkannya
  lagi di view — dulu menyebabkan `Map container is already initialized`.
- Semua tabel punya empty state (`prc-empty`) dan filter pill yang bekerja tanpa reload.
- Grafik menghormati filter tahun/SKPA karena datanya berasal dari controller yang sama.
- TW IV 2026 belum ada realisasi → Kurva S berhenti di TW III (`spanGaps: false`).
- Label uang di tabel view 3 memakai `Rp … M` / `Rp … Jt` (bukan singkatan Inggris).

### Verifikasi yang dilakukan

```bash
php artisan view:cache          # semua Blade terkompilasi
php -l routes/Perencanaan/web.php app/Http/Controllers/Perencanaan/*.php app/Exports/PerencanaanExport.php
node --check public/js/Perencanaan/{evaluasi-pembangunan,program-kegiatan,target-realisasi}.js
php artisan route:list --path=Perencanaan
```

Plus render 3 halaman lewat controller (57126 / 80859 / 79505 byte) dan uji browser
Playwright 1440px: 3/2/2 canvas Chart.js ter-render, peta 23 path GeoJSON berwarna,
0 error console. Tabel: 14 prioritas, 26 monitoring, 30 log (6 anomali + 24 kendala).




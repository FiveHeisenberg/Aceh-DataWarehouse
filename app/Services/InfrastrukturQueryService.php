<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InfrastrukturQueryService
{
    public const GROUPS = [
        'jalan' => 'Jalan', 'jembatan' => 'Jembatan', 'perumahan' => 'Perumahan',
        'pengairan' => 'Pengairan', 'transportasi' => 'Transportasi',
    ];

    /** Each row represents one asset or housing project. IDs are local to each source. */
    public function assets(): Collection
    {
        return $this->loadAssets(array_keys(self::GROUPS));
    }

    public function roadsAndBridges(): Collection
    {
        // Pengairan is used only for the cross-sector repair gap.
        return $this->loadAssets(['jalan', 'jembatan', 'pengairan'], true);
    }

    public function housing(): Collection
    {
        return $this->loadAssets(['perumahan'], true);
    }

    public function irrigation(): Collection
    {
        return $this->loadAssets(['pengairan'], true);
    }

    public function transport(): Collection
    {
        return $this->loadAssets(['transportasi'], true);
    }

    public function asset(string $type, int $id): ?object
    {
        if (!isset(self::GROUPS[$type])) {
            return null;
        }

        return $this->loadAssets([$type], true, $id)->first();
    }

    private function loadAssets(array $types, bool $includeDetails = false, ?int $id = null): Collection
    {
        $db = DB::connection('mysql');
        $union = null;

        foreach ($types as $type) {
            $name = match ($type) {
                'jalan', 'jembatan' => "nama_$type",
                'perumahan' => 'nama_proyek',
                default => 'nama_aset',
            };
            $maintenance = match ($type) {
                'perumahan' => 'NULL',
                'transportasi' => 'f.tahun_renovasi_terakhir',
                default => 'f.tahun_pemeliharaan_terakhir',
            };
            $condition = $type === 'perumahan' ? 'kondisi_bangunan' : 'kondisi';
            $status = in_array($type, ['transportasi', 'pengairan']) ? 'status_operasional' : 'status_proyek';
            $budget = $type === 'transportasi' ? 'anggaran_pembangunan_rupiah' : 'anggaran_rupiah';
            $km = $type === 'jalan' ? 'f.panjang_km' : 'NULL';

            $query = $db->table("dwh.fact_$type as f")
                ->leftJoin('dwh.dim_lokasi as l', 'l.lokasi_key', '=', 'f.lokasi_key')
                ->selectRaw("? as type, f.id_$type as id, f.$name as name,
                    f.tahun_pembangunan as built, f.$condition as kondisi, f.$status as status,
                    f.$budget as budget, $maintenance as maintained, $km as km,
                    f.waktu_load as loaded, l.kabupaten_kota, l.lokasi", [$type]);

            if (!$includeDetails) {
                $kind = match ($type) {
                    'jalan', 'jembatan' => "tipe_$type",
                    'perumahan' => 'jenis_program',
                    default => 'jenis_aset',
                };
                $query->addSelect("f.$kind as kind");
            } else {
                $query->selectRaw(match ($type) {
                    'transportasi' => 'f.jenis_aset as kind, f.kapasitas_penumpang as capacity',
                    'perumahan' => 'f.jenis_program as program, f.tahun_selesai as finished,
                        f.jumlah_unit as units, f.jumlah_penghuni as residents,
                        f.persentase_penyelesaian as progress',
                    'jalan' => 'f.tipe_jalan as kind, NULL as meters, NULL as tons',
                    'jembatan' => 'f.tipe_jembatan as kind, f.panjang_m as meters, f.kapasitas_beban_ton as tons',
                    'pengairan' => $types === ['pengairan']
                        ? 'f.jenis_aset as kind, f.luas_layanan_ha as hectares, f.panjang_saluran_km as channel_km'
                        : 'f.jenis_aset as kind, NULL as meters, NULL as tons',
                });
            }

            if ($id !== null) {
                $query->where("f.id_$type", $id)->addSelect(match ($type) {
                    'jalan' => ['f.lebar_m', 'f.jenis_permukaan', 'f.nama_proyek'],
                    'jembatan' => ['f.lebar_m', 'f.nama_proyek'],
                    'perumahan' => ['f.luas_area_m2', 'f.status_kepemilikan', 'f.pengelola'],
                    'pengairan' => ['f.nama_proyek'],
                    'transportasi' => ['f.luas_area_m2', 'f.fasilitas', 'f.pengelola'],
                });
            }

            $union = $union ? $union->unionAll($query) : $query;
        }

        return $union->get()->map(function ($asset) use ($id) {
            $asset->region = self::region($asset->kabupaten_kota, $asset->lokasi);
            if ($id !== null) {
                $asset->location = $asset->lokasi;
            }
            unset($asset->kabupaten_kota, $asset->lokasi);

            return $asset;
        });
    }

    public static function region(?string $district, ?string $location): string
    {
        $name = trim((string) $district) ?: trim(explode(',', (string) $location)[0]);

        return match ($name) {
            'Banda Aceh', 'Langsa', 'Lhokseumawe', 'Sabang', 'Subulussalam' => "Kota $name",
            '' => 'Wilayah belum diketahui',
            default => $name,
        };
    }
}

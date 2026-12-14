<?php

namespace App\Services;

class InfrastrukturAssetProfile
{
    /** Keep unknown measurements separate from recorded zeroes. */
    private static function measure(mixed $value, string $unit = ''): string
    {
        if ($value === null) {
            return '—';
        }

        $formatted = number_format((float) $value, 2, ',', '.');

        return trim(rtrim(rtrim($formatted, '0'), ',').' '.$unit);
    }

    public static function describe(object $asset): array
    {
        $year = (int) substr($asset->loaded, 0, 4);
        $age = $asset->built && $asset->built <= $year ? $year - $asset->built : null;
        $since = $asset->maintained && $asset->maintained <= $year ? $year - $asset->maintained : null;
        $work = $asset->type === 'transportasi' ? 'Renovasi terakhir' : 'Pemeliharaan terakhir';
        $budget = $asset->budget === null ? '—' : 'Rp '.self::measure($asset->budget);
        $housing = $asset->type === 'perumahan';

        $physical = match ($asset->type) {
            'jalan' => [
                'Panjang' => self::measure($asset->km, 'km'),
                'Lebar' => self::measure($asset->lebar_m, 'm'),
                'Jenis permukaan' => $asset->jenis_permukaan,
                'Nama proyek' => $asset->nama_proyek,
            ],
            'jembatan' => [
                'Panjang' => self::measure($asset->meters, 'm'),
                'Kapasitas beban' => self::measure($asset->tons, 'ton'),
                'Lebar' => self::measure($asset->lebar_m, 'm'),
                'Nama proyek' => $asset->nama_proyek,
            ],
            'perumahan' => [
                'Jumlah unit' => self::measure($asset->units, 'unit'),
                'Progres' => self::measure($asset->progress, '%'),
                'Penghuni tercatat' => self::measure($asset->residents, 'orang'),
                'Luas area' => self::measure($asset->luas_area_m2, 'm²'),
                'Kepemilikan' => $asset->status_kepemilikan,
                'Pengelola' => $asset->pengelola,
                'Tahun selesai tercatat' => $asset->finished,
            ],
            'pengairan' => [
                'Luas layanan' => self::measure($asset->hectares, 'ha'),
                'Panjang saluran' => self::measure($asset->channel_km, 'km'),
                'Kapasitas debit' => 'Menunggu konfirmasi satuan',
                'Nama proyek' => $asset->nama_proyek,
            ],
            'transportasi' => [
                'Kapasitas tercatat' => self::measure($asset->capacity, 'penumpang'),
                'Luas area' => self::measure($asset->luas_area_m2, 'm²'),
                'Fasilitas' => $asset->fasilitas,
                'Pengelola' => $asset->pengelola,
            ],
        };

        $cards = array_slice($physical, 0, 2, true);
        $cards[$housing ? 'Sejak proyek dimulai' : 'Usia'] = self::measure($age, 'tahun');
        if ($housing) {
            $cards['Penghuni tercatat'] = $physical['Penghuni tercatat'];
        } else {
            $cards[$asset->type === 'transportasi' ? 'Sejak renovasi' : 'Sejak pemeliharaan'] = self::measure($since, 'tahun');
        }
        $cards['Anggaran tercatat'] = $budget;

        $timeline = [$housing ? 'Proyek dimulai' : 'Dibangun' => $asset->built];
        if (!$housing) {
            $timeline[$work] = $asset->maintained;
        } elseif ($asset->status === 'selesai') {
            $timeline['Selesai'] = $asset->finished;
        }
        $timeline['Kondisi tercatat'] = $asset->kondisi;
        $timeline['Status tercatat'] = $asset->status;

        $attributes = [
            'Lokasi' => $asset->location,
            'Jenis' => $housing ? $asset->program : $asset->kind,
            'Tahun pembangunan' => $asset->built,
        ] + $physical;
        if (!$housing) {
            $attributes[$work] = $asset->maintained;
        }

        return compact('cards', 'timeline', 'attributes', 'budget');
    }
}

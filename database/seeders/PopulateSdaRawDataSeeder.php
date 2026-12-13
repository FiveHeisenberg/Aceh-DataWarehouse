<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PopulateSdaRawDataSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection('mysql');

        // ==========================================
        // FETCH REFERENCE DATA
        // ==========================================
        $airStations = $db->table('raw_data.raw_sda_stasiun_pantau')
            ->whereRaw("LOWER(jenis_stasiun) LIKE '%air%'")
            ->select('id_stasiun', 'id_desa', 'nama_stasiun')
            ->get()
            ->map(fn ($s) => [
                'id_stasiun' => $s->id_stasiun,
                'id_desa' => $s->id_desa,
                'nama_stasiun' => $s->nama_stasiun ?? 'Stasiun '.$s->id_stasiun,
            ])->all();

        $udaraStations = $db->table('raw_data.raw_sda_stasiun_pantau')
            ->whereRaw("LOWER(jenis_stasiun) LIKE '%udara%'")
            ->select('id_stasiun', 'id_desa', 'nama_stasiun')
            ->get()
            ->map(fn ($s) => [
                'id_stasiun' => $s->id_stasiun,
                'id_desa' => $s->id_desa,
                'nama_stasiun' => $s->nama_stasiun ?? 'Stasiun '.$s->id_stasiun,
            ])->all();

        $fasilitas = $db->table('raw_data.raw_sda_fasilitas_sampah')
            ->select('id_fasilitas', 'id_desa', 'kapasitas_maksimal_ton', 'status_operasional', 'jenis_fasilitas')
            ->get()
            ->map(fn ($f) => [
                'id_fasilitas' => $f->id_fasilitas,
                'id_desa' => $f->id_desa,
                'kapasitas' => (float) $f->kapasitas_maksimal_ton,
                'status' => $f->status_operasional,
                'jenis' => $f->jenis_fasilitas,
            ])->all();

        $sungaiNames = [
            'Krueng Aceh', 'Krueng Jreu', 'Krueng Peusangan', 'Krueng Tripa', 'Krueng Simpo',
            'Krueng Tamiang', 'Krueng Seunagan', 'Krueng Woyla', 'Krueng Baro', 'Krueng Pase',
            'Krueng Keureuto', 'Krueng Mane', 'Krueng Peudada', 'Krueng Bubon', 'Krueng Meureubo',
            'Sungai Alas', 'Sungai Batang', 'Sungai Bireuen', 'Sungai Jambo Aye', 'Sungai Kluet',
        ];

        $sampahJenis = ['Organik', 'Plastik', 'Kertas', 'Logam', 'Kaca', 'Tekstil', 'Lainnya'];

        // ==========================================
        // CLEAR RAW TABLES
        // ==========================================
        $this->command->info('Clearing raw data tables...');
        $db->table('raw_data.raw_sda_kualitas_air_sungai')->truncate();
        $db->table('raw_data.raw_sda_kualitas_udara')->truncate();
        $db->table('raw_data.raw_sda_timbulan_sampah')->truncate();

        // ==========================================
        // GENERATE RAW DATA FOR 2024-2026 (36 months)
        // ==========================================
        $years = [2024, 2025, 2026];
        $totalAir = 0;
        $totalUdara = 0;
        $totalSampah = 0;

        foreach ($years as $year) {
            foreach (range(1, 12) as $month) {
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                $isRainy = in_array($month, [10, 11, 12, 1, 2, 3]); // Oct-Mar rainy season
                $isDry = in_array($month, [4, 5, 6, 7, 8, 9]); // Apr-Sep dry season

                // ---- KUALITAS AIR (15-25 samples per month) ----
                $airSamples = rand(15, 25);
                for ($i = 0; $i < $airSamples; $i++) {
                    $station = $airStations[array_rand($airStations)];
                    $day = rand(1, $daysInMonth);
                    $hour = rand(6, 18);
                    $minute = rand(0, 59);
                    $waktu = Carbon::create($year, $month, $day, $hour, $minute, 0);

                    // Seasonal variation: higher pollution in rainy season
                    $basePh = $isRainy ? 6.8 : 7.2;
                    $baseBod = $isRainy ? 4.5 : 2.5;
                    $baseCod = $isRainy ? 25 : 15;
                    $baseTss = $isRainy ? 45 : 20;

                    $ph = round(max(5.5, min(9.0, $basePh + (rand(-15, 15) / 10))), 2);
                    $bod = round(max(0.5, $baseBod + (rand(-20, 30) / 10)), 2);
                    $cod = round(max(5, $baseCod + (rand(-50, 80) / 10)), 2);
                    $tss = round(max(5, $baseTss + (rand(-100, 150) / 10)), 2);

                    // Determine status mutu based on parameters (simplified PP 22/2021)
                    $status = $this->determineWaterStatus($ph, $bod, $cod, $tss);

                    $idSampel = 'SMP-'.$year.sprintf('%02d', $month).sprintf('%03d', $i + 1);

                    $db->table('raw_data.raw_sda_kualitas_air_sungai')->insert([
                        'id_sampel' => $idSampel,
                        'id_stasiun' => $station['id_stasiun'],
                        'nama_sungai' => $sungaiNames[array_rand($sungaiNames)],
                        'waktu_pengambilan' => $waktu->format('Y-m-d H:i:s'),
                        'ph_air' => (string) $ph,
                        'bod_mg_l' => (string) $bod,
                        'cod_mg_l' => (string) $cod,
                        'tss_mg_l' => (string) $tss,
                        'status_mutu' => $status,
                        'sumber_database' => 'SIMULASI_ETL',
                        'waktu_ekstraksi' => now(),
                    ]);
                    $totalAir++;
                }

                // ---- KUALITAS UDARA (15-25 samples per month) ----
                $udaraSamples = rand(15, 25);
                for ($i = 0; $i < $udaraSamples; $i++) {
                    $station = $udaraStations[array_rand($udaraStations)];
                    $day = rand(1, $daysInMonth);
                    $hour = rand(6, 18);
                    $minute = rand(0, 59);
                    $waktu = Carbon::create($year, $month, $day, $hour, $minute, 0);

                    // Seasonal variation: higher PM10 in dry season
                    $basePm10 = $isDry ? 85 : 45;
                    $baseSo2 = 25;
                    $baseCo = 5;
                    $baseO3 = $isDry ? 60 : 40;
                    $baseNo2 = 25;

                    $pm10 = round(max(10, $basePm10 + rand(-30, 50)), 1);
                    $so2 = round(max(1, $baseSo2 + rand(-15, 25)), 1);
                    $co = round(max(0.5, $baseCo + rand(-3, 10)), 1);
                    $o3 = round(max(10, $baseO3 + rand(-20, 40)), 1);
                    $no2 = round(max(5, $baseNo2 + rand(-10, 20)), 1);

                    // Determine ISPU category based on PM10 (simplified)
                    $kategori = $this->determineIspuCategory($pm10);

                    $idRecord = 'UDR-'.$year.sprintf('%02d', $month).sprintf('%03d', $i + 1);

                    $db->table('raw_data.raw_sda_kualitas_udara')->insert([
                        'id_record' => $idRecord,
                        'id_stasiun' => $station['id_stasiun'],
                        'waktu_pengukuran' => $waktu->format('Y-m-d H:i:s'),
                        'pm10' => (string) $pm10,
                        'so2' => (string) $so2,
                        'co' => (string) $co,
                        'o3' => (string) $o3,
                        'no2' => (string) $no2,
                        'kategori_ispu' => $kategori,
                        'sumber_database' => 'SIMULASI_ETL',
                        'waktu_ekstraksi' => now(),
                    ]);
                    $totalUdara++;
                }

                // ---- TIMBULAN SAMPAH (1-2 reports per facility per month) ----
                foreach ($fasilitas as $fac) {
                    // Only active facilities report regularly
                    if (stripos($fac['status'], 'non') !== false) {
                        if (rand(1, 10) > 2) {
                            continue;
                        } // 80% chance to skip non-active
                    }

                    $reportsPerMonth = rand(1, 2);
                    for ($r = 0; $r < $reportsPerMonth; $r++) {
                        $day = rand(1, $daysInMonth);
                        $tanggal = Carbon::create($year, $month, $day)->format('Y-m-d');

                        // Volume based on capacity with seasonal variation
                        $baseVolume = $fac['kapasitas'] * (rand(30, 85) / 100);
                        $volume = round($baseVolume * (1 + ($isRainy ? 0.1 : -0.05)), 2); // Slightly more in rainy

                        $jenisDominan = $sampahJenis[array_rand($sampahJenis)];
                        $idLaporan = 'LAP-'.$year.sprintf('%02d', $month).'-'.$fac['id_fasilitas'].'-'.($r + 1);

                        $db->table('raw_data.raw_sda_timbulan_sampah')->insert([
                            'id_laporan' => $idLaporan,
                            'id_fasilitas' => $fac['id_fasilitas'],
                            'tanggal_lapor' => $tanggal,
                            'volume_masuk_ton' => (string) $volume,
                            'jenis_sampah_dominan' => $jenisDominan,
                            'sumber_sistem' => 'SIMULASI_ETL',
                            'sumber_database' => 'SIMULASI_ETL',
                            'waktu_ekstraksi' => now(),
                        ]);
                        $totalSampah++;
                    }
                }

                $this->command->line("  {$year}-".sprintf('%02d', $month).": Air={$airSamples}, Udara={$udaraSamples}, Sampah reports generated");
            }
        }

        $this->command->info("Raw data generated: Air={$totalAir}, Udara={$totalUdara}, Sampah={$totalSampah}");
        $this->command->info('ETL dijalankan via Airflow DAG (sda.py) — seeder ini hanya mengisi raw_data.');
    }

    private function determineWaterStatus(float $ph, float $bod, float $cod, float $tss): string
    {
        // Simplified based on PP 22/2021 Class II standards
        // pH: 6-9, BOD: 3, COD: 25, TSS: 50
        $violations = 0;
        if ($ph < 6 || $ph > 9) {
            $violations += 2;
        }
        if ($bod > 3) {
            $violations++;
        }
        if ($cod > 25) {
            $violations++;
        }
        if ($tss > 50) {
            $violations++;
        }

        if ($violations === 0) {
            return 'Memenuhi Baku Mutu';
        }
        if ($violations <= 1) {
            return 'Cemar Ringan';
        }
        if ($violations <= 3) {
            return 'Cemar Sedang';
        }

        return 'Cemar Berat';
    }

    private function determineIspuCategory(float $pm10): string
    {
        if ($pm10 <= 50) {
            return 'Baik';
        }
        if ($pm10 <= 100) {
            return 'Sedang';
        }
        if ($pm10 <= 199) {
            return 'Tidak Sehat';
        }
        if ($pm10 <= 299) {
            return 'Sangat Tidak Sehat';
        }

        return 'Berbahaya';
    }
}

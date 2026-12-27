<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\KetenagakerjaanQueryService;
use Illuminate\Foundation\Testing\TestCase;

class TenagaKerjaTest extends TestCase
{
    public function test_dashboard_requires_login(): void
    {
        $this->get('/Ketenagakerjaan/informasi-pasar-kerja')->assertRedirect(route('login'));
    }

    private function signIn(): void
    {
        $this->actingAs((new User)->forceFill(['id_user' => 1]));
        $this->instance(KetenagakerjaanQueryService::class, new class extends KetenagakerjaanQueryService
        {
            public function load(): array
            {
                $region = 'Kota Langsa';

                return [
                    'people' => collect([5 => (object) ['person' => 5, 'region' => $region, 'residence_date' => '2026-12-03', 'education' => 'SMK', 'skill' => 'Las', 'nik' => '9999999999999999']]),
                    'companies' => collect([(object) ['company' => 2, 'sector' => 'Industri', 'employer' => 'PT Contoh', 'permanent' => 50, 'contract' => 10, 'bpjs' => 1]]),
                    'jobs' => collect([9 => (object) ['id' => 9, 'company' => 2, 'sector' => 'Industri', 'title' => 'Operator', 'quota' => 4, 'date' => '2026-06-01', 'closing' => '2026-07-01', 'education' => 'SMK', 'status' => 'Tutup']]),
                    'placements' => collect([(object) ['job' => 9, 'person' => 5, 'contract' => 'PKWT', 'date' => '2026-06-05', 'days' => 4, 'region' => $region, 'valid' => true],
                        (object) ['job' => 9, 'person' => 5, 'contract' => 'PKWT', 'date' => '2025-01-05', 'days' => null, 'region' => $region, 'valid' => false]]),
                    'programs' => collect([3 => (object) ['program' => 3, 'id' => 9, 'title' => 'Kelas Las', 'sector' => 'Las', 'status' => 'Terjadwal', 'quota' => 10, 'date' => '2027-01-01']]),
                    'entries' => collect([(object) ['person' => 5, 'program' => 3, 'region' => $region, 'date' => '2026-08-01', 'status' => 'Lulus']]),
                    'cases' => collect([(object) ['id' => 9, 'company' => 2, 'sector' => 'Industri', 'title' => 'PHK', 'status' => 'Proses Mediasi', 'date' => '2026-08-01']]),
                    'loads' => collect(), 'cutoff' => '2026-09-24',
                ];
            }
        });
    }

    public function test_aggregates_and_filters(): void
    {
        $this->signIn();
        $this->get('/Ketenagakerjaan/informasi-pasar-kerja')->assertOk()->assertSee('25%')->assertSee('laborMap(')->assertDontSee('9999999999999999');
        $this->get('/Ketenagakerjaan/pelatihan-penempatan')->assertOk()->assertSee('1 dari 1 orang');
        $this->get('/Ketenagakerjaan/hubungan-industrial')->assertOk()->assertSee('16.67');
        $this->get('/Ketenagakerjaan/informasi-pasar-kerja?tahun=2026&banding=2025')->assertOk()->assertSee('Perbandingan Periode')->assertSee('+4');
        $this->get('/Ketenagakerjaan/hubungan-industrial?tahun=2025')->assertOk()->assertSee('Belum ada data');
        $this->get('/Ketenagakerjaan/daftar-catatan?isi=1')->assertOk()->assertSee('Kota Langsa')->assertDontSee('Aceh Barat');
        $this->get('/Ketenagakerjaan/daftar-catatan?daftar=1&wilayah=Kota%20Langsa')->assertOk()->assertSee('Operator')->assertSee('Kelas Las')->assertDontSee('PHK');
    }

    public function test_detail_types_are_separate_and_return_filters_are_preserved(): void
    {
        $this->signIn();
        foreach (['lowongan' => 'Operator', 'pelatihan' => 'Kelas Las', 'kasus' => 'PHK'] as $type => $label) {
            $this->get("/Ketenagakerjaan/detail-catatan/$type/9?q=las")->assertOk()->assertSee($label)->assertSee('q=las')->assertDontSee('9999999999999999');
        }
        $this->get('/Ketenagakerjaan/detail-catatan/lowongan/999')->assertNotFound();
        $this->get('/Ketenagakerjaan/detail-catatan/pencaker/5')->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InfrastrukturQueryService;
use Illuminate\Foundation\Testing\TestCase;

class InfrastrukturOverviewTest extends TestCase
{
    public function test_guests_are_redirected_before_loading_assets(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldNotReceive('assets');
        $this->get('/Infrastruktur/overview')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/jalan-jembatan')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/perumahan')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/pengairan')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/transportasi')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/daftar-aset')->assertRedirect(route('login'));
        $this->get('/Infrastruktur/detail-aset/jalan/1')->assertRedirect(route('login'));
    }

    public function test_home_sidebar_links_to_overview(): void
    {
        $this->actingAs(new User())->get('/index')
            ->assertOk()
            ->assertSee('href="#submenuInfrastruktur"', false)
            ->assertSee('href="'.route('infrastruktur.overview').'"', false)
            ->assertSee('href="'.route('infrastruktur.jalan-jembatan').'"', false)
            ->assertSee('href="'.route('infrastruktur.perumahan').'"', false)
            ->assertSee('href="'.route('infrastruktur.pengairan').'"', false)
            ->assertSee('href="'.route('infrastruktur.transportasi').'"', false);
    }

    public function test_detail_requires_a_known_group_and_existing_asset(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('asset')->with('jalan', 999)
            ->once()->andReturn(null);
        $this->actingAs(new User());
        $this->get('/Infrastruktur/detail-aset/unknown/1')->assertNotFound();
        $this->get('/Infrastruktur/detail-aset/jalan/999')->assertNotFound();
    }

    public function test_detail_preserves_directory_filters_and_distinguishes_missing_and_zero_values(): void
    {
        $asset = (object) [
            'type' => 'pengairan', 'id' => 7, 'name' => 'Embung', 'kind' => 'embung',
            'loaded' => '2026-10-12', 'built' => 2020, 'maintained' => null, 'budget' => 0,
            'status' => 'beroperasi', 'kondisi' => 'baik', 'location' => 'Aceh Besar',
            'hectares' => 320, 'channel_km' => null, 'nama_proyek' => null,
        ];
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('asset')->with('pengairan', 7)
            ->once()->andReturn($asset);
        $this->actingAs(new User())->get('/Infrastruktur/detail-aset/pengairan/7?district=all&group=pengairan')
            ->assertOk()->assertSee('320 ha')->assertSee('Rp 0')->assertSee('6 tahun')
            ->assertSee('district=all&group=pengairan')
            ->assertViewHas('cards', fn ($cards) => $cards['Panjang saluran'] === '—');
    }

    public function test_directory_includes_all_regions_and_groups(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('assets')->once()
            ->andReturn(collect([(object) ['loaded' => '2026-10-12']]));
        $this->actingAs(new User())->get(route('infrastruktur.daftar-aset'))->assertOk()
            ->assertViewHas('regions', fn ($regions) => $regions->count() === 23)
            ->assertViewHas('groups', fn ($groups) => count($groups) === 5)
            ->assertSee('Aset per Wilayah');
    }

    public function test_transport_page_discloses_capacity_limit(): void
    {
        $asset = (object) ['built'=>2020, 'loaded'=>'2026-10-12', 'kind'=>'bandara'];
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('transport')->once()->andReturn(collect([$asset]));
        $this->actingAs(new User())->get(route('infrastruktur.transportasi'))->assertOk()
            ->assertSee('Periode kapasitas antarjenis belum terkonfirmasi')->assertSee('Bandara')
            ->assertSee('id="renovations"', false);
    }

    public function test_irrigation_page_handles_empty_data(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('irrigation')->once()->andReturn(collect());
        $this->actingAs(new User())->get(route('infrastruktur.pengairan'))
            ->assertOk()->assertSee('Belum ada data pengairan.')->assertDontSee('renderIrrigation');
    }

    public function test_irrigation_page_marks_capacity_as_unconfirmed(): void
    {
        $asset = (object) ['built' => 2018, 'loaded' => '2026-10-12', 'kind' => 'bendungan', 'channel_km' => null];
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('irrigation')->once()->andReturn(collect([$asset]));
        $this->actingAs(new User())->get(route('infrastruktur.pengairan'))
            ->assertOk()->assertSee('Menunggu konfirmasi')->assertSee('Bendungan')
            ->assertSee('id="backlog"', false)->assertSee('0 / 1');
    }

    public function test_housing_page_handles_empty_data(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('housing')->once()->andReturn(collect());
        $this->actingAs(new User())->get(route('infrastruktur.perumahan'))
            ->assertOk()->assertSee('Belum ada data perumahan.')->assertDontSee('renderHousing');
    }

    public function test_housing_page_shows_schedule_assumption_and_charts(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('housing')->once()
            ->andReturn(collect([(object) ['built' => 2023, 'loaded' => '2026-10-12']]));
        $this->actingAs(new User())->get(route('infrastruktur.perumahan'))
            ->assertOk()->assertSee('durasi tiga tahun')->assertSee('id="cohorts"', false)
            ->assertSee('id="schedule"', false);
    }

    public function test_road_page_handles_missing_records(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('roadsAndBridges')->once()->andReturn(collect());
        $this->actingAs(new User())->get(route('infrastruktur.jalan-jembatan'))
            ->assertOk()->assertSee('Belum ada data jalan dan jembatan.');
    }

    public function test_road_page_includes_charts_and_map_regions(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('roadsAndBridges')->once()
            ->andReturn(collect([(object) ['type' => 'jalan', 'loaded' => '2026-10-12']]));
        $this->actingAs(new User())->get(route('infrastruktur.jalan-jembatan'))
            ->assertOk()->assertViewHas('regions', fn ($regions) => $regions->count() === 23)
            ->assertSee('id="timeline"', false)->assertSee('id="capacity"', false);
    }

    public function test_empty_warehouse_shows_a_message(): void
    {
        $this->mock(InfrastrukturQueryService::class)->shouldReceive('assets')->once()->andReturn(collect());
        $this->actingAs(new User())->get(route('infrastruktur.overview'))
            ->assertOk()->assertSee('Belum ada data infrastruktur.');
    }

    public function test_regions_match_map_names(): void
    {
        foreach (['Banda Aceh', 'Langsa', 'Lhokseumawe', 'Sabang', 'Subulussalam'] as $name) {
            $this->assertSame("Kota $name", InfrastrukturQueryService::region(null, "$name, Kecamatan"));
        }
        $this->assertSame('Aceh Besar', InfrastrukturQueryService::region('Aceh Besar', null));
        $this->assertSame('Aceh Barat Daya', InfrastrukturQueryService::region('', 'Aceh Barat Daya, Blangpidie'));
    }
}

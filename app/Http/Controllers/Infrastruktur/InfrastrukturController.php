<?php

namespace App\Http\Controllers\Infrastruktur;

use App\Http\Controllers\Controller;
use App\Services\InfrastrukturAssetProfile;
use App\Services\InfrastrukturQueryService;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

class InfrastrukturController extends Controller
{
    public function detailAset(InfrastrukturQueryService $service, string $type, int $id): View
    {
        try {
            $asset = $service->asset($type, $id);
        } catch (QueryException $exception) {
            report($exception);
            abort(503, 'Data aset belum dapat dimuat.');
        }
        abort_if($asset === null, 404);

        $group = InfrastrukturQueryService::GROUPS[$type];
        $filters = array_filter(request()->only([
            'scope', 'from', 'until', 'region', 'kind', 'program', 'kondisi', 'condition',
            'status', 'district', 'empty', 'sort', 'findRegion', 'findAsset', 'group', 'state', 'activity',
        ]), 'is_string');
        $back = route('infrastruktur.daftar-aset', $filters);

        return view('Infrastruktur.detail-aset', compact('asset', 'group', 'type', 'back')
            + InfrastrukturAssetProfile::describe($asset));
    }

    public function daftarAset(InfrastrukturQueryService $service): View
    {
        try {
            $assets = $service->assets();
        } catch (QueryException $exception) {
            report($exception);
            $assets = null;
        }

        $groups = InfrastrukturQueryService::GROUPS;
        $regions = $this->regions();

        return view('Infrastruktur.daftar-aset', compact('assets', 'groups', 'regions'));
    }

    private function regions(): \Illuminate\Support\Collection
    {
        $geo = json_decode(file_get_contents(public_path('aceh-regencies.json')), true, flags: JSON_THROW_ON_ERROR);

        return collect($geo['features'])->pluck('properties.name')->sort()->values();
    }

    public function transportasi(InfrastrukturQueryService $service): View
    {
        try {
            $assets = $service->transport();
        } catch (QueryException $exception) {
            report($exception);
            $assets = null;
        }

        return view('Infrastruktur.transportasi', compact('assets'));
    }

    public function pengairan(InfrastrukturQueryService $service): View
    {
        try {
            $assets = $service->irrigation();
        } catch (QueryException $exception) {
            report($exception);
            $assets = null;
        }

        return view('Infrastruktur.pengairan', compact('assets'));
    }

    public function perumahan(InfrastrukturQueryService $service): View
    {
        try {
            $projects = $service->housing();
        } catch (QueryException $exception) {
            report($exception);
            $projects = null;
        }

        return view('Infrastruktur.perumahan', compact('projects'));
    }

    public function jalanJembatan(InfrastrukturQueryService $service): View
    {
        try {
            $assets = $service->roadsAndBridges();
        } catch (QueryException $exception) {
            report($exception);
            $assets = null;
        }

        $regions = $this->regions();

        return view('Infrastruktur.jalan-jembatan', compact('assets', 'regions'));
    }

    public function overview(InfrastrukturQueryService $service): View
    {
        try {
            $assets = $service->assets();
        } catch (QueryException $exception) {
            report($exception);
            $assets = null;
        }

        return view('Infrastruktur.overview', compact('assets'));
    }
}

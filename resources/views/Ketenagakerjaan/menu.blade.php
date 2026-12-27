@php($laborOpen = request()->routeIs('tenaga.*'))
<div class="mb-1 sidebar-menu-item">
    <a href="#submenuTenaga" class="d-flex align-items-center justify-content-between text-decoration-none p-2 rounded text-dark" data-bs-toggle="collapse" role="button" aria-controls="submenuTenaga" aria-expanded="{{ $laborOpen ? 'true' : 'false' }}">
        <span style="font-size:14px;font-weight:600"><i class="bi bi-briefcase-fill me-2" style="font-size:18px"></i>Tenaga Kerja</span>
        <i class="bi bi-chevron-right chevron-icon"></i>
    </a>
    <div id="submenuTenaga" class="collapse ms-4 mt-1 {{ $laborOpen ? 'show' : '' }}" data-bs-parent="#sidebarMenu">
        @foreach(\App\Http\Controllers\Ketenagakerjaan\KetenagakerjaanController::PAGES as $slug => $label)
            <a href="{{ route('tenaga.'.$slug) }}" class="d-block text-decoration-none py-1 px-2 {{ request()->routeIs('tenaga.'.$slug) || ($laborOpen && ($origin ?? '') === $slug) ? 'active' : '' }}" style="font-size:13px;color:#555">{{ $label }}</a>
        @endforeach
    </div>
</div>

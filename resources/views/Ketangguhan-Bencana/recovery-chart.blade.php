<section class="ov-card h-100">
    <div class="ov-card-h">
        <p class="ov-card-title">{{ implode(' dan ', array_values($series)) }}</p>
        <p class="ov-card-sub">Menurut tahun kejadian · status saat data dimuat</p>
    </div>
    <div class="ov-card-body">
        @foreach ($recovery['years'] as $year => $results)
            <strong class="small">{{ $year }}</strong>
            @foreach ($series as $key => $label)
                <div class="d-flex justify-content-between small">
                    <span>{{ $label }}</span>
                    <strong>{{ $results[$key] === null ? '—' : number_format($results[$key], 1, ',', '.').'%' }}</strong>
                </div>
                <div class="progress mb-2" style="height:8px">
                    <div class="progress-bar" style="width:{{ $results[$key] ?? 0 }}%;background:{{ $loop->first ? '#2f4b78' : '#3f8fb0' }}"></div>
                </div>
            @endforeach
        @endforeach
    </div>
</section>
